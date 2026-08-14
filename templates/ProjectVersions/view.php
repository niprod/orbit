<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\ProjectVersion $projectVersion
 * @var array<int, string> $activityOptions
 * @var array<int, string> $milestoneOptions
 * @var bool $canManageProject
 * @var array<int, array{key:string,label:string,shortLabel:string,year:string}> $months
 * @var array<string, array{months:array<int, array{key:string,label:string,shortLabel:string,year:string}>}> $monthGroups
 * @var string $currentMonthKey
 * @var int $gridYearsBefore
 * @var int $gridYearsAfter
 * @var array<int, string> $roleOptions
 * @var array<int, \App\Model\Entity\ProjectVersion> $projectRibbonVersions
 * @var array<int, string> $projectVersionSourceOptions
 * @var \Cake\Collection\CollectionInterface|string[] $parentProjects
 * @var \Cake\Collection\CollectionInterface|string[] $departments
 * @var \Cake\Collection\CollectionInterface|string[] $services
 * @var \Cake\Collection\CollectionInterface|string[] $teams
 * @var array<int, array<string, \App\Model\Entity\ActivityRoleLoad>> $loadsByCell
 * @var array<int, array<string, mixed>> $activityRows
 * @var array<string, float> $totalLoadByMonth
 * @var array<string, float> $possibleByMonth
 * @var array<string, float> $remainingByMonth
 * @var \App\Model\Entity\Activity $activity
 * @var \App\Model\Entity\Milestone $milestone
 * @var array<int, \App\Model\Entity\ActivityRoleLoad> $outOfPeriodLoads
 */
$project = $projectVersion->project;
$canEditPlanning = in_array($projectVersion->status, ['draft', 'published'], true) && $canManageProject;
$loadUpdateUrl = $this->Url->build(['controller' => 'ActivityRoleLoads', 'action' => 'autosave']);
$deleteActivityUrlTemplate = $this->Url->build(['controller' => 'Activities', 'action' => 'delete', '__ID__']);
$gridShellBeforeUrl = $this->Url->build([
    'controller' => 'ProjectVersions',
    'action' => 'view',
    $projectVersion->id,
    '?' => [
        'grid_years_before' => $gridYearsBefore + 1,
        'grid_years_after' => $gridYearsAfter,
    ],
]);
$gridShellAfterUrl = $this->Url->build([
    'controller' => 'ProjectVersions',
    'action' => 'view',
    $projectVersion->id,
    '?' => [
        'grid_years_before' => $gridYearsBefore,
        'grid_years_after' => $gridYearsAfter + 1,
    ],
]);
$exportUrl = $this->Url->build([
    'controller' => 'ProjectVersions',
    'action' => 'export',
    $projectVersion->id,
    '?' => [
        'grid_years_before' => $gridYearsBefore,
        'grid_years_after' => $gridYearsAfter,
    ],
]);

$formatNumber = static function ($value): string {
    $number = (float)$value;
    if (abs($number) < 0.005) {
        return '';
    }

    return rtrim(rtrim(number_format($number, 2, ',', ' '), '0'), ',');
};

$formatDate = static function ($date): string {
    return $date ? $date->format('d/m/Y') : '';
};

$projectLabel = $project ? trim((string)$project->code . ' - ' . (string)$project->name) : __('Projet');
$projectLevelOptions = [
    'team' => __('Équipe'),
    'service' => __('Service'),
    'department' => __('Département'),
    'society' => __('Société / programme'),
];
$projectStatusOptions = [
    'draft' => __('Brouillon'),
    'active' => __('Actif'),
    'archived' => __('Archivé'),
];
?>

<div class="orbit-page-header orbit-project-planning-header">
    <div class="orbit-page-title">
        <h1><?= h($projectLabel) ?></h1>
        <p>
            <?= h($projectVersion->name) ?>
            · <?= h($projectVersion->status) ?>
            · <?= h(__('Planning mensuel par activité mono-rôle')) ?>
        </p>
    </div>
    <div class="orbit-status-row">
        <?= $this->Html->link(__('Exporter Excel'), $exportUrl, ['class' => 'button button-outline']) ?>
        <span class="orbit-pill"><?= h(__('Version {0}', $projectVersion->status)) ?></span>
        <span class="orbit-pill"><?= h(__('{0} activité(s)', count($activityRows))) ?></span>
        <?php if ($outOfPeriodLoads !== []): ?>
            <span class="orbit-pill orbit-pill-danger"><?= h(__('{0} charge(s) hors période', count($outOfPeriodLoads))) ?></span>
        <?php endif; ?>
    </div>
</div>

