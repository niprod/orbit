<?php
$this->assign('title', __('Mon compte'));
?>
<div class="orbit-page-header">
    <div>
        <p class="orbit-eyebrow"><?= __('Sécurité') ?></p>
        <h1><?= __('Mon compte') ?></h1>
        <p><?= __('Gérez les clés d’accès associées à votre compte Orbit.') ?></p>
    </div>
</div>

<section class="orbit-account-grid">
    <article class="orbit-panel">
        <h2><?= __('Ajouter une clé d’accès') ?></h2>
        <p><?= __('Utilisez Touch ID, Face ID, Windows Hello, votre téléphone ou une clé de sécurité compatible FIDO2.') ?></p>
        <label for="webauthn-label"><?= __('Nom de la clé') ?></label>
        <input id="webauthn-label" data-webauthn-label maxlength="120" placeholder="<?= h(__('Ex. MacBook professionnel')) ?>">
        <button
            class="button orbit-primary-button"
            type="button"
            data-webauthn-register
            data-options-url="<?= h($this->Url->build(['action' => 'registrationOptions'])) ?>"
            data-verify-url="<?= h($this->Url->build(['action' => 'registerCredential'])) ?>"
        ><?= __('Ajouter une clé d’accès') ?></button>
        <p class="orbit-webauthn-message" data-webauthn-message hidden></p>
    </article>

    <article class="orbit-panel">
        <h2><?= __('Mes clés d’accès') ?></h2>
        <?php if ($credentials->isEmpty()) : ?>
            <p><?= __('Aucune clé d’accès n’est encore enregistrée.') ?></p>
        <?php else : ?>
            <div class="orbit-passkey-list">
                <?php foreach ($credentials as $credential) : ?>
                    <div class="orbit-passkey-item">
                        <div>
                            <strong><?= h($credential->label) ?></strong>
                            <span><?= __('Ajoutée le {0}', $credential->created_at?->i18nFormat('dd/MM/yyyy HH:mm')) ?></span>
                            <span><?= $credential->last_used_at ? __('Dernière utilisation : {0}', $credential->last_used_at->i18nFormat('dd/MM/yyyy HH:mm')) : __('Jamais utilisée') ?></span>
                        </div>
                        <?= $this->Form->create(null, ['url' => ['action' => 'renameCredential', $credential->id], 'class' => 'orbit-passkey-rename']) ?>
                        <?= $this->Form->control('label', ['label' => false, 'value' => $credential->label, 'maxlength' => 120]) ?>
                        <?= $this->Form->button(__('Renommer'), ['class' => 'button button-outline']) ?>
                        <?= $this->Form->end() ?>
                        <?= $this->Form->postLink(
                            __('Supprimer'),
                            ['action' => 'deleteCredential', $credential->id],
                            ['class' => 'button button-outline', 'confirm' => __('Supprimer cette clé d’accès ?')],
                        ) ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </article>
</section>

<?= $this->Html->script('webauthn') ?>
