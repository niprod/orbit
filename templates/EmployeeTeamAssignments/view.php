<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\EmployeeTeamAssignment $employeeTeamAssignment
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Html->link(__('Edit Employee Team Assignment'), ['action' => 'edit', $employeeTeamAssignment->id], ['class' => 'side-nav-item']) ?>
            <?= $this->Form->postLink(__('Delete Employee Team Assignment'), ['action' => 'delete', $employeeTeamAssignment->id], ['confirm' => __('Are you sure you want to delete # {0}?', $employeeTeamAssignment->id), 'class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('List Employee Team Assignments'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('New Employee Team Assignment'), ['action' => 'add'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="employeeTeamAssignments view content">
            <h3><?= h($employeeTeamAssignment->id) ?></h3>
            <table>
                <tr>
                    <th><?= __('Employee') ?></th>
                    <td><?= $employeeTeamAssignment->hasValue('employee') ? $this->Html->link($employeeTeamAssignment->employee->first_name, ['controller' => 'Employees', 'action' => 'view', $employeeTeamAssignment->employee->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Team') ?></th>
                    <td><?= $employeeTeamAssignment->hasValue('team') ? $this->Html->link($employeeTeamAssignment->team->name, ['controller' => 'Teams', 'action' => 'view', $employeeTeamAssignment->team->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Start Month') ?></th>
                    <td><?= h($employeeTeamAssignment->start_month) ?></td>
                </tr>
                <tr>
                    <th><?= __('End Month') ?></th>
                    <td><?= h($employeeTeamAssignment->end_month) ?></td>
                </tr>
                <tr>
                    <th><?= __('Id') ?></th>
                    <td><?= $this->Number->format($employeeTeamAssignment->id) ?></td>
                </tr>
                <tr>
                    <th><?= __('Occupation Percent') ?></th>
                    <td><?= $this->Number->format($employeeTeamAssignment->occupation_percent) ?></td>
                </tr>
                <tr>
                    <th><?= __('Created At') ?></th>
                    <td><?= h($employeeTeamAssignment->created_at) ?></td>
                </tr>
                <tr>
                    <th><?= __('Updated At') ?></th>
                    <td><?= h($employeeTeamAssignment->updated_at) ?></td>
                </tr>
            </table>
            <div class="related">
                <h4><?= __('Related Employee Role Assignments') ?></h4>
                <?php if (!empty($employeeTeamAssignment->employee_role_assignments)) : ?>
                <div class="table-responsive">
                    <table>
                        <tr>
                            <th><?= __('Id') ?></th>
                            <th><?= __('Role Id') ?></th>
                            <th><?= __('Start Month') ?></th>
                            <th><?= __('End Month') ?></th>
                            <th><?= __('Allocation Percent') ?></th>
                            <th><?= __('Created At') ?></th>
                            <th><?= __('Updated At') ?></th>
                            <th class="actions"><?= __('Actions') ?></th>
                        </tr>
                        <?php foreach ($employeeTeamAssignment->employee_role_assignments as $employeeRoleAssignment) : ?>
                        <tr>
                            <td><?= h($employeeRoleAssignment->id) ?></td>
                            <td><?= h($employeeRoleAssignment->role_id) ?></td>
                            <td><?= h($employeeRoleAssignment->start_month) ?></td>
                            <td><?= h($employeeRoleAssignment->end_month) ?></td>
                            <td><?= h($employeeRoleAssignment->allocation_percent) ?></td>
                            <td><?= h($employeeRoleAssignment->created_at) ?></td>
                            <td><?= h($employeeRoleAssignment->updated_at) ?></td>
                            <td class="actions">
                                <?= $this->Html->link(__('View'), ['controller' => 'EmployeeRoleAssignments', 'action' => 'view', $employeeRoleAssignment->id]) ?>
                                <?= $this->Html->link(__('Edit'), ['controller' => 'EmployeeRoleAssignments', 'action' => 'edit', $employeeRoleAssignment->id]) ?>
                                <?= $this->Form->postLink(
                                    __('Delete'),
                                    ['controller' => 'EmployeeRoleAssignments', 'action' => 'delete', $employeeRoleAssignment->id],
                                    [
                                        'method' => 'delete',
                                        'confirm' => __('Are you sure you want to delete # {0}?', $employeeRoleAssignment->id),
                                    ]
                                ) ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
