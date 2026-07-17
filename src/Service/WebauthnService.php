<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Core\Configure;
use Cake\Routing\Router;
use RuntimeException;
use Symfony\Component\Serializer\SerializerInterface;
use Webauthn\AttestationStatement\AttestationStatementSupportManager;
use Webauthn\AuthenticatorAssertionResponse;
use Webauthn\AuthenticatorAssertionResponseValidator;
use Webauthn\AuthenticatorAttestationResponse;
use Webauthn\AuthenticatorAttestationResponseValidator;
use Webauthn\AuthenticatorSelectionCriteria;
use Webauthn\CeremonyStep\CeremonyStepManagerFactory;
use Webauthn\CredentialRecord;
use Webauthn\Denormalizer\WebauthnSerializerFactory;
use Webauthn\PublicKeyCredential;
use Webauthn\PublicKeyCredentialCreationOptions;
use Webauthn\PublicKeyCredentialDescriptor;
use Webauthn\PublicKeyCredentialParameters;
use Webauthn\PublicKeyCredentialRequestOptions;
use Webauthn\PublicKeyCredentialRpEntity;
use Webauthn\PublicKeyCredentialUserEntity;

final class WebauthnService
{
    public const CHALLENGE_TTL = 300;

    private SerializerInterface $serializer;

    private string $origin;

    private string $rpId;

    /**
     * Initialize WebAuthn for the application's configured origin.
     */
    public function __construct()
    {
        $configuredUrl = (string)(Configure::read('App.fullBaseUrl') ?: Router::fullBaseUrl());
        $parts = parse_url($configuredUrl);
        $scheme = strtolower((string)($parts['scheme'] ?? ''));
        $host = strtolower((string)($parts['host'] ?? ''));
        $port = isset($parts['port']) ? (int)$parts['port'] : null;

        if ($host === '') {
            throw new RuntimeException('App.fullBaseUrl must contain a valid host for WebAuthn.');
        }
        if ($scheme !== 'https' && !in_array($host, ['localhost', '127.0.0.1'], true)) {
            throw new RuntimeException('WebAuthn requires HTTPS outside the local development environment.');
        }

        $defaultPort = $scheme === 'https' ? 443 : 80;
        $this->origin = $scheme . '://' . $host . ($port !== null && $port !== $defaultPort ? ':' . $port : '');
        $this->rpId = $host;
        $this->serializer = (new WebauthnSerializerFactory(new AttestationStatementSupportManager()))->create();
    }

    /**
     * @param array<int, \Webauthn\CredentialRecord> $existingCredentials
     */
    public function creationOptions(object $user, array $existingCredentials): PublicKeyCredentialCreationOptions
    {
        $exclude = array_map(
            static function (CredentialRecord $record): PublicKeyCredentialDescriptor {
                return $record->getPublicKeyCredentialDescriptor();
            },
            $existingCredentials,
        );

        return PublicKeyCredentialCreationOptions::create(
            PublicKeyCredentialRpEntity::create('Orbit', $this->rpId),
            PublicKeyCredentialUserEntity::create(
                (string)$user->email,
                $this->userHandle((int)$user->id),
                trim((string)$user->first_name . ' ' . (string)$user->last_name),
            ),
            random_bytes(32),
            [PublicKeyCredentialParameters::createPk(-7), PublicKeyCredentialParameters::createPk(-257)],
            AuthenticatorSelectionCriteria::create(
                null,
                AuthenticatorSelectionCriteria::USER_VERIFICATION_REQUIREMENT_REQUIRED,
                AuthenticatorSelectionCriteria::RESIDENT_KEY_REQUIREMENT_PREFERRED,
            ),
            PublicKeyCredentialCreationOptions::ATTESTATION_CONVEYANCE_PREFERENCE_NONE,
            $exclude,
            300000,
        );
    }

    /**
     * @param array<int, \Webauthn\CredentialRecord> $credentials
     */
    public function requestOptions(array $credentials): PublicKeyCredentialRequestOptions
    {
        return PublicKeyCredentialRequestOptions::create(
            random_bytes(32),
            $this->rpId,
            array_map(
                static function (CredentialRecord $record): PublicKeyCredentialDescriptor {
                    return $record->getPublicKeyCredentialDescriptor();
                },
                $credentials,
            ),
            PublicKeyCredentialRequestOptions::USER_VERIFICATION_REQUIREMENT_REQUIRED,
            300000,
        );
    }

