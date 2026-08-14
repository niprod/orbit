<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\Project> $projects
 * @var array<string, int> $stats
 * @var string $scope
 * @var array{service: bool, department: bool, society: bool} $overviewAccess
 * @var array<int, bool> $manageableProjectIds
 * @var array<int, string> $projectDisplayStatuses
 * @var array<int, int> $projectDepths
 * @var \Cake\Collection\CollectionInterface $departments
 * @var \Cake\Collection\CollectionInterface $services
 * @var \Cake\Collection\CollectionInterface $teams
 * @var array<string, string> $filters
 */
$pageTitles = ['service' => __('Service'), 'department' => __('Département'), 'society' => __('Société')];
$pageTitle = $pageTitles[$scope] ?? __('Projets');
$pageDescription = match ($scope) {
    'service' => __('Projets des services auxquels vous avez accès.'),
    'department' => __('Projets des départements auxquels vous avez accès.'),
    'society' => __('Vision consolidée des projets auxquels vous avez accès.'),
    default => __('Sélectionnez une tuile, puis utilisez les commandes du ruban.'),
};
$statusLabels = [
    'draft_only' => __('Brouillon privé'),
    'published' => __('Publié'),
    'published_with_draft' => __('Publié · brouillon en cours'),
    'archived' => __('Archivé'),
    'cancelled' => __('Annulé'),
];
$displayStatusLabels = [
    'draft_only' => __('Brouillon privé'),
    'published' => __('Publié'),
    'published_with_draft' => __('Publié · brouillon en cours'),
    'archived' => __('Archivé'),
    'cancelled' => __('Annulé'),
];
$levelLabels = ['team' => __('Équipe'), 'service' => __('Service'), 'department' => __('Département'), 'society' => __('Société')];
$planningLabels = ['draft' => __('Travail'), 'published' => __('Publié'), 'archived' => __('Archivé')];
$hasActiveFilters = array_filter($filters, static fn(string $value): bool => $value !== '') !== [];
if ($scope !== '') {
    echo $this->element('Projects/overview', compact('pageTitle', 'pageDescription', 'months', 'monthGroups', 'overviewProjectRows'));

    return;
}
?>
<div class="projects index content orbit-project-browser">
    <div class="orbit-page-header">
        <div class="orbit-page-title">
            <h1><?= h($pageTitle) ?></h1>
            <p><?= h($pageDescription) ?></p>
        </div>
        <p class="orbit-selection-status" data-project-selection-status aria-live="polite"><?= __('Aucun projet sélectionné') ?></p>
    </div>

    <form class="orbit-project-filters" method="get" data-project-filters hidden>
        <?php if ($scope !== '') : ?>
            <?= $this->Form->hidden('scope', ['value' => $scope]) ?>
        <?php endif; ?>
        <div class="orbit-project-filter-grid">
            <?= $this->Form->control('q', ['label' => __('Rechercher'), 'value' => $filters['q'] ?? '', 'placeholder' => __('Nom ou code'), 'required' => false]) ?>
            <?= $this->Form->control('status', ['label' => __('Statut'), 'options' => $statusLabels, 'empty' => __('Tous les statuts'), 'value' => $filters['status'] ?? '', 'required' => false]) ?>
            <?= $this->Form->control('organization_level', ['label' => __('Périmètre'), 'options' => $levelLabels, 'empty' => __('Tous les périmètres'), 'value' => $filters['organization_level'] ?? '', 'required' => false]) ?>
            <?= $this->Form->control('planning_status', ['label' => __('Planning'), 'options' => $planningLabels + ['none' => __('Sans planning')], 'empty' => __('Tous les plannings'), 'value' => $filters['planning_status'] ?? '', 'required' => false]) ?>
            <?= $this->Form->control('department_id', ['label' => __('Département'), 'options' => $departments, 'empty' => __('Tous les départements'), 'value' => $filters['department_id'] ?? '', 'required' => false]) ?>
            <?= $this->Form->control('service_id', ['label' => __('Service'), 'options' => $services, 'empty' => __('Tous les services'), 'value' => $filters['service_id'] ?? '', 'required' => false]) ?>
            <?= $this->Form->control('team_id', ['label' => __('Équipe'), 'options' => $teams, 'empty' => __('Toutes les équipes'), 'value' => $filters['team_id'] ?? '', 'required' => false]) ?>
        </div>
        <div class="orbit-project-filter-actions">
            <span><?= __('Les filtres s’appliquent automatiquement. Refermez ce panneau pour les effacer.') ?></span>
        </div>
    </form>

    <div class="orbit-project-stats">
        <div class="card"><strong><?= h((string)($stats['projects'] ?? 0)) ?></strong><div><?= __('Projets') ?></div></div>
        <div class="card"><strong><?= h((string)($stats['draft_only'] ?? 0)) ?></strong><div><?= __('Brouillons privés') ?></div></div>
        <div class="card"><strong><?= h((string)($stats['published'] ?? 0)) ?></strong><div><?= __('Publiés') ?></div></div>
        <div class="card"><strong><?= h((string)($stats['published_with_draft'] ?? 0)) ?></strong><div><?= __('Publiés avec brouillon') ?></div></div>
        <div class="card"><strong><?= h((string)($stats['archived'] ?? 0)) ?></strong><div><?= __('Archivés') ?></div></div>
        <div class="card"><strong><?= h((string)($stats['cancelled'] ?? 0)) ?></strong><div><?= __('Annulés') ?></div></div>
    </div>

    <?php if (count($projects) === 0) : ?>
        <div class="orbit-empty-state"><h2><?= __('Aucun projet trouvé') ?></h2><p><?= __('Modifiez vos filtres ou créez un nouveau projet depuis le ruban.') ?></p></div>
    <?php else : ?>
        <div class="orbit-project-tile-grid" role="listbox" aria-label="<?= h(__('Projets')) ?>">
            <?php foreach ($projects as $project) : ?>
                <?php
                $latestVersion = $project->project_versions[0] ?? null;
                $projectScope = $project->department?->name ?? $project->service?->name ?? $project->team?->name ?? __('Global');
                $canManage = !empty($manageableProjectIds[(int)$project->id]);
                $depth = $projectDepths[(int)$project->id] ?? 0;
                $displayStatus = $projectDisplayStatuses[(int)$project->id] ?? 'draft_only';
                ?>
                <article
                    class="orbit-project-tile<?= $depth > 0 ? ' orbit-project-tile--child' : '' ?>"
                    role="option"
                    tabindex="0"
                    aria-selected="false"
                    data-project-tile
                    data-project-name="<?= h($project->name) ?>"
                    data-project-can-manage="<?= $canManage ? 'true' : 'false' ?>"
                    data-project-open-url="<?= h($this->Url->build(['action' => 'view', $project->id])) ?>"
                    data-project-edit-url="<?= h($this->Url->build(['action' => 'edit', $project->id])) ?>"
                    data-project-create-version-url="<?= h($this->Url->build(['action' => 'createVersion', $project->id])) ?>"
                    data-project-archive-url="<?= h($this->Url->build(['action' => 'archive', $project->id])) ?>"
                    data-project-delete-url="<?= h($this->Url->build(['action' => 'delete', $project->id])) ?>"
                    style="--orbit-project-depth: <?= h((string)$depth) ?>"
                >
                    <div class="orbit-project-tile-heading"><span class="orbit-project-code"><?= h($project->code) ?></span><span class="orbit-project-status is-<?= h($displayStatus) ?>"><?= h($displayStatusLabels[$displayStatus] ?? $displayStatus) ?></span></div>
                    <h2><?= h($project->name) ?></h2>
                    <p class="orbit-project-tile-scope"><?= h($levelLabels[$project->organization_level] ?? $project->organization_level) ?> · <?= h($projectScope) ?></p>
                    <div class="orbit-project-tile-planning">
                        <span><?= __('Planning') ?></span>
                        <strong><?= $latestVersion ? h(($planningLabels[$latestVersion->status] ?? $latestVersion->status) . ' · ' . $latestVersion->name) : __('Aucun planning') ?></strong>
                    </div>
                    <p class="orbit-project-tile-hint"><?= $canManage ? __('Sélectionnez pour agir dans le ruban') : __('Sélectionnez pour ouvrir') ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?= $this->Form->create(null, ['id' => 'orbit-project-create-version-form', 'class' => 'orbit-hidden-form']) ?><?= $this->Form->end() ?>
    <?= $this->Form->create(null, ['id' => 'orbit-project-archive-form', 'class' => 'orbit-hidden-form']) ?><?= $this->Form->end() ?>
    <?= $this->Form->create(null, ['id' => 'orbit-project-delete-form', 'class' => 'orbit-hidden-form']) ?><?= $this->Form->end() ?>

