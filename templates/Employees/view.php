<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Employee $employee
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Html->link(__('Modifier le salarié'), ['action' => 'edit', $employee->id], ['class' => 'side-nav-item']) ?>
            <?= $this->Form->postLink(__('Supprimer le salarié'), ['action' => 'delete', $employee->id], ['confirm' => __('Êtes-vous sûr de vouloir supprimer le salarié {0} ?', trim($employee->first_name . ' ' . $employee->last_name)), 'class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('Liste des salariés'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('Nouveau salarié'), ['action' => 'add'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="employees view content">
            <h3><?= h($employee->first_name) ?></h3>
            <table>
                <tr>
                    <th><?= __('First Name') ?></th>
                    <td><?= h($employee->first_name) ?></td>
                </tr>
                <tr>
                    <th><?= __('Last Name') ?></th>
                    <td><?= h($employee->last_name) ?></td>
                </tr>
                <tr>
                    <th><?= __('Email') ?></th>
                    <td><?= h($employee->email) ?></td>
                </tr>
                <tr>
                    <th><?= __('Id') ?></th>
                    <td><?= $this->Number->format($employee->id) ?></td>
                </tr>
                <tr>
                    <th><?= __('Start Date') ?></th>
                    <td><?= h($employee->start_date) ?></td>
                </tr>
                <tr>
                    <th><?= __('End Date') ?></th>
                    <td><?= h($employee->end_date) ?></td>
                </tr>
                <tr>
                    <th><?= __('Created At') ?></th>
                    <td><?= h($employee->created_at) ?></td>
                </tr>
                <tr>
                    <th><?= __('Updated At') ?></th>
                    <td><?= h($employee->updated_at) ?></td>
                </tr>
            </table>
            <div class="related">
                <h4><?= __('Related Employee Team Assignments') ?></h4>
                <?php if (!empty($employee->employee_team_assignments)) : ?>
                <div class="table-responsive">
                    <table>
                        <tr>
                            <th><?= __('Id') ?></th>
                            <th><?= __('Team Id') ?></th>
                            <th><?= __('Start Month') ?></th>
                            <th><?= __('End Month') ?></th>
                            <th><?= __('Occupation Percent') ?></th>
                            <th><?= __('Created At') ?></th>
                            <th><?= __('Updated At') ?></th>
                            <th class="actions"><?= __('Actions') ?></th>
                        </tr>
                        <?php foreach ($employee->employee_team_assignments as $employeeTeamAssignment) : ?>
                        <tr>
                            <td><?= h($employeeTeamAssignment->id) ?></td>
                            <td><?= h($employeeTeamAssignment->team_id) ?></td>
                            <td><?= h($employeeTeamAssignment->start_month) ?></td>
                            <td><?= h($employeeTeamAssignment->end_month) ?></td>
                            <td><?= h($employeeTeamAssignment->occupation_percent) ?></td>
                            <td><?= h($employeeTeamAssignment->created_at) ?></td>
                            <td><?= h($employeeTeamAssignment->updated_at) ?></td>
                            <td class="actions">
                                <?= $this->Html->link(__('View'), ['controller' => 'EmployeeTeamAssignments', 'action' => 'view', $employeeTeamAssignment->id]) ?>
                                <?= $this->Html->link(__('Edit'), ['controller' => 'EmployeeTeamAssignments', 'action' => 'edit', $employeeTeamAssignment->id]) ?>
                                <?= $this->Form->postLink(
                                    __('Delete'),
                                    ['controller' => 'EmployeeTeamAssignments', 'action' => 'delete', $employeeTeamAssignment->id],
                                    [
                                        'method' => 'delete',
                                        'confirm' => __('Are you sure you want to delete # {0}?', $employeeTeamAssignment->id),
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
