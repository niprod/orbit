<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Activity $activity
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Html->link(__('Edit Activity'), ['action' => 'edit', $activity->id], ['class' => 'side-nav-item']) ?>
            <?= $this->Form->postLink(__('Delete Activity'), ['action' => 'delete', $activity->id], ['confirm' => __('Are you sure you want to delete # {0}?', $activity->id), 'class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('List Activities'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('New Activity'), ['action' => 'add'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="activities view content">
            <h3><?= h($activity->name) ?></h3>
            <table>
                <tr>
                    <th><?= __('Project Version') ?></th>
                    <td><?= $activity->hasValue('project_version') ? $this->Html->link($activity->project_version->name, ['controller' => 'ProjectVersions', 'action' => 'view', $activity->project_version->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Project') ?></th>
                    <td><?= $activity->hasValue('project') ? $this->Html->link($activity->project->name, ['controller' => 'Projects', 'action' => 'view', $activity->project->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Parent Activity') ?></th>
                    <td><?= $activity->hasValue('parent_activity') ? $this->Html->link($activity->parent_activity->name, ['controller' => 'Activities', 'action' => 'view', $activity->parent_activity->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Role') ?></th>
                    <td><?= $activity->hasValue('role') ? h($activity->role->name) : __('None') ?></td>
                </tr>
                <tr>
                    <th><?= __('Name') ?></th>
                    <td><?= h($activity->name) ?></td>
                </tr>
                <tr>
                    <th><?= __('Id') ?></th>
                    <td><?= $this->Number->format($activity->id) ?></td>
                </tr>
                <tr>
                    <th><?= __('Sort Order') ?></th>
                    <td><?= $this->Number->format($activity->sort_order) ?></td>
                </tr>
                <tr>
                    <th><?= __('Start Date') ?></th>
                    <td><?= h($activity->start_date) ?></td>
                </tr>
                <tr>
                    <th><?= __('End Date') ?></th>
                    <td><?= h($activity->end_date) ?></td>
                </tr>
                <tr>
                    <th><?= __('Created At') ?></th>
                    <td><?= h($activity->created_at) ?></td>
                </tr>
                <tr>
                    <th><?= __('Updated At') ?></th>
                    <td><?= h($activity->updated_at) ?></td>
                </tr>
            </table>
            <div class="related">
                <h4><?= __('Related Activity Milestone Dependencies') ?></h4>
                <?php if (!empty($activity->activity_milestone_dependencies)) : ?>
                <div class="table-responsive">
                    <table>
                        <tr>
                            <th><?= __('Id') ?></th>
                            <th><?= __('Source Project Id') ?></th>
                            <th><?= __('Milestone Stable Key') ?></th>
                            <th><?= __('Created At') ?></th>
                            <th><?= __('Updated At') ?></th>
                            <th class="actions"><?= __('Actions') ?></th>
                        </tr>
                        <?php foreach ($activity->activity_milestone_dependencies as $activityMilestoneDependency) : ?>
                        <tr>
                            <td><?= h($activityMilestoneDependency->id) ?></td>
                            <td><?= h($activityMilestoneDependency->source_project_id) ?></td>
                            <td><?= h($activityMilestoneDependency->milestone_stable_key) ?></td>
                            <td><?= h($activityMilestoneDependency->created_at) ?></td>
                            <td><?= h($activityMilestoneDependency->updated_at) ?></td>
                            <td class="actions">
                                <?= $this->Html->link(__('View'), ['controller' => 'ActivityMilestoneDependencies', 'action' => 'view', $activityMilestoneDependency->id]) ?>
                                <?= $this->Html->link(__('Edit'), ['controller' => 'ActivityMilestoneDependencies', 'action' => 'edit', $activityMilestoneDependency->id]) ?>
                                <?= $this->Form->postLink(
                                    __('Delete'),
                                    ['controller' => 'ActivityMilestoneDependencies', 'action' => 'delete', $activityMilestoneDependency->id],
                                    [
                                        'method' => 'delete',
                                        'confirm' => __('Are you sure you want to delete # {0}?', $activityMilestoneDependency->id),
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
                <h4><?= __('Related Activity Role Loads') ?></h4>
                <?php if (!empty($activity->activity_role_loads)) : ?>
                <div class="table-responsive">
                    <table>
                        <tr>
                            <th><?= __('Id') ?></th>
                            <th><?= __('Role Id') ?></th>
                            <th><?= __('Month Key') ?></th>
                            <th><?= __('Load Value') ?></th>
                            <th><?= __('Created At') ?></th>
                            <th><?= __('Updated At') ?></th>
                            <th class="actions"><?= __('Actions') ?></th>
                        </tr>
                        <?php foreach ($activity->activity_role_loads as $activityRoleLoad) : ?>
                        <tr>
                            <td><?= h($activityRoleLoad->id) ?></td>
                            <td><?= h($activityRoleLoad->role_id) ?></td>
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
                <h4><?= __('Related Milestones') ?></h4>
                <?php if (!empty($activity->milestones)) : ?>
                <div class="table-responsive">
                    <table>
                        <tr>
                            <th><?= __('Id') ?></th>
                            <th><?= __('Project Id') ?></th>
                            <th><?= __('Project Version Id') ?></th>
                            <th><?= __('Stable Key') ?></th>
                            <th><?= __('Name') ?></th>
                            <th><?= __('Type') ?></th>
                            <th><?= __('Visibility') ?></th>
                            <th><?= __('Fixed Date') ?></th>
                            <th><?= __('Linked Program Milestone Id') ?></th>
                            <th><?= __('Created At') ?></th>
                            <th><?= __('Updated At') ?></th>
                            <th class="actions"><?= __('Actions') ?></th>
                        </tr>
                        <?php foreach ($activity->milestones as $milestone) : ?>
                        <tr>
                            <td><?= h($milestone->id) ?></td>
                            <td><?= h($milestone->project_id) ?></td>
                            <td><?= h($milestone->project_version_id) ?></td>
                            <td><?= h($milestone->stable_key) ?></td>
                            <td><?= h($milestone->name) ?></td>
                            <td><?= h($milestone->type) ?></td>
                            <td><?= h($milestone->visibility) ?></td>
                            <td><?= h($milestone->fixed_date) ?></td>
                            <td><?= h($milestone->linked_program_milestone_id) ?></td>
                            <td><?= h($milestone->created_at) ?></td>
                            <td><?= h($milestone->updated_at) ?></td>
                            <td class="actions">
                                <?= $this->Html->link(__('View'), ['controller' => 'Milestones', 'action' => 'view', $milestone->id]) ?>
                                <?= $this->Html->link(__('Edit'), ['controller' => 'Milestones', 'action' => 'edit', $milestone->id]) ?>
                                <?= $this->Form->postLink(
                                    __('Delete'),
                                    ['controller' => 'Milestones', 'action' => 'delete', $milestone->id],
                                    [
                                        'method' => 'delete',
                                        'confirm' => __('Are you sure you want to delete # {0}?', $milestone->id),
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
