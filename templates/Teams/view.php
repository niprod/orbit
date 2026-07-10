<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Team $team
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Html->link(__('Edit Team'), ['action' => 'edit', $team->id], ['class' => 'side-nav-item']) ?>
            <?= $this->Form->postLink(__('Delete Team'), ['action' => 'delete', $team->id], ['confirm' => __('Are you sure you want to delete # {0}?', $team->id), 'class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('List Teams'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('New Team'), ['action' => 'add'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="teams view content">
            <h3><?= h($team->name) ?></h3>
            <table>
                <tr>
                    <th><?= __('Department') ?></th>
                    <td><?= $team->hasValue('department') ? $this->Html->link($team->department->name, ['controller' => 'Departments', 'action' => 'view', $team->department->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Service') ?></th>
                    <td><?= $team->hasValue('service') ? $this->Html->link($team->service->name, ['controller' => 'Services', 'action' => 'view', $team->service->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Name') ?></th>
                    <td><?= h($team->name) ?></td>
                </tr>
                <tr>
                    <th><?= __('Id') ?></th>
                    <td><?= $this->Number->format($team->id) ?></td>
                </tr>
                <tr>
                    <th><?= __('Created At') ?></th>
                    <td><?= h($team->created_at) ?></td>
                </tr>
                <tr>
                    <th><?= __('Updated At') ?></th>
                    <td><?= h($team->updated_at) ?></td>
                </tr>
            </table>
            <div class="related">
                <h4><?= __('Related Projects') ?></h4>
                <?php if (!empty($team->projects)) : ?>
                <div class="table-responsive">
                    <table>
                        <tr>
                            <th><?= __('Id') ?></th>
                            <th><?= __('Parent Project Id') ?></th>
                            <th><?= __('Organization Level') ?></th>
                            <th><?= __('Department Id') ?></th>
                            <th><?= __('Service Id') ?></th>
                            <th><?= __('Name') ?></th>
                            <th><?= __('Code') ?></th>
                            <th><?= __('Description') ?></th>
                            <th><?= __('Is Program') ?></th>
                            <th><?= __('Has Level Skip') ?></th>
                            <th><?= __('Status') ?></th>
                            <th><?= __('Created At') ?></th>
                            <th><?= __('Updated At') ?></th>
                            <th class="actions"><?= __('Actions') ?></th>
                        </tr>
                        <?php foreach ($team->projects as $project) : ?>
                        <tr>
                            <td><?= h($project->id) ?></td>
                            <td><?= h($project->parent_project_id) ?></td>
                            <td><?= h($project->organization_level) ?></td>
                            <td><?= h($project->department_id) ?></td>
                            <td><?= h($project->service_id) ?></td>
                            <td><?= h($project->name) ?></td>
                            <td><?= h($project->code) ?></td>
                            <td><?= h($project->description) ?></td>
                            <td><?= h($project->is_program) ?></td>
                            <td><?= h($project->has_level_skip) ?></td>
                            <td><?= h($project->status) ?></td>
                            <td><?= h($project->created_at) ?></td>
                            <td><?= h($project->updated_at) ?></td>
                            <td class="actions">
                                <?= $this->Html->link(__('View'), ['controller' => 'Projects', 'action' => 'view', $project->id]) ?>
                                <?= $this->Html->link(__('Edit'), ['controller' => 'Projects', 'action' => 'edit', $project->id]) ?>
                                <?= $this->Form->postLink(
                                    __('Delete'),
                                    ['controller' => 'Projects', 'action' => 'delete', $project->id],
                                    [
                                        'method' => 'delete',
                                        'confirm' => __('Are you sure you want to delete # {0}?', $project->id),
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
                <h4><?= __('Related Employee Team Assignments') ?></h4>
                <?php if (!empty($team->employee_team_assignments)) : ?>
                <div class="table-responsive">
                    <table>
                        <tr>
                            <th><?= __('Id') ?></th>
                            <th><?= __('Employee Id') ?></th>
                            <th><?= __('Start Month') ?></th>
                            <th><?= __('End Month') ?></th>
                            <th><?= __('Occupation Percent') ?></th>
                            <th><?= __('Created At') ?></th>
                            <th><?= __('Updated At') ?></th>
                            <th class="actions"><?= __('Actions') ?></th>
                        </tr>
                        <?php foreach ($team->employee_team_assignments as $employeeTeamAssignment) : ?>
                        <tr>
                            <td><?= h($employeeTeamAssignment->id) ?></td>
                            <td><?= h($employeeTeamAssignment->employee_id) ?></td>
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
