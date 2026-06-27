<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\EmployeeTeamAssignment $employeeTeamAssignment
 * @var \Cake\Collection\CollectionInterface|string[] $employees
 * @var \Cake\Collection\CollectionInterface|string[] $teams
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Html->link(__('List Employee Team Assignments'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="employeeTeamAssignments form content">
            <?= $this->Form->create($employeeTeamAssignment) ?>
            <fieldset>
                <legend><?= __('Add Employee Team Assignment') ?></legend>
                <?php
                    echo $this->Form->control('employee_id', ['options' => $employees]);
                    echo $this->Form->control('team_id', ['options' => $teams]);
                    echo $this->Form->control('start_month');
                    echo $this->Form->control('end_month');
                    echo $this->Form->control('occupation_percent');
                    echo $this->Form->control('created_at');
                    echo $this->Form->control('updated_at');
                ?>
            </fieldset>
            <?= $this->Form->button(__('Submit')) ?>
            <?= $this->Form->end() ?>
        </div>
    </div>
</div>