<?php if ($canManageProject && $project !== null): ?>
<div id="orbit-project-edit-modal" class="orbit-modal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="orbit-project-edit-modal-title">
    <button class="orbit-modal-backdrop" type="button" data-modal-close aria-label="<?= h(__('Fermer')) ?>"></button>
    <div class="orbit-modal-dialog orbit-modal-dialog-wide">
        <div class="orbit-modal-header">
            <h2 id="orbit-project-edit-modal-title"><?= h(__('Modifier le projet')) ?></h2>
            <button class="orbit-modal-close" type="button" data-modal-close aria-label="<?= h(__('Fermer')) ?>">x</button>
        </div>
        <?= $this->Form->create($project, ['url' => ['controller' => 'Projects', 'action' => 'edit', $project->id], 'class' => 'orbit-modal-form']) ?>
        <?= $this->Form->hidden('return_version_id', ['value' => $projectVersion->id]) ?>
        <?= $this->Form->hidden('organization_level', ['value' => $project->organization_level]) ?>
        <div class="orbit-modal-body">
            <?= $this->Form->control('name', ['label' => __('Nom du projet')]) ?>
            <?= $this->Form->control('code', ['label' => __('Code projet')]) ?>
            <?= $this->Form->control('description', ['label' => __('Description'), 'type' => 'textarea', 'class' => 'orbit-form-wide']) ?>
            <?= $this->Form->control('department_id', [
                'label' => __('Département'),
                'options' => $departments,
                'empty' => __('Aucun département'),
                'required' => false,
            ]) ?>
            <?= $this->Form->control('service_id', [
                'label' => __('Service'),
                'options' => $services,
                'empty' => __('Aucun service'),
                'required' => false,
            ]) ?>
            <?= $this->Form->control('team_id', [
                'label' => __('Équipe'),
                'options' => $teams,
                'empty' => __('Aucune équipe'),
                'required' => false,
            ]) ?>
            <?= $this->Form->control('parent_project_id', [
                'label' => __('Projet parent'),
                'options' => $parentProjects,
                'empty' => __('Aucun parent'),
                'required' => false,
            ]) ?>
            <?= $this->Form->control('status', [
                'label' => __('Statut'),
                'options' => $projectStatusOptions,
                'required' => true,
            ]) ?>
            <?= $this->Form->control('has_level_skip', [
                'type' => 'checkbox',
                'label' => __('Rattachement avec saut de niveau volontaire'),
            ]) ?>
            <div class="orbit-form-context">
                <?= h(__('Niveau fixe : {0}', $projectLevelOptions[$project->organization_level] ?? $project->organization_level)) ?>
            </div>
        </div>
        <div class="orbit-modal-footer">
            <button class="button button-outline" type="button" data-modal-close><?= h(__('Annuler')) ?></button>
            <?= $this->Form->button(__('Enregistrer'), ['class' => 'orbit-command orbit-command-primary']) ?>
        </div>
        <?= $this->Form->end() ?>
    </div>
</div>

<div id="orbit-project-version-modal" class="orbit-modal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="orbit-project-version-modal-title">
    <button class="orbit-modal-backdrop" type="button" data-modal-close aria-label="<?= h(__('Fermer')) ?>"></button>
    <div class="orbit-modal-dialog">
        <div class="orbit-modal-header">
            <h2 id="orbit-project-version-modal-title"><?= h(__('Créer une version de travail')) ?></h2>
            <button class="orbit-modal-close" type="button" data-modal-close aria-label="<?= h(__('Fermer')) ?>">x</button>
        </div>
        <?= $this->Form->create(null, ['url' => ['controller' => 'Projects', 'action' => 'createVersion', $project->id], 'class' => 'orbit-modal-form']) ?>
        <div class="orbit-modal-body orbit-modal-body-single">
            <?= $this->Form->control('name', [
                'label' => __('Nom de version'),
                'required' => false,
                'placeholder' => __('Draft AAAA-MM si vide'),
            ]) ?>
            <?= $this->Form->control('source_version_id', [
                'label' => __('Copier depuis'),
                'options' => $projectVersionSourceOptions,
                'empty' => __('Démarrer vide'),
                'required' => false,
            ]) ?>
        </div>
        <div class="orbit-modal-footer">
            <button class="button button-outline" type="button" data-modal-close><?= h(__('Annuler')) ?></button>
            <?= $this->Form->button(__('Créer la version'), ['class' => 'orbit-command orbit-command-primary']) ?>
        </div>
        <?= $this->Form->end() ?>
    </div>
</div>

<?php if ($projectVersion->status === 'draft'): ?>
<div id="orbit-project-publish-modal" class="orbit-modal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="orbit-project-publish-modal-title">
    <button class="orbit-modal-backdrop" type="button" data-modal-close aria-label="<?= h(__('Fermer')) ?>"></button>
    <div class="orbit-modal-dialog">
        <div class="orbit-modal-header">
            <h2 id="orbit-project-publish-modal-title"><?= h(__('Publier la version')) ?></h2>
            <button class="orbit-modal-close" type="button" data-modal-close aria-label="<?= h(__('Fermer')) ?>">x</button>
        </div>
        <?= $this->Form->create(null, [
            'url' => ['controller' => 'Projects', 'action' => 'publishVersion', $project->id, $projectVersion->id],
            'class' => 'orbit-modal-form',
        ]) ?>
        <div class="orbit-modal-body orbit-modal-body-single">
            <div class="orbit-form-context">
                <?= h(__('La version publiée actuelle sera archivée. Un brouillon sera créé automatiquement lorsque vous commencerez à modifier le planning.')) ?>
            </div>
            <?= $this->Form->control('comment', [
                'label' => __('Commentaire de publication'),
                'type' => 'textarea',
                'rows' => 4,
                'required' => false,
            ]) ?>
        </div>
        <div class="orbit-modal-footer">
            <button class="button button-outline" type="button" data-modal-close><?= h(__('Annuler')) ?></button>
            <?= $this->Form->button(__('Publier'), ['class' => 'orbit-command orbit-command-primary']) ?>
        </div>
        <?= $this->Form->end() ?>
    </div>
