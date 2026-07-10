<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Project $project
 * @var \Cake\Collection\CollectionInterface|string[] $parentProjects
 * @var \Cake\Collection\CollectionInterface|string[] $departments
 * @var \Cake\Collection\CollectionInterface|string[] $services
 * @var \Cake\Collection\CollectionInterface|string[] $teams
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
?>
<div class="projects form content orbit-guided-form">
    <div class="orbit-page-header">
        <div class="orbit-page-title">
            <h1><?= __('Nouveau projet') ?></h1>
            <p><?= __('Définissez le niveau, le périmètre et le rattachement avant de préparer les versions de planning.') ?></p>
        </div>
        <?= $this->Html->link(__('Retour aux projets'), ['action' => 'index'], ['class' => 'button button-outline']) ?>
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
                'placeholder' => __('Ex. Refonte portail client'),
            ]) ?>
            <?= $this->Form->control('code', [
                'label' => __('Code projet'),
                'placeholder' => __('Ex. PORTAIL-CLIENT'),
            ]) ?>
            <?= $this->Form->control('description', [
                'label' => __('Description'),
                'type' => 'textarea',
                'class' => 'orbit-form-wide',
                'placeholder' => __('Objectif, contexte ou périmètre fonctionnel.'),
            ]) ?>
        </div>
    </section>

    <section class="orbit-form-section">
        <div class="orbit-form-section-heading">
            <span class="orbit-step">2</span>
            <div>
                <h2><?= __('Niveau et périmètre') ?></h2>
                <p><?= __('Choisissez le niveau d’organisation, puis renseignez un seul périmètre correspondant à ce niveau.') ?></p>
            </div>
        </div>
        <div class="orbit-form-grid">
            <?= $this->Form->control('organization_level', [
                'label' => __('Niveau du projet'),
                'options' => $levelOptions,
                'empty' => __('Choisir un niveau'),
                'required' => true,
            ]) ?>
            <div class="orbit-field-note">
                <?= __('Un projet Société est automatiquement traité comme programme. Les autres niveaux ne sont pas des programmes.') ?>
            </div>
            <?= $this->Form->control('department_id', [
                'label' => __('Département concerné'),
                'options' => $departments,
                'empty' => __('Aucun département'),
                'required' => false,
            ]) ?>
            <div class="orbit-field-note">
                <?= __('À utiliser uniquement pour un projet de niveau Département.') ?>
            </div>
            <?= $this->Form->control('service_id', [
                'label' => __('Service concerné'),
                'options' => $services,
                'empty' => __('Aucun service'),
                'required' => false,
            ]) ?>
            <div class="orbit-field-note">
                <?= __('À utiliser uniquement pour un projet de niveau Service.') ?>
            </div>
            <?= $this->Form->control('team_id', [
                'label' => __('Équipe concernée'),
                'options' => $teams,
                'empty' => __('Aucune équipe'),
                'required' => false,
            ]) ?>
            <div class="orbit-field-note">
                <?= __('À utiliser uniquement pour un projet de niveau Équipe.') ?>
            </div>
        </div>
        <p class="orbit-form-help">
            <?= __('Règle MVP : société sans périmètre, département avec un département, service avec un service, équipe avec une équipe. Les champs non utiles sont ignorés à l’enregistrement.') ?>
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
                <p><?= __('Le statut pilote la visibilité métier du projet. Les versions de planning seront gérées ensuite depuis la fiche projet.') ?></p>
            </div>
        </div>
        <div class="orbit-form-grid">
            <?= $this->Form->control('status', [
                'label' => __('Statut du projet'),
                'options' => $statusOptions,
                'default' => 'draft',
                'required' => true,
            ]) ?>
            <div class="orbit-field-note">
                <?= __('Brouillon pour préparer, actif pour suivre, archivé pour conserver en lecture seule.') ?>
            </div>
        </div>
    </section>

    <div class="orbit-form-actions">
        <?= $this->Form->button(__('Créer le projet')) ?>
        <?= $this->Html->link(__('Annuler'), ['action' => 'index'], ['class' => 'button button-outline']) ?>
    </div>
    <?= $this->Form->end() ?>
</div>
