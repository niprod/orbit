<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\ProjectVersion $projectVersion
 * @var array<int, string> $activityOptions
 * @var array<int, string> $milestoneOptions
 * @var bool $canManageProject
 */
?>
<div class="project-versions view content">
    <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:16px; margin-bottom:18px;">
        <div>
            <h3 style="margin-bottom:4px;"><?= h($projectVersion->name) ?></h3>
            <p style="margin:0; color:#667085;">
                <?= $projectVersion->project ? h($projectVersion->project->code) . ' · ' . h($projectVersion->project->name) : __('Unknown project') ?>
                · <?= h($projectVersion->status) ?>
            </p>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <?= $this->Html->link(__('Back to project'), ['controller' => 'Projects', 'action' => 'view', $projectVersion->project_id], ['class' => 'button']) ?>
            <?= $this->Html->link(__('All versions'), ['action' => 'index'], ['class' => 'button']) ?>
        </div>
    </div>

    <div style="display:grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap:12px; margin-bottom:20px;">
        <div class="card"><strong><?= h($projectVersion->status) ?></strong><div><?= __('Version status') ?></div></div>
        <div class="card"><strong><?= $projectVersion->published_at ? h($projectVersion->published_at->format('d/m/Y H:i')) : __('-') ?></strong><div><?= __('Published at') ?></div></div>
        <div class="card"><strong><?= h((string)count($projectVersion->activities ?? [])) ?></strong><div><?= __('Activities') ?></div></div>
        <div class="card"><strong><?= h((string)count($projectVersion->milestones ?? [])) ?></strong><div><?= __('Milestones') ?></div></div>
    </div>

    <section style="margin-bottom:24px;">
        <h4><?= __('Project scope') ?></h4>
        <ul>
            <li><?= __('Parent project') ?>: <?= $projectVersion->project && $projectVersion->project->parent_project ? h($projectVersion->project->parent_project->name) : __('None') ?></li>
            <li><?= __('Department') ?>: <?= $projectVersion->project && $projectVersion->project->department ? h($projectVersion->project->department->name) : __('None') ?></li>
            <li><?= __('Service') ?>: <?= $projectVersion->project && $projectVersion->project->service ? h($projectVersion->project->service->name) : __('None') ?></li>
            <li><?= __('Team') ?>: <?= $projectVersion->project && $projectVersion->project->team ? h($projectVersion->project->team->name) : __('None') ?></li>
        </ul>
    </section>

    <?php if ($projectVersion->status === 'draft' && $canManageProject): ?>
    <section style="margin-bottom:24px;">
        <h4><?= __('Quick add') ?></h4>
        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:16px;">
            <div>
                <h5 style="margin-top:0;"><?= __('Activity') ?></h5>
                <?= $this->Form->create(null, ['url' => ['controller' => 'Activities', 'action' => 'add']]) ?>
                <?= $this->Form->hidden('project_version_id', ['value' => $projectVersion->id]) ?>
                <?= $this->Form->hidden('project_id', ['value' => $projectVersion->project_id]) ?>
                <?= $this->Form->control('parent_activity_id', ['options' => $activityOptions, 'empty' => __('None'), 'label' => __('Parent')]) ?>
                <?= $this->Form->control('name') ?>
                <div style="display:grid; grid-template-columns: 1fr 1fr 1fr; gap:12px;">
                    <?= $this->Form->control('start_date', ['empty' => true]) ?>
                    <?= $this->Form->control('end_date', ['empty' => true]) ?>
                    <?= $this->Form->control('sort_order', ['value' => 0]) ?>
                </div>
                <?= $this->Form->button(__('Create activity')) ?>
                <?= $this->Form->end() ?>
            </div>
            <div>
                <h5 style="margin-top:0;"><?= __('Milestone') ?></h5>
                <?= $this->Form->create(null, ['url' => ['controller' => 'Milestones', 'action' => 'add']]) ?>
                <?= $this->Form->hidden('project_version_id', ['value' => $projectVersion->id]) ?>
                <?= $this->Form->hidden('project_id', ['value' => $projectVersion->project_id]) ?>
                <?= $this->Form->control('stable_key') ?>
                <?= $this->Form->control('name') ?>
                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:12px;">
                    <?= $this->Form->control('type', ['options' => ['fixed_date' => 'fixed_date', 'activity_end' => 'activity_end']]) ?>
                    <?= $this->Form->control('visibility', ['options' => ['private' => 'private', 'public' => 'public']]) ?>
                </div>
                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:12px;">
                    <?= $this->Form->control('fixed_date', ['empty' => true]) ?>
                    <?= $this->Form->control('activity_id', ['options' => $activityOptions, 'empty' => __('None'), 'label' => __('Activity')]) ?>
                </div>
                <?= $this->Form->control('linked_program_milestone_id', ['options' => $milestoneOptions, 'empty' => __('None')]) ?>
                <?= $this->Form->button(__('Create milestone')) ?>
                <?= $this->Form->end() ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <section style="margin-bottom:24px;">
        <h4><?= __('Activities') ?></h4>
        <?php if ($projectVersion->activities === []): ?>
            <p><?= __('No activity yet.') ?></p>
        <?php else: ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th><?= __('Name') ?></th>
                            <th><?= __('Dates') ?></th>
                            <th><?= __('Parent') ?></th>
                            <th><?= __('Loads') ?></th>
                            <th><?= __('Dependencies') ?></th>
                            <th class="actions"><?= __('Actions') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($projectVersion->activities as $activity): ?>
                        <tr>
                            <td><?= h($activity->name) ?></td>
                            <td>
                                <?= $activity->start_date ? h($activity->start_date->format('d/m/Y')) : __('-') ?>
                                -
                                <?= $activity->end_date ? h($activity->end_date->format('d/m/Y')) : __('-') ?>
                            </td>
                            <td><?= $activity->parent_activity ? h($activity->parent_activity->name) : __('None') ?></td>
                            <td><?= h((string)count($activity->activity_role_loads ?? [])) ?></td>
                            <td><?= h((string)count($activity->activity_milestone_dependencies ?? [])) ?></td>
                            <td class="actions">
                                <?= $this->Html->link(__('View'), ['controller' => 'Activities', 'action' => 'view', $activity->id]) ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section style="margin-bottom:24px;">
        <h4><?= __('Milestones') ?></h4>
        <?php if ($projectVersion->milestones === []): ?>
            <p><?= __('No milestone yet.') ?></p>
        <?php else: ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th><?= __('Stable key') ?></th>
                            <th><?= __('Name') ?></th>
                            <th><?= __('Type') ?></th>
                            <th><?= __('Visibility') ?></th>
                            <th><?= __('Date') ?></th>
                            <th><?= __('Activity') ?></th>
                            <th><?= __('Linked milestone') ?></th>
                            <th class="actions"><?= __('Actions') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($projectVersion->milestones as $milestone): ?>
                        <tr>
                            <td><?= h($milestone->stable_key) ?></td>
                            <td><?= h($milestone->name) ?></td>
                            <td><?= h($milestone->type) ?></td>
                            <td><?= h($milestone->visibility) ?></td>
                            <td><?= $milestone->fixed_date ? h($milestone->fixed_date->format('d/m/Y')) : ($milestone->activity ? h($milestone->activity->end_date?->format('d/m/Y') ?? '-') : __('-')) ?></td>
                            <td><?= $milestone->activity ? h($milestone->activity->name) : __('None') ?></td>
                            <td><?= $milestone->linked_program_milestone ? h($milestone->linked_program_milestone->stable_key) : __('None') ?></td>
                            <td class="actions">
                                <?= $this->Html->link(__('View'), ['controller' => 'Milestones', 'action' => 'view', $milestone->id]) ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section style="margin-bottom:24px;">
        <h4><?= __('Publication reports') ?></h4>
        <?php if ($projectVersion->publication_reports === []): ?>
            <p><?= __('No publication report for this version.') ?></p>
        <?php else: ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th><?= __('Title') ?></th>
                            <th><?= __('Created') ?></th>
                            <th><?= __('Items') ?></th>
                            <th class="actions"><?= __('Actions') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($projectVersion->publication_reports as $publicationReport): ?>
                        <tr>
                            <td><?= h($publicationReport->title) ?></td>
                            <td><?= h($publicationReport->created_at->format('d/m/Y H:i')) ?></td>
                            <td><?= h((string)count($publicationReport->publication_report_items ?? [])) ?></td>
                            <td class="actions">
                                <?= $this->Html->link(__('View'), ['controller' => 'PublicationReports', 'action' => 'view', $publicationReport->id]) ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
