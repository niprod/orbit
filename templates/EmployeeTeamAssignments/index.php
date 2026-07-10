<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\EmployeeTeamAssignment> $employeeTeamAssignments
 */
?>
<div class="employeeTeamAssignments index content">
    <?= $this->Html->link(__('New Employee Team Assignment'), ['action' => 'add'], ['class' => 'button float-right']) ?>
    <h3><?= __('Employee Team Assignments') ?></h3>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th><?= $this->Paginator->sort('id') ?></th>
                    <th><?= $this->Paginator->sort('employee_id') ?></th>
                    <th><?= $this->Paginator->sort('team_id') ?></th>
                    <th><?= $this->Paginator->sort('start_month') ?></th>
                    <th><?= $this->Paginator->sort('end_month') ?></th>
                    <th><?= $this->Paginator->sort('occupation_percent') ?></th>
                    <th><?= $this->Paginator->sort('created_at') ?></th>
                    <th><?= $this->Paginator->sort('updated_at') ?></th>
                    <th class="actions"><?= __('Actions') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($employeeTeamAssignments as $employeeTeamAssignment): ?>
                <tr>
                    <td><?= $this->Number->format($employeeTeamAssignment->id) ?></td>
                    <td><?= $employeeTeamAssignment->hasValue('employee') ? $this->Html->link($employeeTeamAssignment->employee->first_name, ['controller' => 'Employees', 'action' => 'view', $employeeTeamAssignment->employee->id]) : '' ?></td>
                    <td><?= $employeeTeamAssignment->hasValue('team') ? $this->Html->link($employeeTeamAssignment->team->name, ['controller' => 'Teams', 'action' => 'view', $employeeTeamAssignment->team->id]) : '' ?></td>
                    <td><?= h($employeeTeamAssignment->start_month) ?></td>
                    <td><?= h($employeeTeamAssignment->end_month) ?></td>
                    <td><?= $this->Number->format($employeeTeamAssignment->occupation_percent) ?></td>
                    <td><?= h($employeeTeamAssignment->created_at) ?></td>
                    <td><?= h($employeeTeamAssignment->updated_at) ?></td>
                    <td class="actions">
                        <?= $this->Html->link(__('View'), ['action' => 'view', $employeeTeamAssignment->id]) ?>
                        <?= $this->Html->link(__('Edit'), ['action' => 'edit', $employeeTeamAssignment->id]) ?>
                        <?= $this->Form->postLink(
                            __('Delete'),
                            ['action' => 'delete', $employeeTeamAssignment->id],
                            [
                                'method' => 'delete',
                                'confirm' => __('Are you sure you want to delete # {0}?', $employeeTeamAssignment->id),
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
