<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\UserRoleAssignment> $userRoleAssignments
 */
?>
<div class="userRoleAssignments index content">
    <?= $this->Html->link(__('New User Role Assignment'), ['action' => 'add'], ['class' => 'button float-right']) ?>
    <h3><?= __('User Role Assignments') ?></h3>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th><?= $this->Paginator->sort('id') ?></th>
                    <th><?= $this->Paginator->sort('user_team_assignment_id') ?></th>
                    <th><?= $this->Paginator->sort('role_id') ?></th>
                    <th><?= $this->Paginator->sort('start_month') ?></th>
                    <th><?= $this->Paginator->sort('end_month') ?></th>
                    <th><?= $this->Paginator->sort('allocation_percent') ?></th>
                    <th><?= $this->Paginator->sort('created_at') ?></th>
                    <th><?= $this->Paginator->sort('updated_at') ?></th>
                    <th class="actions"><?= __('Actions') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($userRoleAssignments as $userRoleAssignment): ?>
                <tr>
                    <td><?= $this->Number->format($userRoleAssignment->id) ?></td>
                    <td><?= $userRoleAssignment->hasValue('user_team_assignment') ? $this->Html->link($userRoleAssignment->user_team_assignment->id, ['controller' => 'UserTeamAssignments', 'action' => 'view', $userRoleAssignment->user_team_assignment->id]) : '' ?></td>
                    <td><?= $userRoleAssignment->hasValue('role') ? $this->Html->link($userRoleAssignment->role->name, ['controller' => 'Roles', 'action' => 'view', $userRoleAssignment->role->id]) : '' ?></td>
                    <td><?= h($userRoleAssignment->start_month) ?></td>
                    <td><?= h($userRoleAssignment->end_month) ?></td>
                    <td><?= $this->Number->format($userRoleAssignment->allocation_percent) ?></td>
                    <td><?= h($userRoleAssignment->created_at) ?></td>
                    <td><?= h($userRoleAssignment->updated_at) ?></td>
                    <td class="actions">
                        <?= $this->Html->link(__('View'), ['action' => 'view', $userRoleAssignment->id]) ?>
                        <?= $this->Html->link(__('Edit'), ['action' => 'edit', $userRoleAssignment->id]) ?>
                        <?= $this->Form->postLink(
                            __('Delete'),
                            ['action' => 'delete', $userRoleAssignment->id],
                            [
                                'method' => 'delete',
                                'confirm' => __('Are you sure you want to delete # {0}?', $userRoleAssignment->id),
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