</div>
<script>
(() => {
    const tiles = [...document.querySelectorAll('[data-project-tile]')];
    const commands = [...document.querySelectorAll('[data-project-list-command]')];
    const selectionStatus = document.querySelector('[data-project-selection-status]');
    const filterToggle = document.querySelector('[data-project-filter-toggle]');
    const filters = document.querySelector('[data-project-filters]');
    let selected = null;
    const refresh = () => {
        tiles.forEach((tile) => tile.setAttribute('aria-selected', tile === selected ? 'true' : 'false'));
        const manageable = selected?.dataset.projectCanManage === 'true';
        commands.forEach((command) => {
            command.disabled = !selected || (command.dataset.projectListCommand !== 'open' && !manageable);
        });
        selectionStatus.textContent = selected ? `<?= h(__('Projet sélectionné : ')) ?>${selected.dataset.projectName}` : `<?= h(__('Aucun projet sélectionné')) ?>`;
    };
    const select = (tile) => { selected = tile; refresh(); };
    tiles.forEach((tile) => {
        tile.addEventListener('click', () => select(tile));
        tile.addEventListener('dblclick', () => window.location.assign(tile.dataset.projectOpenUrl));
        tile.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); select(tile); }
        });
    });
    commands.forEach((command) => command.addEventListener('click', () => {
        if (!selected) return;
        const action = command.dataset.projectListCommand;
        if (action === 'open' || action === 'edit') return window.location.assign(selected.dataset[`project${action[0].toUpperCase()}${action.slice(1)}Url`]);
        if ((action === 'archive' || action === 'delete') && !window.confirm(action === 'delete' ? `<?= h(__('Supprimer le projet sélectionné ?')) ?>` : `<?= h(__('Archiver le projet sélectionné ?')) ?>`)) return;
        const form = document.getElementById(`orbit-project-${action}-form`);
        if (form) { form.action = selected.dataset[`project${action.split('-').map((part) => part[0].toUpperCase() + part.slice(1)).join('')}Url`]; form.submit(); }
    }));
    const setFiltersVisible = (visible) => {
        filters.hidden = !visible;
        filterToggle?.setAttribute('aria-expanded', String(visible));
        filterToggle?.classList.toggle('is-active', visible);
    };
    const clearFilters = () => {
        filters.querySelectorAll('input, select').forEach((input) => {
            if (input.type !== 'hidden') input.value = '';
        });
        filters.requestSubmit();
    };
    filterToggle?.addEventListener('click', () => {
        if (filters.hidden) { setFiltersVisible(true); } else { clearFilters(); }
    });
    let filterSearchTimer;
    filters?.querySelectorAll('select').forEach((input) => input.addEventListener('change', () => filters.requestSubmit()));
    filters?.querySelector('input[name="q"]')?.addEventListener('input', () => {
        window.clearTimeout(filterSearchTimer);
        filterSearchTimer = window.setTimeout(() => filters.requestSubmit(), 300);
    });
    setFiltersVisible(<?= $hasActiveFilters ? 'true' : 'false' ?>);
    refresh();
})();
</script>
