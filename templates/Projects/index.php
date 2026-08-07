<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\Project> $projects
 * @var array<string, int> $stats
 * @var bool $isSocietyScope
 * @var array<int, bool> $manageableProjectIds
 */
$pageTitle = $isSocietyScope ? __('Société') : __('Projects');
$pageDescription = $isSocietyScope
    ? __('Programmes et projets transverses au niveau société.')
    : __('Project, version and publication workspace.');
?>
<div class="projects index content">
    <div style="display:flex; align-items:center; justify-content:space-between; gap:16px; margin-bottom:16px;">
        <div>
            <h3 style="margin-bottom:4px;"><?= h($pageTitle) ?></h3>
            <p style="margin:0; color:#667085;"><?= h($pageDescription) ?></p>
        </div>
    </div>

    <div style="display:grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap:12px; margin-bottom:20px;">
        <div class="card"><strong><?= h((string)($stats['projects'] ?? 0)) ?></strong><div><?= $isSocietyScope ? __('Global projects') : __('Projects') ?></div></div>
        <?php if ($isSocietyScope) : ?>
        <div class="card"><strong><?= h((string)($stats['programs'] ?? 0)) ?></strong><div><?= __('Programs') ?></div></div>
        <?php else : ?>
        <div class="card"><strong><?= h((string)($stats['draft'] ?? 0)) ?></strong><div><?= __('Draft') ?></div></div>
        <?php endif; ?>
        <div class="card"><strong><?= h((string)($stats['active'] ?? 0)) ?></strong><div><?= __('Active') ?></div></div>
        <div class="card"><strong><?= h((string)($stats['archived'] ?? 0)) ?></strong><div><?= __('Archived') ?></div></div>
    </div>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th><?= $this->Paginator->sort('code') ?></th>
                    <th><?= $this->Paginator->sort('name') ?></th>
                    <th><?= $isSocietyScope ? __('Type') : $this->Paginator->sort('organization_level') ?></th>
                    <th><?= $this->Paginator->sort('status') ?></th>
                    <th><?= __('Latest version') ?></th>
                    <th><?= $isSocietyScope ? __('Program link') : __('Scope') ?></th>
                    <th class="actions"><?= __('Actions') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($projects as $project) : ?>
                    <?php $latestVersion = $project->project_versions[0] ?? null; ?>
                <tr>
                    <td><?= h($project->code) ?></td>
                    <td>
                        <?= $this->Html->link(
                            $project->name,
                            ['action' => 'view', $project->id],
                        ) ?>
                    </td>
                    <td><?= $isSocietyScope && $project->is_program ? __('Program') : h($project->organization_level) ?></td>
                    <td><?= h($project->status) ?></td>
                    <td><?= $latestVersion ? h($latestVersion->status . ' / ' . $latestVersion->name) : __('None') ?></td>
                    <td>
                        <?php
                        $scope = [];
                        if ($project->department !== null) {
                            $scope[] = $project->department->name;
                        }
                        if ($project->service !== null) {
                            $scope[] = $project->service->name;
                        }
                        if ($project->team !== null) {
                            $scope[] = $project->team->name;
                        }
                        if ($isSocietyScope && $project->parent_project !== null) {
                            echo h($project->parent_project->name);
                        } else {
                            echo $scope !== [] ? h(implode(' / ', $scope)) : __('Global');
                        }
                        ?>
                    </td>
                    <td class="actions">
                        <?= $this->Html->link(__('Ouvrir'), ['action' => 'view', $project->id]) ?>
                        <?php if (!empty($manageableProjectIds[(int)$project->id])) : ?>
                            <?= $this->Html->link(__('Modifier'), ['action' => 'edit', $project->id]) ?>
                            <?= $this->Form->postLink(
                                __('Supprimer'),
                                ['action' => 'delete', $project->id],
                                ['confirm' => __('Supprimer le projet {0} et son planning ?', $project->name)],
                            ) ?>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="paginator">
        <ul class="pagination">
            <?= $this->Paginator->first('<< ' . __('first')) ?>
            <?= $this->Paginator->prev('< ' . __('previous')) ?>
            <?= $this->Paginator->numbers() ?>
            <?= $this->Paginator->next(__('next') . ' >') ?>
            <?= $this->Paginator->last(__('last') . ' >>') ?>
        </ul>
        <p><?= $this->Paginator->counter(__('Page {{page}} of {{pages}}, showing {{current}} record(s) out of {{count}} total')) ?></p>
    </div>
</div>
