<?php $this->assign('title', 'Connexion'); ?>
<main class="orbit-login">
    <section class="orbit-login-brand"><div><img class="orbit-login-mark" src="<?= $this->Url->build('/img/orbit-logo.svg') ?>" alt=""><h1>Orbit</h1><p>Solution de planification légère</p></div></section>
    <section class="orbit-login-panel"><div class="orbit-login-card">
        <?= $this->Flash->render() ?>
        <?php if (!$hasAdmin) : ?>
            <p class="orbit-login-kicker">Configuration initiale</p><h2>Créer l’administrateur</h2>
            <?= $this->Form->create(null, ['url' => ['action' => 'setupAdmin']]) ?>
            <?= $this->Form->control('first_name', ['label' => 'Prénom']) ?><?= $this->Form->control('last_name', ['label' => 'Nom']) ?><?= $this->Form->control('email', ['type' => 'email', 'label' => 'Adresse e-mail']) ?>
            <?= $this->Form->button('Créer mon compte', ['class' => 'orbit-login-primary']) ?><?= $this->Form->end() ?>
        <?php elseif ($stage === 'email') : ?>
            <p class="orbit-login-kicker">Bienvenue</p><h2>Connexion</h2><p>Pour vous connecter, indiquez votre e-mail.</p>
            <?= $this->Form->create(null, ['url' => ['action' => 'identify']]) ?><?= $this->Form->control('email', ['type' => 'email', 'label' => 'Adresse e-mail', 'autofocus' => true]) ?><?= $this->Form->button('Continuer', ['class' => 'orbit-login-primary']) ?><?= $this->Form->end() ?>
        <?php elseif ($stage === 'code') : ?>
            <p class="orbit-login-kicker">Code envoyé</p><h2>Vérifiez votre messagerie</h2><p>Nous avons envoyé un code à usage unique à <strong><?= h($email) ?></strong>.</p>
            <?= $this->Form->create(null, ['url' => ['action' => 'verifyCode'], 'id' => 'orbit-code-form']) ?><?= $this->Form->hidden('code', ['id' => 'orbit-login-code']) ?>
            <fieldset class="orbit-code-inputs"><legend>Code à 6 chiffres</legend><?php for ($digit = 0; $digit < 6; $digit++) :
                ?><input class="orbit-code-digit" aria-label="Chiffre <?= $digit + 1 ?>" inputmode="numeric" autocomplete="<?= $digit === 0 ? 'one-time-code' : 'off' ?>" maxlength="1" pattern="[0-9]*" <?= $digit === 0 ? 'autofocus' : '' ?>><?php
                                                                                  endfor; ?></fieldset>
            <?= $this->Form->button('Se connecter', ['class' => 'orbit-login-primary']) ?><?= $this->Form->end() ?>
            <?= $this->Form->create(null, ['url' => ['action' => 'requestCode'], 'class' => 'orbit-login-change-email']) ?><?= $this->Form->button('Renvoyer un code', ['class' => 'orbit-login-link']) ?><?= $this->Form->end() ?>
            <?= $this->Form->create(null, ['url' => ['action' => 'chooseMethod'], 'class' => 'orbit-login-change-email']) ?><?= $this->Form->button('← Revenir au choix de connexion', ['class' => 'orbit-login-link']) ?><?= $this->Form->end() ?>
        <?php else : ?>
            <p class="orbit-login-kicker">Connexion</p><h2>Comment souhaitez-vous continuer ?</h2><p class="orbit-login-email"><?= h($email) ?></p>
            <?= $this->Form->create(null, ['url' => ['action' => 'requestCode']]) ?><?= $this->Form->button('Connexion via code envoyé par e-mail', ['class' => 'orbit-login-primary']) ?><?= $this->Form->end() ?>
            <button class="orbit-login-secondary" type="button" data-webauthn-login data-options-url="<?= h($this->Url->build(['action' => 'webauthnOptions'])) ?>" data-verify-url="<?= h($this->Url->build(['action' => 'webauthnVerify'])) ?>">Connexion via clé d’accès</button>
            <p class="orbit-webauthn-message" data-webauthn-login-message hidden></p>
            <?= $this->Form->create(null, ['url' => ['action' => 'changeEmail'], 'class' => 'orbit-login-change-email']) ?><?= $this->Form->button('← Utiliser une autre adresse e-mail', ['class' => 'orbit-login-link']) ?><?= $this->Form->end() ?>
        <?php endif; ?>
    </div></section>
</main>
<?= $this->Html->script('webauthn') ?>
<?php if ($stage === 'code') :
    ?><script>document.addEventListener('DOMContentLoaded',()=>{const a=[...document.querySelectorAll('.orbit-code-digit')],h=document.querySelector('#orbit-login-code'),f=document.querySelector('#orbit-code-form'),s=()=>h.value=a.map(x=>x.value).join('');const fill=v=>{a.forEach(x=>x.value='');[...v.replace(/\D/g,'').slice(0,6)].forEach((n,i)=>a[i].value=n);s();const i=a.findIndex(x=>!x.value);(i<0?a[5]:a[i]).focus();if(h.value.length===6)f.requestSubmit()};a.forEach((x,i)=>{x.addEventListener('input',e=>{if(e.target.value.length>1)return fill(e.target.value);e.target.value=e.target.value.replace(/\D/g,'');s();if(e.target.value&&i<5)a[i+1].focus();if(h.value.length===6)f.requestSubmit()});x.addEventListener('keydown',e=>{if(e.key==='Backspace'&&!x.value&&i){a[i-1].value='';a[i-1].focus();s()}if(e.key==='ArrowLeft'&&i){e.preventDefault();a[i-1].focus()}if(e.key==='ArrowRight'&&i<5){e.preventDefault();a[i+1].focus()}});x.addEventListener('paste',e=>{e.preventDefault();fill(e.clipboardData.getData('text'))})})});</script><?php
endif; ?>
