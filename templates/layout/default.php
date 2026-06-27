<?php
/**
 * @var \App\View\AppView $this
 */

$cakeDescription = 'Orbit';
?>
<!DOCTYPE html>
<html>
<head>
    <?= $this->Html->charset() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>
        <?= $cakeDescription ?>:
        <?= $this->fetch('title') ?>
    </title>
    <?= $this->Html->meta('icon') ?>

    <?= $this->Html->css(['normalize.min', 'milligram.min', 'fonts', 'cake']) ?>
    <style>
        :root { --orbit-border: #d0d5dd; --orbit-bg: #f9fafb; --orbit-text: #101828; --orbit-muted: #667085; }
        body { color: var(--orbit-text); }
        .main .container { max-width: 1280px; }
        .button { border-radius: 6px; }
        .card { border: 1px solid var(--orbit-border); border-radius: 6px; background: white; padding: 12px 14px; }
        .card strong { display:block; font-size: 1.6rem; line-height: 1.1; }
        .card div { color: var(--orbit-muted); margin-top: 4px; }
        section { border-top: 1px solid var(--orbit-border); padding-top: 16px; }
        h3, h4 { margin-bottom: 12px; }
        table { margin-top: 0.5rem; }
        .top-nav { border-bottom: 1px solid var(--orbit-border); }
    </style>

    <?= $this->fetch('meta') ?>
    <?= $this->fetch('css') ?>
    <?= $this->fetch('script') ?>
</head>
<body>
    <nav class="top-nav">
        <div class="top-nav-title">
            <a href="<?= $this->Url->build('/') ?>"><span>Orbit</span></a>
        </div>
        <div class="top-nav-links">
            <?= $this->Html->link(__('Projects'), ['controller' => 'Projects', 'action' => 'index']) ?>
            <?= $this->Html->link(__('Capacity'), ['controller' => 'Capacity', 'action' => 'index']) ?>
        </div>
        <div class="top-nav-links" style="display:flex; align-items:center; gap:8px;">
            <?php if (!empty($orbitCurrentUser)): ?>
                <span style="color: var(--orbit-muted); font-size: .9rem;">
                    <?= h(trim($orbitCurrentUser->first_name . ' ' . $orbitCurrentUser->last_name)) ?>
                </span>
                <?= $this->Form->postLink(__('Clear'), ['controller' => 'Session', 'action' => 'clearUser'], ['class' => 'button button-outline']) ?>
            <?php endif; ?>
            <?= $this->Form->create(null, ['url' => ['controller' => 'Session', 'action' => 'switchUser'], 'style' => 'display:flex; align-items:center; gap:8px; margin:0;']) ?>
            <?= $this->Form->hidden('return_url', ['value' => $this->request->getRequestTarget()]) ?>
            <?= $this->Form->select('user_id', $orbitUsers ?? [], ['empty' => __('Select user'), 'value' => $orbitCurrentUser?->id]) ?>
            <?= $this->Form->button(__('Use')) ?>
            <?= $this->Form->end() ?>
        </div>
    </nav>
    <main class="main">
        <div class="container">
            <?= $this->Flash->render() ?>
            <?= $this->fetch('content') ?>
        </div>
    </main>
    <footer>
    </footer>
</body>
</html>