    /** @return array<string, mixed> */
    public function optionsToArray(PublicKeyCredentialCreationOptions|PublicKeyCredentialRequestOptions $options): array
    {
        /** @var array<string, mixed> $normalized */
        $normalized = $this->serializer->normalize($options, 'json');

        return $normalized;
    }

    /**
     * Serialize ceremony options for one-time session storage.
     */
    public function serializeOptions(
        PublicKeyCredentialCreationOptions|PublicKeyCredentialRequestOptions $options,
    ): string {
        return $this->serializer->serialize($options, 'json');
    }

    /**
     * Restore registration options from session storage.
     */
    public function deserializeCreationOptions(string $json): PublicKeyCredentialCreationOptions
    {
        /** @var \Webauthn\PublicKeyCredentialCreationOptions */
        return $this->serializer->deserialize($json, PublicKeyCredentialCreationOptions::class, 'json');
    }

    /**
     * Restore authentication options from session storage.
     */
    public function deserializeRequestOptions(string $json): PublicKeyCredentialRequestOptions
    {
        /** @var \Webauthn\PublicKeyCredentialRequestOptions */
        return $this->serializer->deserialize($json, PublicKeyCredentialRequestOptions::class, 'json');
    }

    /**
     * Validate a browser registration response against the original challenge.
     */
    public function verifyRegistration(
        string $credentialJson,
        PublicKeyCredentialCreationOptions $options,
    ): CredentialRecord {
        $credential = $this->deserializeCredential($credentialJson);
        if (!$credential->response instanceof AuthenticatorAttestationResponse) {
            throw new RuntimeException('Invalid WebAuthn registration response.');
        }

        $factory = $this->ceremonyFactory();

        return AuthenticatorAttestationResponseValidator::create($factory->creationCeremony())
            ->check($credential->response, $options, $this->rpId);
    }

    /**
     * Validate a browser assertion and return the record with its updated counter.
     */
    public function verifyAuthentication(
        string $credentialJson,
        CredentialRecord $record,
        PublicKeyCredentialRequestOptions $options,
        int $userId,
    ): CredentialRecord {
        $credential = $this->deserializeCredential($credentialJson);
        if (!$credential->response instanceof AuthenticatorAssertionResponse) {
            throw new RuntimeException('Invalid WebAuthn authentication response.');
        }

        $factory = $this->ceremonyFactory();

        return AuthenticatorAssertionResponseValidator::create($factory->requestCeremony())
            ->check($record, $credential->response, $options, $this->rpId, $this->userHandle($userId));
    }

    /**
     * Serialize a credential record for database storage.
     */
    public function serializeRecord(CredentialRecord $record): string
    {
        return $this->serializer->serialize($record, 'json');
    }

    /**
     * Restore a credential record from database storage.
     */
    public function deserializeRecord(string $json): CredentialRecord
    {
        /** @var \Webauthn\CredentialRecord */
        return $this->serializer->deserialize($json, CredentialRecord::class, 'json');
    }

    /**
     * Extract the binary credential identifier from a browser response.
     */
    public function decodeCredentialId(string $credentialJson): string
    {
        return $this->deserializeCredential($credentialJson)->rawId;
    }

    /**
     * Deserialize a browser credential response.
     */
    private function deserializeCredential(string $json): PublicKeyCredential
    {
        /** @var \Webauthn\PublicKeyCredential */
        return $this->serializer->deserialize($json, PublicKeyCredential::class, 'json');
    }

    /**
     * Build validators restricted to the exact configured origin.
     */
    private function ceremonyFactory(): CeremonyStepManagerFactory
    {
        $factory = new CeremonyStepManagerFactory();
        $factory->setAllowedOrigins([$this->origin]);

        return $factory;
    }

    /**
     * Return a stable opaque handle bound to an Orbit user.
     */
    private function userHandle(int $userId): string
    {
        return 'orbit-user-' . $userId;
    }
}
