<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\EmployeeTeamAssignment $employeeTeamAssignment
 * @var string[]|\Cake\Collection\CollectionInterface $employees
 * @var string[]|\Cake\Collection\CollectionInterface $teams
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Form->postLink(
                __('Delete'),
                ['action' => 'delete', $employeeTeamAssignment->id],
                ['confirm' => __('Are you sure you want to delete # {0}?', $employeeTeamAssignment->id), 'class' => 'side-nav-item']
            ) ?>
            <?= $this->Html->link(__('List Employee Team Assignments'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="employeeTeamAssignments form content">
            <?= $this->Form->create($employeeTeamAssignment) ?>
            <fieldset>
                <legend><?= __('Edit Employee Team Assignment') ?></legend>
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
