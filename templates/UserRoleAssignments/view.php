<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\UserRoleAssignment $userRoleAssignment
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Html->link(__('Edit User Role Assignment'), ['action' => 'edit', $userRoleAssignment->id], ['class' => 'side-nav-item']) ?>
            <?= $this->Form->postLink(__('Delete User Role Assignment'), ['action' => 'delete', $userRoleAssignment->id], ['confirm' => __('Are you sure you want to delete # {0}?', $userRoleAssignment->id), 'class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('List User Role Assignments'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('New User Role Assignment'), ['action' => 'add'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="userRoleAssignments view content">
            <h3><?= h($userRoleAssignment->id) ?></h3>
            <table>
                <tr>
                    <th><?= __('User Team Assignment') ?></th>
                    <td><?= $userRoleAssignment->hasValue('user_team_assignment') ? $this->Html->link($userRoleAssignment->user_team_assignment->id, ['controller' => 'UserTeamAssignments', 'action' => 'view', $userRoleAssignment->user_team_assignment->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Role') ?></th>
                    <td><?= $userRoleAssignment->hasValue('role') ? $this->Html->link($userRoleAssignment->role->name, ['controller' => 'Roles', 'action' => 'view', $userRoleAssignment->role->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Start Month') ?></th>
                    <td><?= h($userRoleAssignment->start_month) ?></td>
                </tr>
                <tr>
                    <th><?= __('End Month') ?></th>
                    <td><?= h($userRoleAssignment->end_month) ?></td>
                </tr>
                <tr>
                    <th><?= __('Id') ?></th>
                    <td><?= $this->Number->format($userRoleAssignment->id) ?></td>
                </tr>
                <tr>
                    <th><?= __('Allocation Percent') ?></th>
                    <td><?= $this->Number->format($userRoleAssignment->allocation_percent) ?></td>
                </tr>
                <tr>
                    <th><?= __('Created At') ?></th>
                    <td><?= h($userRoleAssignment->created_at) ?></td>
                </tr>
                <tr>
                    <th><?= __('Updated At') ?></th>
                    <td><?= h($userRoleAssignment->updated_at) ?></td>
                </tr>
            </table>
        </div>
    </div>
</div>