<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\Service> $services
 * @var array<int, int> $teamCounts
 * @var array<int, int> $projectCounts
 * @var array<string, int> $stats
 * @var \Cake\Collection\CollectionInterface $departments
 * @var array<int, string> $responsibleUsers
 * @var bool $canManageServices
 * @var array<string, string> $filters
 */
$hasActiveFilters = array_filter($filters, static fn(string $value): bool => $value !== '') !== [];
?>
<div class="services index content orbit-service-browser">
    <div class="orbit-page-header">
        <div class="orbit-page-title">
            <h1><?= __('Services') ?></h1>
            <p><?= __('Sélectionnez une tuile, puis utilisez les commandes du ruban.') ?></p>
        </div>
        <p class="orbit-selection-status" data-service-selection-status aria-live="polite"><?= __('Aucun service sélectionné') ?></p>
    </div>

    <form class="orbit-service-filters" method="get" data-service-filters hidden>
        <div class="orbit-service-filter-grid">
            <?= $this->Form->control('q', ['label' => __('Rechercher'), 'value' => $filters['q'] ?? '', 'placeholder' => __('Nom du service'), 'required' => false]) ?>
            <?= $this->Form->control('department_id', ['label' => __('Département'), 'options' => $departments, 'empty' => __('Tous les départements'), 'value' => $filters['department_id'] ?? '', 'required' => false]) ?>
            <?= $this->Form->control('responsible_user_id', ['label' => __('Responsable'), 'options' => $responsibleUsers + ['none' => __('Non assigné')], 'empty' => __('Tous les responsables'), 'value' => $filters['responsible_user_id'] ?? '', 'required' => false]) ?>
        </div>
        <div class="orbit-project-filter-actions">
            <span><?= __('Les filtres s’appliquent automatiquement. Refermez ce panneau pour les effacer.') ?></span>
        </div>
    </form>

    <div class="orbit-service-stats">
        <div class="card"><strong><?= h((string)($stats['services'] ?? 0)) ?></strong><div><?= __('Services') ?></div></div>
        <div class="card"><strong><?= h((string)($stats['with_responsible'] ?? 0)) ?></strong><div><?= __('Avec responsable') ?></div></div>
        <div class="card"><strong><?= h((string)($stats['without_responsible'] ?? 0)) ?></strong><div><?= __('Sans responsable') ?></div></div>
    </div>

    <?php if (count($services) === 0) : ?>
        <div class="orbit-empty-state"><h2><?= __('Aucun service trouvé') ?></h2><p><?= __('Modifiez vos filtres ou créez un service depuis le ruban.') ?></p></div>
    <?php else : ?>
        <div class="orbit-service-tile-grid" role="listbox" aria-label="<?= h(__('Services')) ?>">
            <?php foreach ($services as $service) : ?>
                <?php
                $serviceId = (int)$service->id;
                $responsibleName = $service->hasValue('responsible_user')
                    ? trim($service->responsible_user->first_name . ' ' . $service->responsible_user->last_name)
                    : __('Non assigné');
                ?>
                <article
                    class="orbit-service-tile"
                    role="option"
                    tabindex="0"
                    aria-selected="false"
                    data-service-tile
                    data-service-name="<?= h($service->name) ?>"
                    data-service-can-manage="<?= $canManageServices ? 'true' : 'false' ?>"
                    data-service-open-url="<?= h($this->Url->build(['action' => 'view', $serviceId])) ?>"
                    data-service-edit-url="<?= h($this->Url->build(['action' => 'edit', $serviceId])) ?>"
                    data-service-capacity-url="<?= h($this->Url->build(['controller' => 'Capacity', 'action' => 'index', '?' => ['service_id' => $serviceId]])) ?>"
                    data-service-projects-url="<?= h($this->Url->build(['controller' => 'Projects', 'action' => 'index', '?' => ['service_id' => $serviceId]])) ?>"
                    data-service-delete-url="<?= h($this->Url->build(['action' => 'delete', $serviceId])) ?>"
                >
                    <div class="orbit-service-tile-heading"><span><?= __('Service') ?></span><span><?= h($service->department?->name ?? __('Non renseigné')) ?></span></div>
                    <h2><?= h($service->name) ?></h2>
                    <p class="orbit-service-tile-responsible"><span><?= __('Responsable') ?></span><strong><?= h($responsibleName) ?></strong></p>
                    <div class="orbit-service-tile-metrics"><span><strong><?= h((string)($teamCounts[$serviceId] ?? 0)) ?></strong><?= __('Équipes') ?></span><span><strong><?= h((string)($projectCounts[$serviceId] ?? 0)) ?></strong><?= __('Projets') ?></span></div>
                    <p class="orbit-project-tile-hint"><?= $canManageServices ? __('Sélectionnez pour agir dans le ruban') : __('Sélectionnez pour ouvrir') ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?= $this->Form->create(null, ['id' => 'orbit-service-delete-form', 'class' => 'orbit-hidden-form']) ?><?= $this->Form->end() ?>
    <div class="paginator">
        <ul class="pagination">
            <?= $this->Paginator->first('<< ' . __('first')) ?><?= $this->Paginator->prev('< ' . __('previous')) ?><?= $this->Paginator->numbers() ?><?= $this->Paginator->next(__('next') . ' >') ?><?= $this->Paginator->last(__('last') . ' >>') ?>
        </ul>
        <p><?= $this->Paginator->counter(__('Page {{page}} of {{pages}}, showing {{current}} record(s) out of {{count}} total')) ?></p>
    </div>
</div>
<script>
(() => {
    const tiles = [...document.querySelectorAll('[data-service-tile]')];
    const commands = [...document.querySelectorAll('[data-service-list-command]')];
    const selectionStatus = document.querySelector('[data-service-selection-status]');
    const filterToggle = document.querySelector('[data-service-filter-toggle]');
    const filters = document.querySelector('[data-service-filters]');
    let selected = null;
    const refresh = () => {
        tiles.forEach((tile) => tile.setAttribute('aria-selected', tile === selected ? 'true' : 'false'));
        const manageable = selected?.dataset.serviceCanManage === 'true';
        commands.forEach((command) => { command.disabled = !selected || (['edit', 'delete'].includes(command.dataset.serviceListCommand) && !manageable); });
        selectionStatus.textContent = selected ? `<?= h(__('Service sélectionné : ')) ?>${selected.dataset.serviceName}` : `<?= h(__('Aucun service sélectionné')) ?>`;
    };
    const select = (tile) => { selected = tile; refresh(); };
    tiles.forEach((tile) => {
        tile.addEventListener('click', () => select(tile));
        tile.addEventListener('dblclick', () => window.location.assign(tile.dataset.serviceOpenUrl));
        tile.addEventListener('keydown', (event) => { if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); select(tile); } });
    });
    commands.forEach((command) => command.addEventListener('click', () => {
        if (!selected) return;
        const action = command.dataset.serviceListCommand;
        if (action !== 'delete') return window.location.assign(selected.dataset[`service${action[0].toUpperCase()}${action.slice(1)}Url`]);
        if (!window.confirm(`<?= h(__('Supprimer le service sélectionné ?')) ?>`)) return;
        const form = document.getElementById('orbit-service-delete-form');
        if (form) { form.action = selected.dataset.serviceDeleteUrl; form.submit(); }
    }));
    const setFiltersVisible = (visible) => { filters.hidden = !visible; filterToggle?.setAttribute('aria-expanded', String(visible)); filterToggle?.classList.toggle('is-active', visible); };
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
