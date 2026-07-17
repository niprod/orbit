<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service;

use App\Service\WebauthnService;
use Cake\Core\Configure;
use Cake\TestSuite\TestCase;
use RuntimeException;

class WebauthnServiceTest extends TestCase
{
    private mixed $originalUrl;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalUrl = Configure::read('App.fullBaseUrl');
    }

    protected function tearDown(): void
    {
        Configure::write('App.fullBaseUrl', $this->originalUrl);
        parent::tearDown();
    }

    public function testCreationAndRequestOptionsRoundTrip(): void
    {
        Configure::write('App.fullBaseUrl', 'https://orbit.local');
        $service = new WebauthnService();
        $user = (object)[
            'id' => 42,
            'email' => 'user@example.test',
            'first_name' => 'Ada',
            'last_name' => 'Lovelace',
        ];

        $creation = $service->creationOptions($user, []);
        $creationCopy = $service->deserializeCreationOptions($service->serializeOptions($creation));
        $request = $service->requestOptions([]);
        $requestCopy = $service->deserializeRequestOptions($service->serializeOptions($request));

        $this->assertSame($creation->challenge, $creationCopy->challenge);
        $this->assertSame('orbit.local', $creation->rp->id);
        $this->assertSame('required', $creation->authenticatorSelection?->userVerification);
        $this->assertSame($request->challenge, $requestCopy->challenge);
        $this->assertSame('required', $request->userVerification);
    }

    public function testRejectsInsecureRemoteOrigin(): void
    {
        Configure::write('App.fullBaseUrl', 'http://orbit.example.com');

        $this->expectException(RuntimeException::class);
        new WebauthnService();
    }

    public function testRejectsInsecureOrbitLocalOrigin(): void
    {
        Configure::write('App.fullBaseUrl', 'http://orbit.local');

        $this->expectException(RuntimeException::class);
        new WebauthnService();
    }
}
