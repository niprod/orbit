<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Project $project
 * @var \App\Model\Entity\ProjectVersion|null $publishedVersion
 * @var array<int, \App\Model\Entity\ProjectVersion> $draftVersions
 * @var array<int, \App\Model\Entity\ProjectVersion> $archivedVersions
 * @var \Cake\Collection\CollectionInterface $projectVersions
 * @var bool $canManageProject
 */
?>
<div class="projects view content">
    <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:16px; margin-bottom:18px;">
        <div>
            <h3 style="margin-bottom:4px;"><?= h($project->name) ?></h3>
            <p style="margin:0; color:#667085;">
                <?= h($project->code) ?> · <?= h($project->organization_level) ?> · <?= h($project->status) ?>
            </p>
        </div>
        <?php if ($canManageProject): ?>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <?= $this->Html->link(__('Edit'), ['action' => 'edit', $project->id], ['class' => 'button']) ?>
            <?= $this->Form->postLink(
                __('Archive'),
                ['action' => 'archive', $project->id],
                ['class' => 'button', 'confirm' => __('Archive project {0}? Draft and archived versions will be removed.', $project->code)]
            ) ?>
            <?= $this->Form->postLink(
                __('Delete'),
                ['action' => 'delete', $project->id],
                ['class' => 'button', 'confirm' => __('Delete project {0}?', $project->code)]
            ) ?>
        </div>
        <?php endif; ?>
    </div>

    <div style="display:grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap:12px; margin-bottom:20px;">
        <div class="card"><strong><?= h($project->status) ?></strong><div><?= __('Project status') ?></div></div>
        <div class="card"><strong><?= $publishedVersion ? h($publishedVersion->name) : __('None') ?></strong><div><?= __('Published version') ?></div></div>
        <div class="card"><strong><?= count($draftVersions) ?></strong><div><?= __('Draft versions') ?></div></div>
        <div class="card"><strong><?= count($archivedVersions) ?></strong><div><?= __('Archived versions') ?></div></div>
    </div>

    <section style="margin-bottom:24px;">
        <h4><?= __('Project scope') ?></h4>
        <ul>
            <li><?= __('Department') ?>: <?= $project->department ? h($project->department->name) : __('None') ?></li>
            <li><?= __('Service') ?>: <?= $project->service ? h($project->service->name) : __('None') ?></li>
            <li><?= __('Team') ?>: <?= $project->team ? h($project->team->name) : __('None') ?></li>
            <li><?= __('Parent project') ?>: <?= $project->parent_project ? $this->Html->link($project->parent_project->name, ['action' => 'view', $project->parent_project->id]) : __('None') ?></li>
        </ul>
        <?php if (!empty($project->description)): ?>
            <p><?= nl2br(h($project->description)) ?></p>
        <?php endif; ?>
    </section>

    <section style="margin-bottom:24px;">
        <h4><?= __('Create a draft version') ?></h4>
        <?php if ($canManageProject): ?>
            <?= $this->Form->create(null, ['url' => ['action' => 'createVersion', $project->id]]) ?>
            <div style="display:grid; grid-template-columns: 2fr 2fr auto; gap:12px; align-items:end;">
                <?= $this->Form->control('name', ['label' => __('Version name'), 'required' => false]) ?>
                <?= $this->Form->control('source_version_id', [
                    'label' => __('Copy from'),
                    'options' => $projectVersions,
                    'empty' => __('Start from scratch'),
                    'required' => false,
                ]) ?>
                <?= $this->Form->button(__('Create draft')) ?>
            </div>
            <?= $this->Form->end() ?>
        <?php else: ?>
            <p><?= __('You can view this project, but you cannot create or publish versions.') ?></p>
        <?php endif; ?>
    </section>

    <section style="margin-bottom:24px;">
        <h4><?= __('Versions') ?></h4>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th><?= __('Name') ?></th>
                        <th><?= __('Status') ?></th>
                        <th><?= __('Published at') ?></th>
                        <th><?= __('Activities') ?></th>
                        <th><?= __('Milestones') ?></th>
                        <th class="actions"><?= __('Actions') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($project->project_versions ?? [] as $version): ?>
                    <tr>
                        <td><?= h($version->name) ?></td>
                        <td><?= h($version->status) ?></td>
                        <td><?= $version->published_at ? h($version->published_at->format('d/m/Y H:i')) : __('-') ?></td>
                        <td><?= h((string)count($version->activities ?? [])) ?></td>
                        <td><?= h((string)count($version->milestones ?? [])) ?></td>
                        <td class="actions">
                            <?= $this->Html->link(__('View'), ['controller' => 'ProjectVersions', 'action' => 'view', $version->id]) ?>
                            <?php if ($canManageProject && $version->status === 'draft'): ?>
                                <?= $this->Form->postLink(
                                    __('Publish'),
                                    ['action' => 'publishVersion', $project->id, $version->id],
                                    ['confirm' => __('Publish version {0}?', $version->name)]
                                ) ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section style="margin-bottom:24px;">
        <h4><?= __('Publication reports') ?></h4>
        <?php if ($project->publication_reports === []): ?>
            <p><?= __('No publication report yet.') ?></p>
        <?php else: ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th><?= __('Title') ?></th>
                            <th><?= __('Version') ?></th>
                            <th><?= __('Created') ?></th>
                            <th class="actions"><?= __('Actions') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($project->publication_reports as $report): ?>
                        <tr>
                            <td><?= h($report->title) ?></td>
                            <td><?= $report->project_version ? h($report->project_version->name) : __('-') ?></td>
                            <td><?= h($report->created_at->format('d/m/Y H:i')) ?></td>
                            <td class="actions">
                                <?= $this->Html->link(__('View'), ['controller' => 'PublicationReports', 'action' => 'view', $report->id]) ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
