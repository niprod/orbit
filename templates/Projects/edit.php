<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Project $project
 * @var string[]|\Cake\Collection\CollectionInterface $parentProjects
 * @var string[]|\Cake\Collection\CollectionInterface $departments
 * @var string[]|\Cake\Collection\CollectionInterface $services
 * @var string[]|\Cake\Collection\CollectionInterface $teams
 */
$levelOptions = [
    'team' => __('Équipe'),
    'service' => __('Service'),
    'department' => __('Département'),
    'society' => __('Société / programme'),
];
$statusOptions = [
    'draft' => __('Brouillon'),
    'active' => __('Actif'),
    'archived' => __('Archivé'),
];
$currentLevelLabel = $levelOptions[$project->organization_level] ?? $project->organization_level;
?>
<div class="projects form content orbit-guided-form">
    <div class="orbit-page-header">
        <div class="orbit-page-title">
            <h1><?= __('Modifier le projet') ?></h1>
            <p><?= h($project->code) ?> · <?= h($project->name) ?></p>
        </div>
        <div class="orbit-status-row">
            <?= $this->Html->link(__('Voir le projet'), ['action' => 'view', $project->id], ['class' => 'button button-outline']) ?>
            <?= $this->Html->link(__('Retour aux projets'), ['action' => 'index'], ['class' => 'button button-outline']) ?>
            <?= $this->Form->postLink(
                __('Supprimer'),
                ['action' => 'delete', $project->id],
                ['confirm' => __('Supprimer le projet {0} ?', $project->code), 'class' => 'button button-outline orbit-danger-action']
            ) ?>
        </div>
    </div>

    <?= $this->Form->create($project, ['class' => 'orbit-form-flow']) ?>
    <section class="orbit-form-section">
        <div class="orbit-form-section-heading">
            <span class="orbit-step">1</span>
            <div>
                <h2><?= __('Informations projet') ?></h2>
                <p><?= __('Ces informations restent hors version de planning et servent à retrouver le projet dans les vues métier.') ?></p>
            </div>
        </div>
        <div class="orbit-form-grid">
            <?= $this->Form->control('name', [
                'label' => __('Nom du projet'),
            ]) ?>
            <?= $this->Form->control('code', [
                'label' => __('Code projet'),
            ]) ?>
            <?= $this->Form->control('description', [
                'label' => __('Description'),
                'type' => 'textarea',
                'class' => 'orbit-form-wide',
            ]) ?>
        </div>
    </section>

    <section class="orbit-form-section">
        <div class="orbit-form-section-heading">
            <span class="orbit-step">2</span>
            <div>
                <h2><?= __('Niveau et périmètre') ?></h2>
                <p><?= __('Le niveau est fixé à la création. Modifiez seulement le périmètre correspondant au niveau actuel.') ?></p>
            </div>
        </div>
        <div class="orbit-alert orbit-alert-warning orbit-form-wide">
            <?= __('Le niveau d’un projet est censé rester fixe après création. Pour préserver les versions et les vues métier, il n’est pas modifiable ici.') ?>
        </div>
        <?= $this->Form->hidden('organization_level', ['value' => $project->organization_level]) ?>
        <div class="orbit-form-grid">
            <label class="orbit-readonly-field">
                <span><?= __('Niveau du projet') ?></span>
                <strong><?= h($currentLevelLabel) ?></strong>
            </label>
            <div class="orbit-field-note">
                <?= $project->organization_level === 'society'
                    ? __('Ce projet est automatiquement traité comme programme.')
                    : __('Ce projet n’est pas un programme société.') ?>
            </div>
            <?= $this->Form->control('department_id', [
                'label' => __('Département concerné'),
                'options' => $departments,
                'empty' => __('Aucun département'),
                'required' => false,
            ]) ?>
            <div class="orbit-field-note">
                <?= __('À renseigner uniquement si le niveau fixe est Département.') ?>
            </div>
            <?= $this->Form->control('service_id', [
                'label' => __('Service concerné'),
                'options' => $services,
                'empty' => __('Aucun service'),
                'required' => false,
            ]) ?>
            <div class="orbit-field-note">
                <?= __('À renseigner uniquement si le niveau fixe est Service.') ?>
            </div>
            <?= $this->Form->control('team_id', [
                'label' => __('Équipe concernée'),
                'options' => $teams,
                'empty' => __('Aucune équipe'),
                'required' => false,
            ]) ?>
            <div class="orbit-field-note">
                <?= __('À renseigner uniquement si le niveau fixe est Équipe.') ?>
            </div>
        </div>
        <p class="orbit-form-help">
            <?= __('Règle MVP : un seul périmètre selon le niveau. Les champs non utiles sont ignorés à l’enregistrement.') ?>
        </p>
    </section>

    <section class="orbit-form-section">
        <div class="orbit-form-section-heading">
            <span class="orbit-step">3</span>
            <div>
                <h2><?= __('Rattachement parent') ?></h2>
                <p><?= __('Le parent place le projet dans la hiérarchie descendante : programme, département, service, équipe.') ?></p>
            </div>
        </div>
        <div class="orbit-form-grid">
            <?= $this->Form->control('parent_project_id', [
                'label' => __('Projet parent'),
                'options' => $parentProjects,
                'empty' => __('Aucun parent'),
                'required' => false,
            ]) ?>
            <div class="orbit-field-note">
                <?= __('Choisissez un parent plus haut dans la hiérarchie. Évitez les rattachements inverses.') ?>
            </div>
            <div class="orbit-checkbox-panel orbit-form-wide">
                <?= $this->Form->control('has_level_skip', [
                    'type' => 'checkbox',
                    'label' => __('Je confirme que ce rattachement saute volontairement un niveau'),
                ]) ?>
                <p><?= __('À cocher seulement si le parent n’est pas le niveau immédiatement supérieur, par exemple un projet Équipe rattaché directement à un Département.') ?></p>
            </div>
        </div>
    </section>

    <section class="orbit-form-section">
        <div class="orbit-form-section-heading">
            <span class="orbit-step">4</span>
            <div>
                <h2><?= __('Options de statut') ?></h2>
                <p><?= __('Le statut pilote la visibilité métier du projet. Les versions de planning restent gérées depuis la fiche projet.') ?></p>
            </div>
        </div>
        <div class="orbit-form-grid">
            <?= $this->Form->control('status', [
                'label' => __('Statut du projet'),
                'options' => $statusOptions,
                'required' => true,
            ]) ?>
            <div class="orbit-field-note">
                <?= __('Brouillon pour préparer, actif pour suivre, archivé pour conserver en lecture seule.') ?>
            </div>
        </div>
    </section>

    <div class="orbit-form-actions">
        <?= $this->Form->button(__('Enregistrer les modifications')) ?>
        <?= $this->Html->link(__('Annuler'), ['action' => 'view', $project->id], ['class' => 'button button-outline']) ?>
    </div>
    <?= $this->Form->end() ?>
</div>