</div>
<?php endif; ?>

<?= $this->Form->create(null, [
    'url' => ['controller' => 'Projects', 'action' => 'archive', $project->id],
    'id' => 'orbit-project-archive-form',
    'class' => 'orbit-hidden-form',
]) ?>
<?= $this->Form->end() ?>

<?= $this->Form->create(null, [
    'url' => ['controller' => 'Projects', 'action' => 'delete', $project->id],
    'id' => 'orbit-project-delete-form',
    'class' => 'orbit-hidden-form',
]) ?>
<?= $this->Form->end() ?>

<?php if ($projectVersion->status === 'draft'): ?>
<?= $this->Form->create(null, [
    'url' => ['controller' => 'Projects', 'action' => 'deleteDraftVersion', $project->id, $projectVersion->id],
    'id' => 'orbit-project-version-delete-form',
    'class' => 'orbit-hidden-form',
]) ?>
<?= $this->Form->end() ?>
<?php endif; ?>

<?php if ($projectVersion->status === 'published'): ?>
<?= $this->Form->create(null, [
    'url' => ['controller' => 'Projects', 'action' => 'startDraft', $project->id, $projectVersion->id],
    'id' => 'orbit-project-start-draft-form',
    'class' => 'orbit-hidden-form',
]) ?>
<?= $this->Form->end() ?>
<?php endif; ?>
<?php endif; ?>

<?php if ($canEditPlanning): ?>
<div id="orbit-project-activity-modal" class="orbit-modal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="orbit-project-activity-modal-title">
    <button class="orbit-modal-backdrop" type="button" data-modal-close aria-label="<?= h(__('Fermer')) ?>"></button>
    <div class="orbit-modal-dialog">
        <div class="orbit-modal-header">
            <h2 id="orbit-project-activity-modal-title" data-project-activity-modal-title><?= h(__('Créer une activité')) ?></h2>
            <button class="orbit-modal-close" type="button" data-modal-close aria-label="<?= h(__('Fermer')) ?>">x</button>
        </div>
        <?= $this->Form->create($activity, ['url' => ['controller' => 'Activities', 'action' => 'add'], 'class' => 'orbit-modal-form']) ?>
        <?= $this->Form->hidden('project_version_id', ['value' => $projectVersion->id]) ?>
        <?= $this->Form->hidden('project_id', ['value' => $projectVersion->project_id]) ?>
        <?= $this->Form->hidden('parent_activity_id', ['value' => '', 'data-project-activity-parent' => true]) ?>
        <div class="orbit-modal-body">
            <div class="orbit-form-context" data-project-activity-context><?= h(__('Racine du projet')) ?></div>
            <?= $this->Form->control('name', ['label' => __('Nom de l’activité')]) ?>
            <?= $this->Form->control('role_id', [
                'label' => __('Rôle unique'),
                'options' => $roleOptions,
                'empty' => __('Aucun rôle - ligne de synthèse'),
            ]) ?>
            <?= $this->Form->control('start_date', ['label' => __('Début'), 'empty' => true]) ?>
            <?= $this->Form->control('end_date', ['label' => __('Fin'), 'empty' => true]) ?>
            <?= $this->Form->control('sort_order', ['label' => __('Ordre'), 'value' => 0]) ?>
        </div>
        <div class="orbit-modal-footer">
            <button class="button button-outline" type="button" data-modal-close><?= h(__('Annuler')) ?></button>
            <?= $this->Form->button(__('Créer l’activité'), ['class' => 'orbit-command orbit-command-primary']) ?>
        </div>
        <?= $this->Form->end() ?>
    </div>
</div>

<div id="orbit-project-milestone-modal" class="orbit-modal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="orbit-project-milestone-modal-title">
    <button class="orbit-modal-backdrop" type="button" data-modal-close aria-label="<?= h(__('Fermer')) ?>"></button>
    <div class="orbit-modal-dialog">
        <div class="orbit-modal-header">
            <h2 id="orbit-project-milestone-modal-title"><?= h(__('Créer un jalon')) ?></h2>
            <button class="orbit-modal-close" type="button" data-modal-close aria-label="<?= h(__('Fermer')) ?>">x</button>
        </div>
        <?= $this->Form->create($milestone, ['url' => ['controller' => 'Milestones', 'action' => 'add'], 'class' => 'orbit-modal-form']) ?>
        <?= $this->Form->hidden('project_version_id', ['value' => $projectVersion->id]) ?>
        <?= $this->Form->hidden('project_id', ['value' => $projectVersion->project_id]) ?>
        <div class="orbit-modal-body">
            <?= $this->Form->control('stable_key', ['label' => __('Clé stable')]) ?>
            <?= $this->Form->control('name', ['label' => __('Nom')]) ?>
            <?= $this->Form->control('type', ['label' => __('Type'), 'options' => ['fixed_date' => __('Date fixe'), 'activity_end' => __('Fin d’activité')]]) ?>
            <?= $this->Form->control('visibility', ['label' => __('Visibilité'), 'options' => ['private' => __('Privé'), 'public' => __('Public')]]) ?>
            <?= $this->Form->control('fixed_date', ['label' => __('Date fixe'), 'empty' => true]) ?>
            <?= $this->Form->control('activity_id', ['label' => __('Activité'), 'options' => $activityOptions, 'empty' => __('Aucune')]) ?>
            <?= $this->Form->control('linked_program_milestone_id', ['label' => __('Jalon programme'), 'options' => $milestoneOptions, 'empty' => __('Aucun')]) ?>
        </div>
        <div class="orbit-modal-footer">
            <button class="button button-outline" type="button" data-modal-close><?= h(__('Annuler')) ?></button>
            <?= $this->Form->button(__('Créer le jalon'), ['class' => 'orbit-command orbit-command-primary']) ?>
        </div>
        <?= $this->Form->end() ?>
    </div>
