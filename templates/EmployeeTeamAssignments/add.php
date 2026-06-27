<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\EmployeeTeamAssignment $employeeTeamAssignment
 * @var \Cake\Collection\CollectionInterface|string[] $employees
 * @var \Cake\Collection\CollectionInterface|string[] $teams
 * @var \App\Model\Entity\Employee|null $selectedEmployee
 */
$employeeName = null;
if ($selectedEmployee !== null) {
    $employeeName = trim($selectedEmployee->first_name . ' ' . $selectedEmployee->last_name);
    if ($employeeName === '') {
        $employeeName = __('Salarié sans nom');
    }
}
?>
<div class="employeeTeamAssignments form content orbit-guided-form">
    <div class="orbit-page-header">
        <div class="orbit-page-title">
            <h1><?= __('Ajouter à une équipe') ?></h1>
            <p><?= __('Renseignez l’équipe, la période et le taux d’occupation. Le retour se fait directement dans la grille Salariés.') ?></p>
        </div>
        <?= $this->Html->link(__('Retour à la grille Salariés'), ['controller' => 'Employees', 'action' => 'index'], ['class' => 'button button-outline']) ?>
    </div>

    <?php if ($employeeName !== null): ?>
        <div class="orbit-alert orbit-alert-info">
            <?= __('Contexte : nouvelle affectation équipe pour {0}.', $employeeName) ?>
        </div>
    <?php endif; ?>

    <?= $this->Form->create($employeeTeamAssignment, ['class' => 'orbit-form-flow']) ?>
    <section class="orbit-form-section">
        <div class="orbit-form-section-heading">
            <span class="orbit-step">1</span>
            <div>
                <h2><?= __('Salarié et équipe') ?></h2>
                <p><?= __('Sélectionnez l’équipe à laquelle le salarié contribue sur la période.') ?></p>
            </div>
        </div>
        <div class="orbit-form-grid">
            <?= $this->Form->control('employee_id', [
                'label' => __('Salarié'),
                'options' => $employees,
                'empty' => __('Choisir un salarié'),
                'required' => true,
            ]) ?>
            <?= $this->Form->control('team_id', [
                'label' => __('Équipe'),
                'options' => $teams,
                'empty' => __('Choisir une équipe'),
                'required' => true,
            ]) ?>
        </div>
    </section>

    <section class="orbit-form-section">
        <div class="orbit-form-section-heading">
            <span class="orbit-step">2</span>
            <div>
                <h2><?= __('Période et occupation') ?></h2>
                <p><?= __('Le taux d’occupation représente la part de temps du salarié réservée à cette équipe.') ?></p>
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
            <?= $this->Form->control('occupation_percent', [
                'label' => __('Occupation dans l’équipe (%)'),
                'type' => 'number',
                'min' => 0,
                'max' => 100,
                'step' => 1,
                'required' => true,
            ]) ?>
            <div class="orbit-field-note">
                <?= __('Exemple : 100 pour un temps plein dans cette équipe, 50 pour une moitié de temps.') ?>
            </div>
        </div>
    </section>

    <div class="orbit-form-actions">
        <?= $this->Form->button(__('Ajouter à l’équipe')) ?>
        <?= $this->Html->link(__('Annuler'), ['controller' => 'Employees', 'action' => 'index'], ['class' => 'button button-outline']) ?>
    </div>
    <?= $this->Form->end() ?>
</div>
