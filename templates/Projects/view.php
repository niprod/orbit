<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Project $project
 * @var \App\Model\Entity\ProjectVersion|null $publishedVersion
 * @var array<int, \App\Model\Entity\ProjectVersion> $draftVersions
 * @var array<int, \App\Model\Entity\ProjectVersion> $archivedVersions
 * @var \Cake\Collection\CollectionInterface $projectVersions
 * @var bool $canManageProject
 * @var array<int, array<string, int>> $versionMetrics
 */
$versionStatusLabels = [
    'draft' => __('Travail'),
    'published' => __('Publiée'),
    'archived' => __('Archivée'),
];
$versionStatusHints = [
    'draft' => __('Version de travail modifiable : activités, jalons et charges peuvent être préparés avant publication.'),
    'published' => __('Version publiée en lecture seule : elle sert de planning public pour le projet.'),
    'archived' => __('Version archivée en lecture seule : conservée pour historique.'),
];
$projectStatusLabels = [
    'active' => __('Actif'),
    'archived' => __('Archivé'),
    'cancelled' => __('Annulé'),
];
?>
<div class="projects view content">
    <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:16px; margin-bottom:18px;">
        <div>
            <h3 style="margin-bottom:4px;"><?= h($project->name) ?></h3>
            <p style="margin:0; color:#667085;">
                <?= h($project->code) ?> · <?= h($project->organization_level) ?> · <?= h($projectStatusLabels[$project->status] ?? $project->status) ?>
            </p>
        </div>
        <?php if ($canManageProject): ?>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <?= $this->Html->link(__('Edit'), ['action' => 'edit', $project->id], ['class' => 'button']) ?>
            <?= $this->Form->postLink(
                __('Archive'),
                ['action' => 'archive', $project->id],
                ['class' => 'button', 'confirm' => __('Archiver le projet racine et tous ses projets enfants ? Les versions seront conservées en lecture seule.', $project->code)]
            ) ?>
            <?= $this->Form->postLink(__('Annuler'), ['action' => 'cancel', $project->id], ['class' => 'button', 'confirm' => __('Annuler le projet racine et tous ses projets enfants ? Les charges ne seront plus comptées.', $project->code)]) ?>
            <?= $this->Form->postLink(
                __('Delete'),
                ['action' => 'delete', $project->id],
                ['class' => 'button', 'confirm' => __('Delete project {0}?', $project->code)]
            ) ?>
        </div>
        <?php endif; ?>
    </div>

    <div style="display:grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap:12px; margin-bottom:20px;">
        <div class="card"><strong><?= h($projectStatusLabels[$project->status] ?? $project->status) ?></strong><div><?= __('Project status') ?></div></div>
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
        <div class="orbit-section-heading">
            <div>
                <h4><?= __('Planning cockpit') ?></h4>
                <p><?= __('Ouvrez une version pour travailler dans le même espace sur les activités, jalons et charges mensuelles.') ?></p>
            </div>
            <span class="orbit-pill"><?= __('Archived versions visible') ?></span>
        </div>
        <?php if (($project->project_versions ?? []) === []): ?>
            <p><?= __('No planning version yet.') ?></p>
        <?php else: ?>
            <div class="orbit-version-cockpit">
                <?php foreach ($project->project_versions ?? [] as $version): ?>
                    <?php
                    $metrics = $versionMetrics[(int)$version->id] ?? [
                        'activities' => 0,
                        'leaf_activities' => 0,
                        'milestones' => 0,
                        'loads' => 0,
                        'reports' => 0,
                    ];
                    $status = (string)$version->status;
                    $isDraft = $status === 'draft';
                    $isPublished = $status === 'published';
                    $isArchived = $status === 'archived';
                    $cardClasses = ['orbit-version-card', 'orbit-version-card-' . $status];
                    if (!$isDraft) {
                        $cardClasses[] = 'is-readonly';
                    }
                    ?>
                    <article class="<?= h(implode(' ', $cardClasses)) ?>">
                        <div class="orbit-version-card-main">
                            <div class="orbit-version-card-title">
                                <h5><?= h($version->name) ?></h5>
                                <span class="orbit-pill orbit-version-status orbit-version-status-<?= h($status) ?>">
                                    <?= h($versionStatusLabels[$status] ?? $status) ?>
                                </span>
                            </div>
                            <p><?= h($versionStatusHints[$status] ?? '') ?></p>
                            <dl class="orbit-version-metrics">
                                <div>
                                    <dt><?= __('Activities') ?></dt>
                                    <dd><?= h((string)$metrics['activities']) ?></dd>
                                </div>
                                <div>
                                    <dt><?= __('Leaf activities') ?></dt>
                                    <dd><?= h((string)$metrics['leaf_activities']) ?></dd>
                                </div>
                                <div>
                                    <dt><?= __('Milestones') ?></dt>
                                    <dd><?= h((string)$metrics['milestones']) ?></dd>
                                </div>
                                <div>
                                    <dt><?= __('Loads') ?></dt>
                                    <dd><?= h((string)$metrics['loads']) ?></dd>
                                </div>
                            </dl>
                            <div class="orbit-version-meta">
                                <?php if ($version->published_at): ?>
                                    <span><?= __('Published at') ?> <?= h($version->published_at->format('d/m/Y H:i')) ?></span>
                                <?php endif; ?>
                                <?php if ($metrics['reports'] > 0): ?>
                                    <span><?= __('Reports') ?>: <?= h((string)$metrics['reports']) ?></span>
                                <?php endif; ?>
                                <?php if ($isPublished || $isArchived): ?>
                                    <span class="orbit-readonly-label"><?= __('Read-only planning') ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="orbit-version-card-actions">
                            <?= $this->Html->link(
                                __('Ouvrir planning activités, jalons et charges'),
                                ['controller' => 'ProjectVersions', 'action' => 'view', $version->id],
                                ['class' => 'button']
                            ) ?>
                            <?php if ($canManageProject && $isDraft): ?>
                                <?= $this->Form->create(null, [
                                    'url' => ['action' => 'publishVersion', $project->id, $version->id],
                                    'class' => 'orbit-version-publish-form',
                                    'onsubmit' => 'return confirm(' . json_encode(__('Publish version {0}? The current published version will be archived.', $version->name)) . ')',
                                ]) ?>
                                <?= $this->Form->control('comment', [
                                    'label' => __('Publication comment'),
                                    'type' => 'textarea',
                                    'rows' => 2,
                                    'required' => false,
                                    'placeholder' => __('Optional comment stored in the publication report'),
                                ]) ?>
                                <?= $this->Form->button(__('Publish with report')) ?>
                                <?= $this->Form->end() ?>
                                <?= $this->Form->postLink(
                                    __('Delete draft'),
                                    ['action' => 'deleteDraftVersion', $project->id, $version->id],
                                    [
                                        'class' => 'button button-outline orbit-danger-action',
                                        'confirm' => __('Delete draft version {0} and all its activities, milestones and loads?', $version->name),
                                    ]
                                ) ?>
                            <?php elseif ($isPublished || $isArchived): ?>
                                <span class="orbit-readonly-label"><?= __('Publication and deletion disabled') ?></span>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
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
