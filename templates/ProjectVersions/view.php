<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\ProjectVersion $projectVersion
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Html->link(__('Edit Project Version'), ['action' => 'edit', $projectVersion->id], ['class' => 'side-nav-item']) ?>
            <?= $this->Form->postLink(__('Delete Project Version'), ['action' => 'delete', $projectVersion->id], ['confirm' => __('Are you sure you want to delete # {0}?', $projectVersion->id), 'class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('List Project Versions'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('New Project Version'), ['action' => 'add'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="projectVersions view content">
            <h3><?= h($projectVersion->name) ?></h3>
            <table>
                <tr>
                    <th><?= __('Project') ?></th>
                    <td><?= $projectVersion->hasValue('project') ? $this->Html->link($projectVersion->project->name, ['controller' => 'Projects', 'action' => 'view', $projectVersion->project->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Name') ?></th>
                    <td><?= h($projectVersion->name) ?></td>
                </tr>
                <tr>
                    <th><?= __('Status') ?></th>
                    <td><?= h($projectVersion->status) ?></td>
                </tr>
                <tr>
                    <th><?= __('Id') ?></th>
                    <td><?= $this->Number->format($projectVersion->id) ?></td>
                </tr>
                <tr>
                    <th><?= __('Published At') ?></th>
                    <td><?= h($projectVersion->published_at) ?></td>
                </tr>
                <tr>
                    <th><?= __('Created At') ?></th>
                    <td><?= h($projectVersion->created_at) ?></td>
                </tr>
                <tr>
                    <th><?= __('Updated At') ?></th>
                    <td><?= h($projectVersion->updated_at) ?></td>
                </tr>
            </table>
            <div class="related">
                <h4><?= __('Related Activities') ?></h4>
                <?php if (!empty($projectVersion->activities)) : ?>
                <div class="table-responsive">
                    <table>
                        <tr>
                            <th><?= __('Id') ?></th>
                            <th><?= __('Project Id') ?></th>
                            <th><?= __('Parent Activity Id') ?></th>
                            <th><?= __('Name') ?></th>
                            <th><?= __('Start Date') ?></th>
                            <th><?= __('End Date') ?></th>
                            <th><?= __('Sort Order') ?></th>
                            <th><?= __('Created At') ?></th>
                            <th><?= __('Updated At') ?></th>
                            <th class="actions"><?= __('Actions') ?></th>
                        </tr>
                        <?php foreach ($projectVersion->activities as $activity) : ?>
                        <tr>
                            <td><?= h($activity->id) ?></td>
                            <td><?= h($activity->project_id) ?></td>
                            <td><?= h($activity->parent_activity_id) ?></td>
                            <td><?= h($activity->name) ?></td>
                            <td><?= h($activity->start_date) ?></td>
                            <td><?= h($activity->end_date) ?></td>
                            <td><?= h($activity->sort_order) ?></td>
                            <td><?= h($activity->created_at) ?></td>
                            <td><?= h($activity->updated_at) ?></td>
                            <td class="actions">
                                <?= $this->Html->link(__('View'), ['controller' => 'Activities', 'action' => 'view', $activity->id]) ?>
                                <?= $this->Html->link(__('Edit'), ['controller' => 'Activities', 'action' => 'edit', $activity->id]) ?>
                                <?= $this->Form->postLink(
                                    __('Delete'),
                                    ['controller' => 'Activities', 'action' => 'delete', $activity->id],
                                    [
                                        'method' => 'delete',
                                        'confirm' => __('Are you sure you want to delete # {0}?', $activity->id),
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
                <?php if (!empty($projectVersion->milestones)) : ?>
                <div class="table-responsive">
                    <table>
                        <tr>
                            <th><?= __('Id') ?></th>
                            <th><?= __('Project Id') ?></th>
                            <th><?= __('Stable Key') ?></th>
                            <th><?= __('Name') ?></th>
                            <th><?= __('Type') ?></th>
                            <th><?= __('Visibility') ?></th>
                            <th><?= __('Fixed Date') ?></th>
                            <th><?= __('Activity Id') ?></th>
                            <th><?= __('Linked Program Milestone Id') ?></th>
                            <th><?= __('Created At') ?></th>
                            <th><?= __('Updated At') ?></th>
                            <th class="actions"><?= __('Actions') ?></th>
                        </tr>
                        <?php foreach ($projectVersion->milestones as $milestone) : ?>
                        <tr>
                            <td><?= h($milestone->id) ?></td>
                            <td><?= h($milestone->project_id) ?></td>
                            <td><?= h($milestone->stable_key) ?></td>
                            <td><?= h($milestone->name) ?></td>
                            <td><?= h($milestone->type) ?></td>
                            <td><?= h($milestone->visibility) ?></td>
                            <td><?= h($milestone->fixed_date) ?></td>
                            <td><?= h($milestone->activity_id) ?></td>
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
            <div class="related">
                <h4><?= __('Related Publication Reports') ?></h4>
                <?php if (!empty($projectVersion->publication_reports)) : ?>
                <div class="table-responsive">
                    <table>
                        <tr>
                            <th><?= __('Id') ?></th>
                            <th><?= __('Root Project Id') ?></th>
                            <th><?= __('Project Id') ?></th>
                            <th><?= __('Title') ?></th>
                            <th><?= __('Summary') ?></th>
                            <th><?= __('Comment') ?></th>
                            <th><?= __('Created At') ?></th>
                            <th><?= __('Updated At') ?></th>
                            <th class="actions"><?= __('Actions') ?></th>
                        </tr>
                        <?php foreach ($projectVersion->publication_reports as $publicationReport) : ?>
                        <tr>
                            <td><?= h($publicationReport->id) ?></td>
                            <td><?= h($publicationReport->root_project_id) ?></td>
                            <td><?= h($publicationReport->project_id) ?></td>
                            <td><?= h($publicationReport->title) ?></td>
                            <td><?= h($publicationReport->summary) ?></td>
                            <td><?= h($publicationReport->comment) ?></td>
                            <td><?= h($publicationReport->created_at) ?></td>
                            <td><?= h($publicationReport->updated_at) ?></td>
                            <td class="actions">
                                <?= $this->Html->link(__('View'), ['controller' => 'PublicationReports', 'action' => 'view', $publicationReport->id]) ?>
                                <?= $this->Html->link(__('Edit'), ['controller' => 'PublicationReports', 'action' => 'edit', $publicationReport->id]) ?>
                                <?= $this->Form->postLink(
                                    __('Delete'),
                                    ['controller' => 'PublicationReports', 'action' => 'delete', $publicationReport->id],
                                    [
                                        'method' => 'delete',
                                        'confirm' => __('Are you sure you want to delete # {0}?', $publicationReport->id),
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