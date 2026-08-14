<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Project $project
 * @var array<int|string, string> $parentProjects
 * @var array<int|string, string> $departments
 * @var array<int|string, string> $services
 * @var array<int|string, string> $teams
 * @var array{warnings: array<int, string>, blockers: array<int, string>}|null $diagnosis
 */
$levelOptions = ['team' => __('Équipe'), 'service' => __('Service'), 'department' => __('Département'), 'society' => __('Société / programme')];
?>
<div class="projects form content orbit-guided-form">
    <div class="orbit-page-header">
        <div class="orbit-page-title">
            <h1><?= __('Changer de périmètre') ?></h1>
            <p><?= h($project->code) ?> · <?= h($project->name) ?></p>
        </div>
        <?= $this->Html->link(__('Annuler'), ['action' => 'edit', $project->id], ['class' => 'button button-outline']) ?>
    </div>

    <?= $this->Form->create($project, ['class' => 'orbit-form-flow']) ?>
    <section class="orbit-form-section">
        <div class="orbit-form-section-heading"><span class="orbit-step">1</span><div><h2><?= __('Périmètre demandé') ?></h2><p><?= __('Choisissez le nouveau niveau et l’entité concernée. Seul le champ correspondant au niveau est proposé.') ?></p></div></div>
        <div class="orbit-form-grid">
            <?= $this->Form->control('organization_level', ['label' => __('Nouveau niveau'), 'options' => $levelOptions, 'required' => true]) ?>
            <div data-scope="department"><?= $this->Form->control('department_id', ['label' => __('Département'), 'options' => $departments, 'empty' => __('Choisir un département')]) ?></div>
            <div data-scope="service"><?= $this->Form->control('service_id', ['label' => __('Service'), 'options' => $services, 'empty' => __('Choisir un service')]) ?></div>
            <div data-scope="team"><?= $this->Form->control('team_id', ['label' => __('Équipe'), 'options' => $teams, 'empty' => __('Choisir une équipe')]) ?></div>
            <?= $this->Form->control('parent_project_id', ['label' => __('Projet parent'), 'options' => $parentProjects, 'empty' => __('Aucun parent'), 'required' => false]) ?>
            <div class="orbit-checkbox-panel orbit-form-wide"><?= $this->Form->control('has_level_skip', ['type' => 'checkbox', 'label' => __('Je confirme le saut de niveau, si le parent n’est pas au niveau immédiatement supérieur.')]) ?></div>
        </div>
    </section>

    <?php if ($diagnosis !== null): ?>
    <section class="orbit-form-section">
        <div class="orbit-form-section-heading"><span class="orbit-step">2</span><div><h2><?= __('Conséquences diagnostiquées') ?></h2><p><?= __('Vérifiez ces conséquences avant confirmation.') ?></p></div></div>
        <?php if ($diagnosis['warnings'] !== []): ?><ul><?php foreach ($diagnosis['warnings'] as $warning): ?><li><?= h($warning) ?></li><?php endforeach; ?></ul><?php endif; ?>
        <?php if ($diagnosis['blockers'] !== []): ?>
            <div class="orbit-alert orbit-alert-warning"><strong><?= __('Points bloquants') ?></strong><ul><?php foreach ($diagnosis['blockers'] as $blocker): ?><li><?= h($blocker) ?></li><?php endforeach; ?></ul></div>
        <?php else: ?>
            <div class="orbit-checkbox-panel"><?= $this->Form->control('scope_change_confirmed', ['type' => 'checkbox', 'label' => __('Je confirme avoir pris connaissance de ces conséquences et souhaite appliquer ce changement.')]) ?></div>
            <?= $this->Form->hidden('confirm_scope_change', ['value' => '1']) ?>
        <?php endif; ?>
    </section>
    <?php endif; ?>

    <div class="orbit-form-actions">
        <?php if ($diagnosis === null || $diagnosis['blockers'] !== []): ?>
            <?= $this->Form->button(__('Diagnostiquer les conséquences'), ['name' => 'diagnose_scope_change', 'value' => '1']) ?>
        <?php else: ?>
            <?= $this->Form->button(__('Confirmer le changement de périmètre')) ?>
        <?php endif; ?>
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
