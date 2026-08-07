<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Project $project
 * @var \Cake\Collection\CollectionInterface|array<string> $parentProjects
 * @var \Cake\Collection\CollectionInterface|array<string> $departments
 * @var \Cake\Collection\CollectionInterface|array<string> $services
 * @var \Cake\Collection\CollectionInterface|array<string> $teams
 */
$levelOptions = [
    'team' => __('Équipe'),
    'service' => __('Service'),
    'department' => __('Département'),
    'society' => __('Société / programme'),
];
?>
<div class="projects form content orbit-guided-form">
    <div class="orbit-page-header">
        <div class="orbit-page-title">
            <h1><?= __('Nouveau projet') ?></h1>
            <p><?= __('Indiquez son nom et son périmètre. Un planning de travail vide sera créé automatiquement.') ?></p>
        </div>
        <?= $this->Html->link(__('Retour aux projets'), ['action' => 'index'], ['class' => 'button button-outline']) ?>
    </div>

    <?= $this->Form->create($project, ['class' => 'orbit-form-flow']) ?>
    <section class="orbit-form-section">
        <div class="orbit-form-section-heading">
            <span class="orbit-step">1</span>
            <div>
                <h2><?= __('L’essentiel') ?></h2>
                <p><?= __('Les deux seules informations nécessaires pour démarrer.') ?></p>
            </div>
        </div>
        <div class="orbit-form-grid">
            <?= $this->Form->control('name', [
                'label' => __('Nom du projet'),
                'placeholder' => __('Ex. Refonte portail client'),
                'autofocus' => true,
            ]) ?>
            <?= $this->Form->control('organization_level', [
                'label' => __('Périmètre'),
                'options' => $levelOptions,
                'empty' => __('Choisir un périmètre'),
                'required' => true,
            ]) ?>
            <div data-scope="department">
                <?= $this->Form->control('department_id', ['label' => __('Département'), 'options' => $departments, 'empty' => __('Choisir un département')]) ?>
            </div>
            <div data-scope="service">
                <?= $this->Form->control('service_id', ['label' => __('Service'), 'options' => $services, 'empty' => __('Choisir un service')]) ?>
            </div>
            <div data-scope="team">
                <?= $this->Form->control('team_id', ['label' => __('Équipe'), 'options' => $teams, 'empty' => __('Choisir une équipe')]) ?>
            </div>
        </div>
    </section>

    <details class="orbit-form-section">
        <summary><?= __('Informations complémentaires (facultatif)') ?></summary>
        <div class="orbit-form-grid" style="margin-top:16px;">
            <?= $this->Form->control('code', ['label' => __('Code projet'), 'placeholder' => __('Généré automatiquement si vide'), 'required' => false]) ?>
            <?= $this->Form->control('parent_project_id', ['label' => __('Projet parent'), 'options' => $parentProjects, 'empty' => __('Aucun parent'), 'required' => false]) ?>
            <?= $this->Form->control('description', ['label' => __('Description'), 'type' => 'textarea', 'class' => 'orbit-form-wide', 'required' => false]) ?>
            <div class="orbit-checkbox-panel orbit-form-wide">
                <?= $this->Form->control('has_level_skip', ['type' => 'checkbox', 'label' => __('Je confirme que le rattachement saute un niveau')]) ?>
            </div>
        </div>
    </details>

    <div class="orbit-form-actions">
        <?= $this->Form->button(__('Créer et ouvrir le planning')) ?>
        <?= $this->Html->link(__('Annuler'), ['action' => 'index'], ['class' => 'button button-outline']) ?>
    </div>
    <?= $this->Form->end() ?>
</div>
<script>
(() => {
    const level = document.getElementById('organization-level');
    const scopes = document.querySelectorAll('[data-scope]');
    const refreshScopes = () => scopes.forEach((scope) => {
        const selected = scope.dataset.scope === level.value;
        scope.hidden = !selected;
        const select = scope.querySelector('select');
        select.disabled = !selected;
        select.required = selected;
    });
    level.addEventListener('change', refreshScopes);
    refreshScopes();
})();
</script>
