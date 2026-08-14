<?php
/** @var \App\View\AppView $this */
/** @var iterable<\App\Model\Entity\Project> $projects */
?>
<div class="projects index content">
    <div class="orbit-page-header">
        <div class="orbit-page-title">
            <h1><?= h(__('Corbeille des projets')) ?></h1>
            <p><?= h(__('Les projets supprimés peuvent être rétablis ou supprimés définitivement.')) ?></p>
        </div>
    </div>
    <?php if (count($projects) === 0) : ?>
        <div class="orbit-empty-state"><h2><?= h(__('La corbeille est vide')) ?></h2></div>
    <?php else : ?>
        <table class="orbit-grid">
            <thead>
                <tr><th><?= h(__('Projet')) ?></th><th><?= h(__('Statut')) ?></th><th><?= h(__('Périmètre')) ?></th><th><?= h(__('Supprimé le')) ?></th><th><?= h(__('Actions')) ?></th></tr>
            </thead>
            <tbody>
                <?php foreach ($projects as $project) : ?>
                    <tr>
                        <td><strong><?= h($project->code) ?></strong> · <?= h($project->name) ?></td>
                        <td><span class="orbit-project-status is-deleted"><?= h(__('Supprimé')) ?></span></td>
                        <td><?= h($project->department?->name ?? $project->service?->name ?? $project->team?->name ?? __('Société')) ?></td>
                        <td><?= h($project->deleted_at?->i18nFormat('dd/MM/yyyy HH:mm') ?? '') ?></td>
                        <td>
                            <?= $this->Form->postLink(__('Rétablir'), ['action' => 'restore', $project->id], ['class' => 'button']) ?>
                            <?= $this->Form->postLink(__('Supprimer définitivement'), ['action' => 'purge', $project->id], ['class' => 'button button-danger', 'confirm' => __('Supprimer définitivement {0} ? Cette action est irréversible.', $project->name)]) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
