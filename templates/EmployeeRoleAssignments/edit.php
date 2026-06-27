<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\EmployeeRoleAssignment $employeeRoleAssignment
 * @var string[]|\Cake\Collection\CollectionInterface $employeeTeamAssignments
 * @var string[]|\Cake\Collection\CollectionInterface $roles
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Form->postLink(
                __('Delete'),
                ['action' => 'delete', $employeeRoleAssignment->id],
                ['confirm' => __('Are you sure you want to delete # {0}?', $employeeRoleAssignment->id), 'class' => 'side-nav-item']
            ) ?>
            <?= $this->Html->link(__('List Employee Role Assignments'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="employeeRoleAssignments form content">
            <?= $this->Form->create($employeeRoleAssignment) ?>
            <fieldset>
                <legend><?= __('Edit Employee Role Assignment') ?></legend>
                <?php
                    echo $this->Form->control('employee_team_assignment_id', ['options' => $employeeTeamAssignments]);
                    echo $this->Form->control('role_id', ['options' => $roles]);
                    echo $this->Form->control('start_month');
                    echo $this->Form->control('end_month');
                    echo $this->Form->control('allocation_percent');
                    echo $this->Form->control('created_at');
                    echo $this->Form->control('updated_at');
                ?>
            </fieldset>
            <?= $this->Form->button(__('Submit')) ?>
            <?= $this->Form->end() ?>
        </div>
    </div>
</div>
