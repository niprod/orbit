<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\EmployeeRoleAssignment $employeeRoleAssignment
 * @var \Cake\Collection\CollectionInterface|string[] $employeeTeamAssignments
 * @var \Cake\Collection\CollectionInterface|string[] $roles
 * @var \App\Model\Entity\EmployeeTeamAssignment|null $selectedTeamAssignment
 */
$contextLabel = null;
if ($selectedTeamAssignment !== null) {
    $employeeName = trim(($selectedTeamAssignment->employee->first_name ?? '') . ' ' . ($selectedTeamAssignment->employee->last_name ?? ''));
    if ($employeeName === '') {
        $employeeName = __('Salarié sans nom');
    }
    $teamName = $selectedTeamAssignment->team->name ?? __('Équipe inconnue');
    $contextLabel = __('{0} dans l’équipe {1}', $employeeName, $teamName);
}
?>
<div class="employeeRoleAssignments form content orbit-guided-form">
    <div class="orbit-page-header">
        <div class="orbit-page-title">
            <h1><?= __('Ajouter un rôle salarié') ?></h1>
            <p><?= __('Ajoutez un rôle à une affectation équipe existante. Le retour se fait directement dans la grille Salariés.') ?></p>
        </div>
        <?= $this->Html->link(__('Retour à la grille Salariés'), ['controller' => 'Employees', 'action' => 'index'], ['class' => 'button button-outline']) ?>
    </div>

    <?php if ($contextLabel !== null): ?>
        <div class="orbit-alert orbit-alert-info">
            <?= __('Contexte : nouveau rôle pour {0}.', $contextLabel) ?>
        </div>
    <?php endif; ?>

    <?= $this->Form->create($employeeRoleAssignment, ['class' => 'orbit-form-flow']) ?>
    <section class="orbit-form-section">
        <div class="orbit-form-section-heading">
            <span class="orbit-step">1</span>
            <div>
                <h2><?= __('Affectation et rôle') ?></h2>
                <p><?= __('Choisissez l’affectation équipe puis le rôle à répartir dans cette équipe.') ?></p>
            </div>
        </div>
        <div class="orbit-form-grid">
            <?= $this->Form->control('employee_team_assignment_id', [
                'label' => __('Affectation équipe'),
                'options' => $employeeTeamAssignments,
                'empty' => __('Choisir une affectation'),
                'required' => true,
            ]) ?>
            <?= $this->Form->control('role_id', [
                'label' => __('Rôle'),
                'options' => $roles,
                'empty' => __('Choisir un rôle'),
                'required' => true,
            ]) ?>
        </div>
    </section>

    <section class="orbit-form-section">
        <div class="orbit-form-section-heading">
            <span class="orbit-step">2</span>
            <div>
                <h2><?= __('Période et allocation') ?></h2>
                <p><?= __('L’allocation répartit l’occupation équipe entre les rôles du salarié.') ?></p>
            </div>
        </div>
        <div class="orbit-form-grid">
            <?= $this->Form->control('start_month', [
                'label' => __('Mois de début'),
                'placeholder' => __('AAAA-MM'),
                'required' => true,
            ]) ?>
            <?= $this->Form->control('end_month', [
                'label' => __('Mois de fin'),
                'placeholder' => __('AAAA-MM'),
                'empty' => true,
                'required' => false,
            ]) ?>
            <?= $this->Form->control('allocation_percent', [
                'label' => __('Allocation sur ce rôle (%)'),
                'type' => 'number',
                'min' => 0,
                'max' => 100,
                'step' => 1,
                'required' => true,
            ]) ?>
            <div class="orbit-field-note">
                <?= __('La somme des rôles actifs d’une affectation équipe doit idéalement atteindre 100 %.') ?>
            </div>
        </div>
    </section>

    <div class="orbit-form-actions">
        <?= $this->Form->button(__('Ajouter le rôle')) ?>
        <?= $this->Html->link(__('Annuler'), ['controller' => 'Employees', 'action' => 'index'], ['class' => 'button button-outline']) ?>
    </div>
    <?= $this->Form->end() ?>
</div>
