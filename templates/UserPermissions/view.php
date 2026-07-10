<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\UserPermission $userPermission
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Html->link(__('Edit User Permission'), ['action' => 'edit', $userPermission->id], ['class' => 'side-nav-item']) ?>
            <?= $this->Form->postLink(__('Delete User Permission'), ['action' => 'delete', $userPermission->id], ['confirm' => __('Are you sure you want to delete # {0}?', $userPermission->id), 'class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('List User Permissions'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('New User Permission'), ['action' => 'add'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="userPermissions view content">
            <h3><?= h($userPermission->role) ?></h3>
            <table>
                <tr>
                    <th><?= __('User') ?></th>
                    <td><?= $userPermission->hasValue('user') ? $this->Html->link($userPermission->user->first_name, ['controller' => 'Users', 'action' => 'view', $userPermission->user->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Role') ?></th>
                    <td><?= h($userPermission->role) ?></td>
                </tr>
                <tr>
                    <th><?= __('Scope Level') ?></th>
                    <td><?= h($userPermission->scope_level) ?></td>
                </tr>
                <tr>
                    <th><?= __('Department') ?></th>
                    <td><?= $userPermission->hasValue('department') ? $this->Html->link($userPermission->department->name, ['controller' => 'Departments', 'action' => 'view', $userPermission->department->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Service') ?></th>
                    <td><?= $userPermission->hasValue('service') ? $this->Html->link($userPermission->service->name, ['controller' => 'Services', 'action' => 'view', $userPermission->service->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Manager Visibility') ?></th>
                    <td><?= h($userPermission->manager_visibility) ?></td>
                </tr>
                <tr>
                    <th><?= __('Id') ?></th>
                    <td><?= $this->Number->format($userPermission->id) ?></td>
                </tr>
                <tr>
                    <th><?= __('Created At') ?></th>
                    <td><?= h($userPermission->created_at) ?></td>
                </tr>
                <tr>
                    <th><?= __('Updated At') ?></th>
                    <td><?= h($userPermission->updated_at) ?></td>
                </tr>
            </table>
        </div>
    </div>
</div>