</div>

<?= $this->Form->create(null, [
    'url' => ['controller' => 'Activities', 'action' => 'delete', 0],
    'id' => 'orbit-project-activity-delete-form',
    'class' => 'orbit-hidden-form',
]) ?>
<?= $this->Form->hidden('project_version_id', ['value' => $projectVersion->id]) ?>
<?= $this->Form->end() ?>
<?php endif; ?>

<div class="orbit-project-meta-strip">
    <div>
        <strong><?= h(__('Périmètre')) ?></strong>
        <span>
            <?= $project?->department ? h($project->department->name) : h(__('Société')) ?>
            <?= $project?->service ? ' / ' . h($project->service->name) : '' ?>
            <?= $project?->team ? ' / ' . h($project->team->name) : '' ?>
        </span>
    </div>
    <div>
        <strong><?= h(__('Règle')) ?></strong>
        <span><?= h(__('Les lignes parentes sont des synthèses calculées, sans charge directe.')) ?></span>
    </div>
</div>

<div class="orbit-grid-shell orbit-project-grid-shell"
    data-project-grid-shell
    data-grid-current-month="<?= h($currentMonthKey) ?>"
    data-grid-prev-url="<?= h(htmlspecialchars_decode($gridShellBeforeUrl, ENT_QUOTES)) ?>"
    data-grid-next-url="<?= h(htmlspecialchars_decode($gridShellAfterUrl, ENT_QUOTES)) ?>">
    <table class="orbit-grid orbit-project-grid" data-project-planning-grid data-update-url="<?= h($loadUpdateUrl) ?>">
        <thead>
            <tr>
                <th class="orbit-sticky-col orbit-project-task-col orbit-year-sticky-spacer"></th>
                <th class="orbit-sticky-col-2 orbit-project-role-col orbit-year-sticky-spacer"></th>
                <th class="orbit-sticky-col-3 orbit-project-start-col orbit-year-sticky-spacer"></th>
                <th class="orbit-project-end-col orbit-project-sticky-4 orbit-year-sticky-spacer"></th>
                <th class="orbit-project-total-col orbit-project-sticky-5 orbit-year-sticky-spacer"></th>
                <?php foreach ($monthGroups as $year => $yearGroup): ?>
                    <th class="orbit-year-col" colspan="<?= h((string)count($yearGroup['months'])) ?>"><?= h($year) ?></th>
                <?php endforeach; ?>
            </tr>
            <tr>
                <th class="orbit-sticky-col orbit-project-task-col"><?= h(__('Workpackage / Task')) ?></th>
                <th class="orbit-sticky-col-2 orbit-project-role-col"><?= h(__('Rôle')) ?></th>
                <th class="orbit-sticky-col-3 orbit-project-start-col"><?= h(__('Début')) ?></th>
                <th class="orbit-project-end-col orbit-project-sticky-4"><?= h(__('Fin')) ?></th>
                <th class="orbit-project-total-col orbit-project-sticky-5"><?= h(__('CHA.')) ?></th>
                <?php foreach ($months as $month): ?>
                    <th class="orbit-month-col orbit-month-header-cell" data-month-column="<?= h($month['key']) ?>"><?= h($month['shortLabel']) ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <tr class="orbit-project-summary-row orbit-project-summary-total" data-project-summary-row="total">
                <td class="orbit-sticky-col orbit-project-task-col"><?= h(__('Charge total')) ?></td>
                <td class="orbit-sticky-col-2 orbit-project-role-col"></td>
                <td class="orbit-sticky-col-3 orbit-project-start-col"></td>
                <td class="orbit-project-end-col orbit-project-sticky-4"></td>
                <td class="orbit-project-total-col orbit-project-sticky-5"></td>
                <?php foreach ($months as $month): ?>
                    <td class="orbit-month-col" data-project-summary-month="<?= h($month['key']) ?>"><?= h($formatNumber($totalLoadByMonth[$month['key']] ?? 0)) ?></td>
                <?php endforeach; ?>
            </tr>
            <tr class="orbit-project-summary-row" data-project-summary-row="remaining">
                <td class="orbit-sticky-col orbit-project-task-col"><?= h(__('Charge restant')) ?></td>
                <td class="orbit-sticky-col-2 orbit-project-role-col"></td>
                <td class="orbit-sticky-col-3 orbit-project-start-col"></td>
                <td class="orbit-project-end-col orbit-project-sticky-4"></td>
                <td class="orbit-project-total-col orbit-project-sticky-5"></td>
                <?php foreach ($months as $month): ?>
                    <?php $remaining = (float)($remainingByMonth[$month['key']] ?? 0); ?>
                    <td class="orbit-month-col<?= $remaining < 0 ? ' orbit-cell-error' : '' ?>" data-project-summary-month="<?= h($month['key']) ?>"><?= h($formatNumber($remaining)) ?></td>
                <?php endforeach; ?>
            </tr>
            <tr class="orbit-project-summary-row orbit-project-summary-possible" data-project-summary-row="possible">
                <td class="orbit-sticky-col orbit-project-task-col"><?= h(__('Charge possible')) ?></td>
                <td class="orbit-sticky-col-2 orbit-project-role-col"></td>
                <td class="orbit-sticky-col-3 orbit-project-start-col"></td>
                <td class="orbit-project-end-col orbit-project-sticky-4"></td>
                <td class="orbit-project-total-col orbit-project-sticky-5"></td>
                <?php foreach ($months as $month): ?>
                    <td class="orbit-month-col" data-project-summary-month="<?= h($month['key']) ?>" data-project-possible-value="<?= h((string)($possibleByMonth[$month['key']] ?? 0)) ?>"><?= h($formatNumber($possibleByMonth[$month['key']] ?? 0)) ?></td>
                <?php endforeach; ?>
            </tr>
            <?php if ($activityRows === []): ?>
                <tr>
                    <td class="orbit-sticky-col orbit-project-task-col" colspan="<?= h((string)(5 + count($months))) ?>">
                        <?= h(__('Aucune activité. Utilisez le ruban pour créer la première ligne.')) ?>
                    </td>
                </tr>
            <?php endif; ?>
            <?php foreach ($activityRows as $row): ?>
                <?php
                $rowActivity = $row['activity'];
                $level = (int)$row['level'];
                $isLeaf = (bool)$row['is_leaf'];
                $roleId = $rowActivity->role_id !== null ? (int)$rowActivity->role_id : null;
                $hasDirectLoads = false;
                foreach ($rowActivity->activity_role_loads ?? [] as $existingLoad) {
                    if ((float)$existingLoad->load_value > 0) {
                        $hasDirectLoads = true;
                        break;
                    }
                }
                $hasDirectAssignments = $hasDirectLoads || $roleId !== null;
                $canReceiveChild = true;
                $rowClasses = ['orbit-project-activity-row'];
                if (!$isLeaf) {
                    $rowClasses[] = 'orbit-project-parent-row';
                }
                ?>
                <tr
                    class="<?= h(implode(' ', $rowClasses)) ?>"
                    data-project-activity-row
                    data-activity-id="<?= h((string)$rowActivity->id) ?>"
                    data-activity-name="<?= h($rowActivity->name) ?>"
                    data-activity-level="<?= h((string)$level) ?>"
                    data-activity-is-leaf="<?= $isLeaf ? '1' : '0' ?>"
                    data-can-receive-child="<?= $canReceiveChild ? '1' : '0' ?>"
                    data-has-direct-assignments="<?= $hasDirectAssignments ? '1' : '0' ?>"
                    data-can-delete="<?= $isLeaf ? '1' : '0' ?>"
                    data-delete-url="<?= h($this->Url->build(['controller' => 'Activities', 'action' => 'delete', $rowActivity->id])) ?>"
                >
                    <td class="orbit-sticky-col orbit-project-task-col orbit-project-task-cell" style="--activity-level: <?= h((string)$level) ?>">
                        <?php if (!$isLeaf): ?>
                            <button class="orbit-tree-toggle" type="button" data-tree-toggle aria-label="<?= h(__('Replier')) ?>">-</button>
                        <?php else: ?>
                            <span class="orbit-tree-spacer"></span>
                        <?php endif; ?>
                        <span class="orbit-project-task-name"><?= h($rowActivity->name) ?></span>
                    </td>
                    <td class="orbit-sticky-col-2 orbit-project-role-col"><?= $rowActivity->role ? h($rowActivity->role->name) : '' ?></td>
                    <td class="orbit-sticky-col-3 orbit-project-start-col"><?= h($formatDate($rowActivity->start_date)) ?></td>
                    <td class="orbit-project-end-col orbit-project-sticky-4"><?= h($formatDate($rowActivity->end_date)) ?></td>
                    <td class="orbit-project-total-col orbit-project-sticky-5" data-project-row-total><?= h($formatNumber($row['total'])) ?></td>
                    <?php foreach ($months as $month): ?>
                        <?php
                        $monthKey = $month['key'];
                        $load = $loadsByCell[(int)$rowActivity->id][$monthKey] ?? null;
                        $value = $isLeaf ? (float)($load?->load_value ?? 0.0) : (float)($row['month_totals'][$monthKey] ?? 0.0);
                        $hasDates = $rowActivity->start_date !== null && $rowActivity->end_date !== null;
                        $startMonth = $rowActivity->start_date?->format('Y-m');
                        $endMonth = $rowActivity->end_date?->format('Y-m');
                        $isCovered = !$hasDates || ($monthKey >= $startMonth && $monthKey <= $endMonth);
                        $isOutOfPeriodLoad = $load !== null && !$isCovered;
                        $isEditableCell = $canEditPlanning && $isLeaf && $roleId !== null && $isCovered;
                        $cellClasses = ['orbit-month-col'];
                        if (!$isCovered) {
                            $cellClasses[] = 'orbit-cell-disabled';
                        }
                        if ($isOutOfPeriodLoad) {
                            $cellClasses[] = 'orbit-cell-error';
                        }
                        ?>
                        <td class="<?= h(implode(' ', $cellClasses)) ?>" data-project-month="<?= h($monthKey) ?>">
                            <?php if ($isEditableCell): ?>
                                <input
                                    class="orbit-cell-input"
                                    type="text"
                                    inputmode="decimal"
                                    value="<?= h($formatNumber($value)) ?>"
                                    data-project-load-input
                                    data-activity-id="<?= h((string)$rowActivity->id) ?>"
                                    data-month-key="<?= h($monthKey) ?>"
                                    aria-label="<?= h($rowActivity->name . ' ' . $month['label']) ?>"
                                >
                            <?php else: ?>
                                <span class="orbit-readonly-load"><?= h($formatNumber($value)) ?></span>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="orbit-grid-status" data-project-load-status aria-live="polite"></div>

