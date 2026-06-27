<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Role $role
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Html->link(__('Edit Role'), ['action' => 'edit', $role->id], ['class' => 'side-nav-item']) ?>
            <?= $this->Form->postLink(__('Delete Role'), ['action' => 'delete', $role->id], ['confirm' => __('Are you sure you want to delete # {0}?', $role->id), 'class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('List Roles'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('New Role'), ['action' => 'add'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="roles view content">
            <h3><?= h($role->name) ?></h3>
            <table>
                <tr>
                    <th><?= __('Department') ?></th>
                    <td><?= $role->hasValue('department') ? $this->Html->link($role->department->name, ['controller' => 'Departments', 'action' => 'view', $role->department->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Name') ?></th>
                    <td><?= h($role->name) ?></td>
                </tr>
                <tr>
                    <th><?= __('Id') ?></th>
                    <td><?= $this->Number->format($role->id) ?></td>
                </tr>
                <tr>
                    <th><?= __('Created At') ?></th>
                    <td><?= h($role->created_at) ?></td>
                </tr>
                <tr>
                    <th><?= __('Updated At') ?></th>
                    <td><?= h($role->updated_at) ?></td>
                </tr>
            </table>
            <div class="related">
                <h4><?= __('Related Activity Role Loads') ?></h4>
                <?php if (!empty($role->activity_role_loads)) : ?>
                <div class="table-responsive">
                    <table>
                        <tr>
                            <th><?= __('Id') ?></th>
                            <th><?= __('Activity Id') ?></th>
                            <th><?= __('Month Key') ?></th>
                            <th><?= __('Load Value') ?></th>
                            <th><?= __('Created At') ?></th>
                            <th><?= __('Updated At') ?></th>
                            <th class="actions"><?= __('Actions') ?></th>
                        </tr>
                        <?php foreach ($role->activity_role_loads as $activityRoleLoad) : ?>
                        <tr>
                            <td><?= h($activityRoleLoad->id) ?></td>
                            <td><?= h($activityRoleLoad->activity_id) ?></td>
                            <td><?= h($activityRoleLoad->month_key) ?></td>
                            <td><?= h($activityRoleLoad->load_value) ?></td>
                            <td><?= h($activityRoleLoad->created_at) ?></td>
                            <td><?= h($activityRoleLoad->updated_at) ?></td>
                            <td class="actions">
                                <?= $this->Html->link(__('View'), ['controller' => 'ActivityRoleLoads', 'action' => 'view', $activityRoleLoad->id]) ?>
                                <?= $this->Html->link(__('Edit'), ['controller' => 'ActivityRoleLoads', 'action' => 'edit', $activityRoleLoad->id]) ?>
                                <?= $this->Form->postLink(
                                    __('Delete'),
                                    ['controller' => 'ActivityRoleLoads', 'action' => 'delete', $activityRoleLoad->id],
                                    [
                                        'method' => 'delete',
                                        'confirm' => __('Are you sure you want to delete # {0}?', $activityRoleLoad->id),
                                    ]
                                ) ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
                <?php endif; ?>
            </div>
            <div class="related">
                <h4><?= __('Related Employee Role Assignments') ?></h4>
                <?php if (!empty($role->employee_role_assignments)) : ?>
                <div class="table-responsive">
                    <table>
                        <tr>
                            <th><?= __('Id') ?></th>
                            <th><?= __('Employee Team Assignment Id') ?></th>
                            <th><?= __('Start Month') ?></th>
                            <th><?= __('End Month') ?></th>
                            <th><?= __('Allocation Percent') ?></th>
                            <th><?= __('Created At') ?></th>
                            <th><?= __('Updated At') ?></th>
                            <th class="actions"><?= __('Actions') ?></th>
                        </tr>
                        <?php foreach ($role->employee_role_assignments as $employeeRoleAssignment) : ?>
                        <tr>
                            <td><?= h($employeeRoleAssignment->id) ?></td>
                            <td><?= h($employeeRoleAssignment->employee_team_assignment_id) ?></td>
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
