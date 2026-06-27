<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\EmployeeRoleAssignment> $employeeRoleAssignments
 */
?>
<div class="employeeRoleAssignments index content">
    <?= $this->Html->link(__('New Employee Role Assignment'), ['action' => 'add'], ['class' => 'button float-right']) ?>
    <h3><?= __('Employee Role Assignments') ?></h3>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th><?= $this->Paginator->sort('id') ?></th>
                    <th><?= $this->Paginator->sort('employee_team_assignment_id') ?></th>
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
                <?php foreach ($employeeRoleAssignments as $employeeRoleAssignment): ?>
                <tr>
                    <td><?= $this->Number->format($employeeRoleAssignment->id) ?></td>
                    <td><?= $employeeRoleAssignment->hasValue('employee_team_assignment') ? $this->Html->link($employeeRoleAssignment->employee_team_assignment->id, ['controller' => 'EmployeeTeamAssignments', 'action' => 'view', $employeeRoleAssignment->employee_team_assignment->id]) : '' ?></td>
                    <td><?= $employeeRoleAssignment->hasValue('role') ? $this->Html->link($employeeRoleAssignment->role->name, ['controller' => 'Roles', 'action' => 'view', $employeeRoleAssignment->role->id]) : '' ?></td>
                    <td><?= h($employeeRoleAssignment->start_month) ?></td>
                    <td><?= h($employeeRoleAssignment->end_month) ?></td>
                    <td><?= $this->Number->format($employeeRoleAssignment->allocation_percent) ?></td>
                    <td><?= h($employeeRoleAssignment->created_at) ?></td>
                    <td><?= h($employeeRoleAssignment->updated_at) ?></td>
                    <td class="actions">
                        <?= $this->Html->link(__('View'), ['action' => 'view', $employeeRoleAssignment->id]) ?>
                        <?= $this->Html->link(__('Edit'), ['action' => 'edit', $employeeRoleAssignment->id]) ?>
                        <?= $this->Form->postLink(
                            __('Delete'),
                            ['action' => 'delete', $employeeRoleAssignment->id],
                            [
                                'method' => 'delete',
                                'confirm' => __('Are you sure you want to delete # {0}?', $employeeRoleAssignment->id),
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
