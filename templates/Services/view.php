<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Service $service
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Html->link(__('Edit Service'), ['action' => 'edit', $service->id], ['class' => 'side-nav-item']) ?>
            <?= $this->Form->postLink(__('Delete Service'), ['action' => 'delete', $service->id], ['confirm' => __('Are you sure you want to delete # {0}?', $service->id), 'class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('List Services'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('New Service'), ['action' => 'add'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="services view content">
            <h3><?= h($service->name) ?></h3>
            <table>
                <tr>
                    <th><?= __('Department') ?></th>
                    <td><?= $service->hasValue('department') ? $this->Html->link($service->department->name, ['controller' => 'Departments', 'action' => 'view', $service->department->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Name') ?></th>
                    <td><?= h($service->name) ?></td>
                </tr>
                <tr>
                    <th><?= __('Responsible User') ?></th>
                    <td><?= $service->hasValue('responsible_user') ? $this->Html->link($service->responsible_user->first_name, ['controller' => 'Users', 'action' => 'view', $service->responsible_user->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Id') ?></th>
                    <td><?= $this->Number->format($service->id) ?></td>
                </tr>
                <tr>
                    <th><?= __('Created At') ?></th>
                    <td><?= h($service->created_at) ?></td>
                </tr>
                <tr>
                    <th><?= __('Updated At') ?></th>
                    <td><?= h($service->updated_at) ?></td>
                </tr>
            </table>
            <div class="related">
                <h4><?= __('Related Projects') ?></h4>
                <?php if (!empty($service->projects)) : ?>
                <div class="table-responsive">
                    <table>
                        <tr>
                            <th><?= __('Id') ?></th>
                            <th><?= __('Parent Project Id') ?></th>
                            <th><?= __('Organization Level') ?></th>
                            <th><?= __('Department Id') ?></th>
                            <th><?= __('Team Id') ?></th>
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
                        <?php foreach ($service->projects as $project) : ?>
                        <tr>
                            <td><?= h($project->id) ?></td>
                            <td><?= h($project->parent_project_id) ?></td>
                            <td><?= h($project->organization_level) ?></td>
                            <td><?= h($project->department_id) ?></td>
                            <td><?= h($project->team_id) ?></td>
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
                <h4><?= __('Related Teams') ?></h4>
                <?php if (!empty($service->teams)) : ?>
                <div class="table-responsive">
                    <table>
                        <tr>
                            <th><?= __('Id') ?></th>
                            <th><?= __('Department Id') ?></th>
                            <th><?= __('Name') ?></th>
                            <th><?= __('Created At') ?></th>
                            <th><?= __('Updated At') ?></th>
                            <th class="actions"><?= __('Actions') ?></th>
                        </tr>
                        <?php foreach ($service->teams as $team) : ?>
                        <tr>
                            <td><?= h($team->id) ?></td>
                            <td><?= h($team->department_id) ?></td>
                            <td><?= h($team->name) ?></td>
                            <td><?= h($team->created_at) ?></td>
                            <td><?= h($team->updated_at) ?></td>
                            <td class="actions">
                                <?= $this->Html->link(__('View'), ['controller' => 'Teams', 'action' => 'view', $team->id]) ?>
                                <?= $this->Html->link(__('Edit'), ['controller' => 'Teams', 'action' => 'edit', $team->id]) ?>
                                <?= $this->Form->postLink(
                                    __('Delete'),
                                    ['controller' => 'Teams', 'action' => 'delete', $team->id],
                                    [
                                        'method' => 'delete',
                                        'confirm' => __('Are you sure you want to delete # {0}?', $team->id),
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
                <h4><?= __('Related User Permissions') ?></h4>
                <?php if (!empty($service->user_permissions)) : ?>
                <div class="table-responsive">
                    <table>
                        <tr>
                            <th><?= __('Id') ?></th>
                            <th><?= __('User Id') ?></th>
                            <th><?= __('Role') ?></th>
                            <th><?= __('Scope Level') ?></th>
                            <th><?= __('Department Id') ?></th>
                            <th><?= __('Manager Visibility') ?></th>
                            <th><?= __('Created At') ?></th>
                            <th><?= __('Updated At') ?></th>
                            <th class="actions"><?= __('Actions') ?></th>
                        </tr>
                        <?php foreach ($service->user_permissions as $userPermission) : ?>
                        <tr>
                            <td><?= h($userPermission->id) ?></td>
                            <td><?= h($userPermission->user_id) ?></td>
                            <td><?= h($userPermission->role) ?></td>
                            <td><?= h($userPermission->scope_level) ?></td>
                            <td><?= h($userPermission->department_id) ?></td>
                            <td><?= h($userPermission->manager_visibility) ?></td>
                            <td><?= h($userPermission->created_at) ?></td>
                            <td><?= h($userPermission->updated_at) ?></td>
                            <td class="actions">
                                <?= $this->Html->link(__('View'), ['controller' => 'UserPermissions', 'action' => 'view', $userPermission->id]) ?>
                                <?= $this->Html->link(__('Edit'), ['controller' => 'UserPermissions', 'action' => 'edit', $userPermission->id]) ?>
                                <?= $this->Form->postLink(
                                    __('Delete'),
                                    ['controller' => 'UserPermissions', 'action' => 'delete', $userPermission->id],
                                    [
                                        'method' => 'delete',
                                        'confirm' => __('Are you sure you want to delete # {0}?', $userPermission->id),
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