<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\ProjectVersion $projectVersion
 * @var array<int, string> $activityOptions
 * @var array<int, string> $milestoneOptions
 * @var bool $canManageProject
 * @var array<int, \App\Model\Entity\Activity> $leafActivities
 * @var array<int, string> $monthKeys
 * @var array<int, string> $roleOptions
 * @var array<int, array<int, array<string, \App\Model\Entity\ActivityRoleLoad>>> $loadsByCell
 * @var array<int, \App\Model\Entity\ActivityRoleLoad> $outOfPeriodLoads
 */
$canEditLoads = $projectVersion->status === 'draft' && $canManageProject;
$loadUpdateUrl = $this->Url->build(['controller' => 'ActivityRoleLoads', 'action' => 'autosave']);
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

    <section class="orbit-version-loads" style="margin-bottom:24px;">
        <div class="orbit-section-heading">
            <div>
                <h4><?= __('Monthly role loads') ?></h4>
                <p>
                    <?= $canEditLoads
                        ? __('Draft version: editable cells are saved automatically.')
                        : __('Published, archived or read-only version: loads are displayed read-only.') ?>
                </p>
            </div>
            <?php if ($outOfPeriodLoads !== []): ?>
                <span class="orbit-pill orbit-pill-danger"><?= __('Out-of-period loads') ?>: <?= h((string)count($outOfPeriodLoads)) ?></span>
            <?php endif; ?>
        </div>

        <?php if ($leafActivities === []): ?>
            <p><?= __('No leaf activity yet. Create activities before entering monthly loads.') ?></p>
        <?php elseif ($roleOptions === []): ?>
            <p><?= __('No role is available for this project scope yet.') ?></p>
        <?php else: ?>
            <div class="orbit-grid-shell orbit-version-load-grid-shell">
                <table class="orbit-grid orbit-version-load-grid" data-role-load-grid data-update-url="<?= h($loadUpdateUrl) ?>">
                    <thead>
                        <tr>
                            <th class="orbit-sticky-col orbit-col-activity"><?= __('Activity') ?></th>
                            <th class="orbit-sticky-col-2 orbit-col-role"><?= __('Role') ?></th>
                            <th class="orbit-col-dates"><?= __('Dates') ?></th>
                            <?php foreach ($monthKeys as $monthKey): ?>
                                <th class="orbit-month-col"><?= h($monthKey) ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($leafActivities as $activity): ?>
                            <?php
                            $startMonth = $activity->start_date?->format('Y-m');
                            $endMonth = $activity->end_date?->format('Y-m');
                            $hasDateRange = $startMonth !== null && $endMonth !== null;
                            $dateLabel = ($activity->start_date ? $activity->start_date->format('d/m/Y') : '-')
                                . ' - '
                                . ($activity->end_date ? $activity->end_date->format('d/m/Y') : '-');
                            ?>
                            <?php foreach ($roleOptions as $roleId => $roleName): ?>
                                <tr>
                                    <td class="orbit-sticky-col orbit-col-activity">
                                        <strong><?= h($activity->name) ?></strong>
                                        <?php if ($activity->parent_activity): ?>
                                            <span class="orbit-col-hint"><?= __('Parent') ?>: <?= h($activity->parent_activity->name) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="orbit-sticky-col-2 orbit-col-role"><?= h($roleName) ?></td>
                                    <td class="orbit-col-dates"><?= h($dateLabel) ?></td>
                                    <?php foreach ($monthKeys as $monthKey): ?>
                                        <?php
                                        $load = $loadsByCell[$activity->id][$roleId][$monthKey] ?? null;
                                        $isCovered = !$hasDateRange || ($monthKey >= $startMonth && $monthKey <= $endMonth);
                                        $isOutOfPeriodLoad = $load !== null && !$isCovered;
                                        $isEditableCell = $canEditLoads && $isCovered;
                                        $cellClasses = ['orbit-month-col'];
                                        if ($isOutOfPeriodLoad) {
                                            $cellClasses[] = 'orbit-cell-error';
                                        }
                                        ?>
                                        <td class="<?= h(implode(' ', $cellClasses)) ?>">
                                            <?php if ($isEditableCell): ?>
                                                <input
                                                    type="number"
                                                    min="0"
                                                    step="0.25"
                                                    class="orbit-cell-input"
                                                    value="<?= h($load ? (string)(float)$load->load_value : '0') ?>"
                                                    data-role-load-input
                                                    data-activity-id="<?= h((string)$activity->id) ?>"
                                                    data-role-id="<?= h((string)$roleId) ?>"
                                                    data-month-key="<?= h($monthKey) ?>"
                                                    aria-label="<?= h($activity->name . ' / ' . $roleName . ' / ' . $monthKey) ?>"
                                                >
                                            <?php elseif ($load !== null): ?>
                                                <span class="orbit-readonly-load"><?= h((string)(float)$load->load_value) ?></span>
                                            <?php else: ?>
                                                <span class="orbit-muted-cell"><?= $isCovered ? '0' : '-' ?></span>
                                            <?php endif; ?>
                                            <?php if ($isOutOfPeriodLoad): ?>
                                                <span class="orbit-cell-note"><?= __('Outside dates') ?></span>
                                            <?php endif; ?>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="orbit-grid-status" data-role-load-status aria-live="polite"></div>
        <?php endif; ?>
    </section>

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

<script>
(function () {
    const grid = document.querySelector('[data-role-load-grid]');
    if (!grid) {
        return;
    }

    const csrfToken = document.querySelector('meta[name="csrfToken"]')?.content || '';
    const updateUrl = grid.dataset.updateUrl || '';
    const status = document.querySelector('[data-role-load-status]');

    const setMessage = (message, isError) => {
        if (!status) {
            return;
        }
        status.textContent = message || '';
        status.classList.toggle('orbit-grid-status-error', Boolean(isError));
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

    const saveLoad = async (input) => {
        const value = Number(input.value);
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
                    role_id: input.dataset.roleId,
                    month_key: input.dataset.monthKey,
                    load_value: value,
                }),
            });
            const payload = await response.json();
            if (!response.ok || !payload.success) {
                throw new Error(payload.message || 'Erreur serveur');
            }
            input.value = String(payload.load_value ?? value);
            setCellState(input, 'saved', payload.message || 'Enregistré');
        } catch (error) {
            setCellState(input, 'error', error.message || 'Erreur serveur');
        }
    };

    grid.querySelectorAll('[data-role-load-input]').forEach((input) => {
        input.addEventListener('change', () => saveLoad(input));
    });
})();
</script>
