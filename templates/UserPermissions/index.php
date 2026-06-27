<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\UserPermission> $userPermissions
 */
?>
<div class="userPermissions index content">
    <?= $this->Html->link(__('New User Permission'), ['action' => 'add'], ['class' => 'button float-right']) ?>
    <h3><?= __('User Permissions') ?></h3>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th><?= $this->Paginator->sort('id') ?></th>
                    <th><?= $this->Paginator->sort('user_id') ?></th>
                    <th><?= $this->Paginator->sort('role') ?></th>
                    <th><?= $this->Paginator->sort('scope_level') ?></th>
                    <th><?= $this->Paginator->sort('department_id') ?></th>
                    <th><?= $this->Paginator->sort('service_id') ?></th>
                    <th><?= $this->Paginator->sort('manager_visibility') ?></th>
                    <th><?= $this->Paginator->sort('created_at') ?></th>
                    <th><?= $this->Paginator->sort('updated_at') ?></th>
                    <th class="actions"><?= __('Actions') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($userPermissions as $userPermission): ?>
                <tr>
                    <td><?= $this->Number->format($userPermission->id) ?></td>
                    <td><?= $userPermission->hasValue('user') ? $this->Html->link($userPermission->user->first_name, ['controller' => 'Users', 'action' => 'view', $userPermission->user->id]) : '' ?></td>
                    <td><?= h($userPermission->role) ?></td>
                    <td><?= h($userPermission->scope_level) ?></td>
                    <td><?= $userPermission->hasValue('department') ? $this->Html->link($userPermission->department->name, ['controller' => 'Departments', 'action' => 'view', $userPermission->department->id]) : '' ?></td>
                    <td><?= $userPermission->hasValue('service') ? $this->Html->link($userPermission->service->name, ['controller' => 'Services', 'action' => 'view', $userPermission->service->id]) : '' ?></td>
                    <td><?= h($userPermission->manager_visibility) ?></td>
                    <td><?= h($userPermission->created_at) ?></td>
                    <td><?= h($userPermission->updated_at) ?></td>
                    <td class="actions">
                        <?= $this->Html->link(__('View'), ['action' => 'view', $userPermission->id]) ?>
                        <?= $this->Html->link(__('Edit'), ['action' => 'edit', $userPermission->id]) ?>
                        <?= $this->Form->postLink(
                            __('Delete'),
                            ['action' => 'delete', $userPermission->id],
                            [
                                'method' => 'delete',
                                'confirm' => __('Are you sure you want to delete # {0}?', $userPermission->id),
                            ]
                        ) ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="paginator">
        <ul class="pagination">
            <?= $this->Paginator->first('<< ' . __('first')) ?>
            <?= $this->Paginator->prev('< ' . __('previous')) ?>
            <?= $this->Paginator->numbers() ?>
            <?= $this->Paginator->next(__('next') . ' >') ?>
            <?= $this->Paginator->last(__('last') . ' >>') ?>
        </ul>
        <p><?= $this->Paginator->counter(__('Page {{page}} of {{pages}}, showing {{current}} record(s) out of {{count}} total')) ?></p>
    </div>
</div>