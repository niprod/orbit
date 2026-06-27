<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\EmployeeRoleAssignment $employeeRoleAssignment
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Html->link(__('Edit Employee Role Assignment'), ['action' => 'edit', $employeeRoleAssignment->id], ['class' => 'side-nav-item']) ?>
            <?= $this->Form->postLink(__('Delete Employee Role Assignment'), ['action' => 'delete', $employeeRoleAssignment->id], ['confirm' => __('Are you sure you want to delete # {0}?', $employeeRoleAssignment->id), 'class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('List Employee Role Assignments'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('New Employee Role Assignment'), ['action' => 'add'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="employeeRoleAssignments view content">
            <h3><?= h($employeeRoleAssignment->id) ?></h3>
            <table>
                <tr>
                    <th><?= __('Employee Team Assignment') ?></th>
                    <td><?= $employeeRoleAssignment->hasValue('employee_team_assignment') ? $this->Html->link($employeeRoleAssignment->employee_team_assignment->id, ['controller' => 'EmployeeTeamAssignments', 'action' => 'view', $employeeRoleAssignment->employee_team_assignment->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Role') ?></th>
                    <td><?= $employeeRoleAssignment->hasValue('role') ? $this->Html->link($employeeRoleAssignment->role->name, ['controller' => 'Roles', 'action' => 'view', $employeeRoleAssignment->role->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Start Month') ?></th>
                    <td><?= h($employeeRoleAssignment->start_month) ?></td>
                </tr>
                <tr>
                    <th><?= __('End Month') ?></th>
                    <td><?= h($employeeRoleAssignment->end_month) ?></td>
                </tr>
                <tr>
                    <th><?= __('Id') ?></th>
                    <td><?= $this->Number->format($employeeRoleAssignment->id) ?></td>
                </tr>
                <tr>
                    <th><?= __('Allocation Percent') ?></th>
                    <td><?= $this->Number->format($employeeRoleAssignment->allocation_percent) ?></td>
                </tr>
                <tr>
                    <th><?= __('Created At') ?></th>
                    <td><?= h($employeeRoleAssignment->created_at) ?></td>
                </tr>
                <tr>
                    <th><?= __('Updated At') ?></th>
                    <td><?= h($employeeRoleAssignment->updated_at) ?></td>
                </tr>
            </table>
        </div>
    </div>
</div>