<?php if (($projectVersion->milestones ?? []) !== [] || ($projectVersion->publication_reports ?? []) !== []): ?>
<div class="orbit-project-secondary">
    <?php if (($projectVersion->milestones ?? []) !== []): ?>
        <section>
            <h2><?= h(__('Jalons')) ?></h2>
            <div class="orbit-compact-list">
                <?php foreach ($projectVersion->milestones as $projectMilestone): ?>
                    <a href="<?= h($this->Url->build(['controller' => 'Milestones', 'action' => 'view', $projectMilestone->id])) ?>">
                        <?= h($projectMilestone->name) ?>
                        <span><?= h($projectMilestone->visibility) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
    <?php if (($projectVersion->publication_reports ?? []) !== []): ?>
        <section>
            <h2><?= h(__('Rapports de publication')) ?></h2>
            <div class="orbit-compact-list">
                <?php foreach ($projectVersion->publication_reports as $publicationReport): ?>
                    <a href="<?= h($this->Url->build(['controller' => 'PublicationReports', 'action' => 'view', $publicationReport->id])) ?>">
                        <?= h($publicationReport->title) ?>
                        <span><?= h($publicationReport->created_at->format('d/m/Y H:i')) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</div>
<?php endif; ?>

<script>
(() => {
    const grid = document.querySelector('[data-project-planning-grid]');
    const gridShell = document.querySelector('[data-project-grid-shell]');
    if (!grid) {
        return;
    }

    const csrfToken = document.querySelector('meta[name="csrfToken"]')?.getAttribute('content') || '';
    const updateUrl = grid.dataset.updateUrl || '';
    const currentMonthKey = gridShell?.dataset.gridCurrentMonth || '';
    const status = document.querySelector('[data-project-load-status]');
    const rootButton = document.querySelector('[data-project-add-root-button]');
    const childButton = document.querySelector('[data-project-add-child-button]');
    const deleteButton = document.querySelector('[data-project-delete-activity-button]');
    const deleteForm = document.getElementById('orbit-project-activity-delete-form');
    const startDraftForm = document.getElementById('orbit-project-start-draft-form');
    const parentInput = document.querySelector('[data-project-activity-parent]');
    const activityContext = document.querySelector('[data-project-activity-context]');
    const activityModalTitle = document.querySelector('[data-project-activity-modal-title]');
    let selectedActivity = null;
    const startDraftIfNeeded = (intent = '') => {
        if (!startDraftForm) return false;
        if (intent) window.sessionStorage.setItem('orbit-project-pending-intent', intent);
        // This must be a normal form submission: CakePHP's request-method and
        // CSRF middleware then receive the same POST payload as every other
        // project command. In particular, do not use fetch here, as its
        // redirect handling can turn the action into an invalid request.
        startDraftForm.submit();

        return true;
    };

    document.addEventListener('click', (event) => {
        if (!startDraftForm || !event.target.closest('[data-modal-open="orbit-project-milestone-modal"]')) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        startDraftIfNeeded('milestone');
    }, true);

    document.addEventListener('submit', (event) => {
        if (!startDraftForm || !event.target.matches('#orbit-project-activity-modal form, #orbit-project-milestone-modal form')) {
            return;
        }
        event.preventDefault();
        startDraftIfNeeded(event.target.closest('#orbit-project-milestone-modal') ? 'milestone' : 'root');
    }, true);

    const parseNumber = (value) => {
        const normalized = String(value || '').trim().replace(/\s/g, '').replace(',', '.');
        if (normalized === '') {
            return 0;
        }

        const parsed = Number(normalized);
        return Number.isFinite(parsed) ? parsed : Number.NaN;
    };
    const formatNumber = (value) => {
        const numeric = Number(value);
        if (!Number.isFinite(numeric) || Math.abs(numeric) < 0.005) {
            return '';
        }

        return new Intl.NumberFormat('fr-FR', {maximumFractionDigits: 2}).format(Math.round(numeric * 100) / 100);
    };
    const setMessage = (message, isError = false) => {
        if (!status) {
            return;
        }
        status.textContent = message || '';
        status.classList.toggle('orbit-grid-status-error', isError);
    };
    const setCellState = (input, state, message) => {
        const cell = input.closest('td');
        if (!cell) {
            return;
        }
        cell.classList.remove('orbit-cell-saving', 'orbit-cell-saved', 'orbit-cell-error');
        if (state) {
            cell.classList.add(`orbit-cell-${state}`);
        }
        input.title = message || '';
        setMessage(message || '', state === 'error');
    };
    const setActivityParent = (activityId, label) => {
        if (parentInput) {
            parentInput.value = activityId || '';
        }
        if (activityContext) {
            activityContext.textContent = label || 'Racine du projet';
        }
        if (activityModalTitle) {
            activityModalTitle.textContent = activityId ? 'Créer une sous-activité' : 'Créer une activité';
        }
    };
    const openModal = (modalId) => {
        const modal = document.getElementById(modalId);
        if (!modal) {
            return;
        }
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('orbit-modal-active');
        modal.querySelector('input, select, textarea, button, a')?.focus();
    };

    rootButton?.addEventListener('click', () => {
        if (startDraftIfNeeded('root')) return;
        setActivityParent('', 'Racine du projet');
        openModal('orbit-project-activity-modal');
    });
    childButton?.addEventListener('click', () => {
        if (startDraftIfNeeded('child')) return;
        if (!selectedActivity || !selectedActivity.canReceiveChild) {
            return;
        }
        const confirmationMessage = [
            `Créer une sous-activité pour ${selectedActivity.activityName}`,
            ' supprimera son rôle et ses charges manuelles. Continuer ?',
        ].join('');
        if (selectedActivity.hasDirectAssignments && !window.confirm(confirmationMessage)) {
            return;
        }
        setActivityParent(selectedActivity.activityId, `Sous-activité de ${selectedActivity.activityName}`);
        openModal('orbit-project-activity-modal');
    });
    deleteButton?.addEventListener('click', () => {
        if (startDraftIfNeeded('delete')) return;
        if (!selectedActivity?.canDelete || !deleteForm) {
            return;
        }
        if (!window.confirm(`Supprimer l’activité ${selectedActivity.activityName} ?`)) {
            return;
        }
        deleteForm.action = selectedActivity.deleteUrl;
        deleteForm.submit();
    });

    const selectRow = (row) => {
        grid.querySelectorAll('[data-project-activity-row].is-selected').forEach((selectedRow) => {
            selectedRow.classList.remove('is-selected');
        });
        row.classList.add('is-selected');
        selectedActivity = {
            activityId: row.dataset.activityId || '',
            activityName: row.dataset.activityName || '',
            canReceiveChild: row.dataset.canReceiveChild === '1',
            hasDirectAssignments: row.dataset.hasDirectAssignments === '1',
            canDelete: row.dataset.canDelete === '1',
            deleteUrl: row.dataset.deleteUrl || '',
        };
        childButton && (childButton.disabled = !selectedActivity.canReceiveChild);
        deleteButton && (deleteButton.disabled = !selectedActivity.canDelete);
        window.dispatchEvent(new CustomEvent('orbit:project-activity-selected', {detail: selectedActivity}));
    };

    grid.querySelectorAll('[data-project-activity-row]').forEach((row) => {
        row.addEventListener('click', (event) => {
            if (event.target.closest('input, button, a')) {
                return;
            }
            selectRow(row);
        });
    });

    grid.querySelectorAll('[data-tree-toggle]').forEach((toggle) => {
        toggle.addEventListener('click', (event) => {
            event.stopPropagation();
            const row = toggle.closest('[data-project-activity-row]');
            if (!row) {
                return;
            }
            const level = Number(row.dataset.activityLevel || '0');
            const collapse = toggle.textContent !== '+';
            toggle.textContent = collapse ? '+' : '-';
            let cursor = row.nextElementSibling;
            while (cursor && cursor.matches('[data-project-activity-row]')) {
                const cursorLevel = Number(cursor.dataset.activityLevel || '0');
                if (cursorLevel <= level) {
                    break;
                }
                cursor.hidden = collapse;
                cursor = cursor.nextElementSibling;
            }
        });
    });

    const readLoadCellValue = (row, monthKey) => {
        const cell = row.querySelector(`[data-project-month="${monthKey}"]`);
        if (!cell) {
            return 0;
        }

        const input = cell.querySelector('[data-project-load-input]');
        if (input) {
            const value = parseNumber(input.value);
            return Number.isFinite(value) ? value : 0;
        }

        const value = parseNumber(cell.querySelector('.orbit-readonly-load')?.textContent || '');
        return Number.isFinite(value) ? value : 0;
    };

    const setLoadCellValue = (row, monthKey, value) => {
        const cell = row.querySelector(`[data-project-month="${monthKey}"]`);
        const output = cell?.querySelector('.orbit-readonly-load');
        if (output) {
            output.textContent = formatNumber(value);
        }
    };

    const monthKeys = Array.from(grid.querySelectorAll('thead [data-month-column]'))
        .map((header) => header.dataset.monthColumn || '')
        .filter(Boolean);

    const recalculatePlanningTotals = () => {
        const activityRows = Array.from(grid.querySelectorAll('[data-project-activity-row]'));
        const totalByMonth = new Map(monthKeys.map((monthKey) => [monthKey, 0]));

        activityRows.forEach((row) => {
            let rowTotal = 0;

            monthKeys.forEach((monthKey) => {
                let value = 0;
                if (row.dataset.activityIsLeaf === '1') {
                    value = readLoadCellValue(row, monthKey);
                    totalByMonth.set(monthKey, (totalByMonth.get(monthKey) || 0) + value);
                } else {
                    const rowLevel = Number(row.dataset.activityLevel || '0');
                    let cursor = row.nextElementSibling;
                    while (cursor?.matches('[data-project-activity-row]')) {
                        const cursorLevel = Number(cursor.dataset.activityLevel || '0');
                        if (cursorLevel <= rowLevel) {
                            break;
                        }
                        if (cursor.dataset.activityIsLeaf === '1') {
                            value += readLoadCellValue(cursor, monthKey);
                        }
                        cursor = cursor.nextElementSibling;
                    }
                    setLoadCellValue(row, monthKey, value);
                }

                rowTotal += value;
            });

            const rowTotalCell = row.querySelector('[data-project-row-total]');
            if (rowTotalCell) {
                rowTotalCell.textContent = formatNumber(rowTotal);
            }
        });

        monthKeys.forEach((monthKey) => {
            const total = totalByMonth.get(monthKey) || 0;
            const possibleCell = grid.querySelector(`[data-project-summary-row="possible"] [data-project-summary-month="${monthKey}"]`);
            const possible = parseNumber(possibleCell?.dataset.projectPossibleValue || possibleCell?.textContent || '');
            const remaining = (Number.isFinite(possible) ? possible : 0) - total;
            const totalCell = grid.querySelector(`[data-project-summary-row="total"] [data-project-summary-month="${monthKey}"]`);
            const remainingCell = grid.querySelector(`[data-project-summary-row="remaining"] [data-project-summary-month="${monthKey}"]`);

            if (totalCell) {
                totalCell.textContent = formatNumber(total);
            }
            if (remainingCell) {
                remainingCell.textContent = formatNumber(remaining);
                remainingCell.classList.toggle('orbit-cell-error', remaining < 0);
            }
        });
    };

    const saveLoad = async (input) => {
        const value = parseNumber(input.value);
        if (!Number.isFinite(value) || value < 0) {
            setCellState(input, 'error', 'Charge positive requise');
            return;
        }
        setCellState(input, 'saving', 'Enregistrement...');
        try {
            const response = await fetch(updateUrl, {
                method: 'PATCH',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken,
                },
                body: JSON.stringify({
                    activity_id: input.dataset.activityId,
                    month_key: input.dataset.monthKey,
                    load_value: value,
                }),
            });
            const payload = await response.json();
            if (!response.ok || !payload.success) {
                throw new Error(payload.message || 'Erreur serveur');
            }
            input.value = formatNumber(payload.load_value ?? value);
            recalculatePlanningTotals();
            setCellState(input, 'saved', payload.message || 'Enregistré');
        } catch (error) {
            setCellState(input, 'error', error.message || 'Erreur serveur');
        }
    };

    grid.querySelectorAll('[data-project-load-input]').forEach((input) => {
        input.addEventListener('input', () => recalculatePlanningTotals());
        input.addEventListener('change', () => saveLoad(input));
        input.addEventListener('focus', () => {
            if (startDraftIfNeeded('load')) return;
            input.select();
        });
    });

    const decodeGridUrl = (url) => String(url || '').replace(/&amp;/g, '&');
    document.querySelectorAll('[data-grid-shift]').forEach((button) => {
        button.addEventListener('click', () => {
            const url = button.dataset.gridShift === 'previous'
                ? gridShell?.dataset.gridPrevUrl
                : gridShell?.dataset.gridNextUrl;
            if (url) {
                window.location.assign(decodeGridUrl(url));
            }
        });
    });
    document.querySelectorAll('[data-grid-today]').forEach((button) => {
        button.addEventListener('click', () => {
            grid.querySelector(`thead [data-month-column="${currentMonthKey}"]`)?.scrollIntoView({block: 'nearest', inline: 'start'});
        });
    });

    if (gridShell && currentMonthKey) {
        grid.querySelector(`thead [data-month-column="${currentMonthKey}"]`)?.scrollIntoView({block: 'nearest', inline: 'start'});
    }
    const pendingIntent = window.sessionStorage.getItem('orbit-project-pending-intent');
    if (pendingIntent && !startDraftForm) {
        window.sessionStorage.removeItem('orbit-project-pending-intent');
        if (pendingIntent === 'root') {
            setActivityParent('', 'Racine du projet');
            openModal('orbit-project-activity-modal');
        } else if (pendingIntent === 'milestone') {
            openModal('orbit-project-milestone-modal');
        } else {
            setMessage('Brouillon prêt : poursuivez votre modification.');
        }
    }
})();
</script>
