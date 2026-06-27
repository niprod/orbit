<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\Employee> $employees
 * @var array<int, array{key:string,label:string}> $months
 */

$formatPercent = static function ($value): string {
    if ($value === null || $value === '') {
        return '';
    }

    return rtrim(rtrim(number_format((float)$value, 1, ',', ' '), '0'), ',');
};

$monthIsActive = static function ($item, string $monthKey): bool {
    $start = (string)($item->start_month ?? '');
    $end = (string)($item->end_month ?? '');

    if ($start !== '' && $monthKey < $start) {
        return false;
    }

    return $end === '' || $monthKey <= $end;
};

$emptyMonthTotals = static function () use ($months): array {
    $totals = [];
    foreach ($months as $month) {
        $totals[$month['key']] = 0.0;
    }

    return $totals;
};

$addToTotals = static function (array &$totals, string $key, string $monthKey, float $value) use ($emptyMonthTotals): void {
    if (!isset($totals[$key])) {
        $totals[$key] = $emptyMonthTotals();
    }

    $totals[$key][$monthKey] += $value;
};

$teamRoleKey = static function (string $teamName, string $roleName): string {
    return rawurlencode($teamName) . '|' . rawurlencode($roleName);
};

$firstMonth = $months[0]['key'] ?? '2026-01';
$globalTotals = $emptyMonthTotals();
$teamTotals = [];
$roleTotals = [];
$teamRoleTotals = [];
?>
<div class="orbit-page-header">
    <div class="orbit-page-title">
        <h1><?= h(__('Salariés')) ?></h1>
        <p><?= h(__('Autosave réel sur les allocations de rôle uniquement. Les totaux affichent la capacité calculée: occupation équipe x allocation rôle.')) ?></p>
    </div>
    <div class="orbit-status-row">
        <span class="orbit-pill"><?= h(__('2026')) ?></span>
        <span class="orbit-pill"><?= h(__('Allocation rôle éditable')) ?></span>
        <span class="orbit-pill"><?= h(__('Erreur serveur visible')) ?></span>
    </div>
</div>

<div class="orbit-grid-shell">
    <table class="orbit-grid" data-orbit-employee-grid>
        <thead>
            <tr>
                <th class="orbit-sticky-col orbit-col-employee"><?= h(__('Nom du salarié')) ?></th>
                <th class="orbit-sticky-col-2 orbit-col-team"><?= h(__('Équipe')) ?></th>
                <th class="orbit-sticky-col-3 orbit-col-role"><?= h(__('Rôle')) ?></th>
                <?php foreach ($months as $month): ?>
                    <th class="orbit-month-col"><?= h($month['label']) ?><span class="orbit-col-hint"><?= h(__('Alloc. %')) ?></span></th>
                <?php endforeach; ?>
                <th><?= h(__('État')) ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($employees as $employee): ?>
                <?php
                $assignments = $employee->employee_team_assignments ?? [];
                $rows = [];
                foreach ($assignments as $assignment) {
                    $teamName = $assignment->team->name ?? __('Équipe inconnue');
                    $roleAssignments = $assignment->employee_role_assignments ?? [];
                    if ($roleAssignments === []) {
                        $rows[] = [
                            'team' => $teamName,
                            'role' => __('+ ajouter un rôle'),
                            'assignment' => $assignment,
                            'roleAssignment' => null,
                            'isAction' => true,
                            'actionType' => 'role',
                        ];
                        continue;
                    }

                    foreach ($roleAssignments as $roleAssignment) {
                        $rows[] = [
                            'team' => $teamName,
                            'role' => $roleAssignment->role->name ?? __('Rôle inconnu'),
                            'assignment' => $assignment,
                            'roleAssignment' => $roleAssignment,
                            'isAction' => false,
                            'actionType' => null,
                        ];
                    }

                    $rows[] = [
                        'team' => $teamName,
                        'role' => __('+ ajouter un rôle'),
                        'assignment' => $assignment,
                        'roleAssignment' => null,
                        'isAction' => true,
                        'actionType' => 'role',
                    ];
                }

                $rows[] = [
                    'team' => __('+ ajouter à une équipe'),
                    'role' => '',
                    'assignment' => null,
                    'roleAssignment' => null,
                    'isAction' => true,
                    'actionType' => 'team',
                ];

                $rowspan = count($rows);
                $employeeName = trim($employee->first_name . ' ' . $employee->last_name);
                $employeeLabel = $employeeName !== '' ? $employeeName : __('Sans nom');
                ?>
                <?php foreach ($rows as $index => $row): ?>
                    <?php
                    $roleAssignment = $row['roleAssignment'];
                    $assignment = $row['assignment'];
                    $isAction = $row['isAction'];
                    $allocation = $roleAssignment !== null ? $roleAssignment->allocation_percent : null;
                    $assignmentPercent = $assignment !== null ? $assignment->occupation_percent : null;
                    $rowIsIncomplete = $roleAssignment !== null && (float)$allocation <= 0;
                    $teamName = (string)$row['team'];
                    $roleName = (string)$row['role'];
                    ?>
                    <tr class="<?= $isAction ? 'orbit-action-row' : '' ?>" data-employee-row data-employee-id="<?= h((string)$employee->id) ?>" data-employee-name="<?= h($employeeLabel) ?>">
                        <?php if ($index === 0): ?>
                            <td class="orbit-sticky-col orbit-col-employee orbit-employee-cell" rowspan="<?= h((string)$rowspan) ?>" data-employee-select data-employee-id="<?= h((string)$employee->id) ?>" data-employee-name="<?= h($employeeLabel) ?>" tabindex="0">
                                <span class="orbit-employee-name"><?= h($employeeLabel) ?></span>
                                <span class="orbit-employee-meta"><?= h($employee->email) ?></span>
                                <?php if ($employee->end_date !== null): ?>
                                    <span class="orbit-employee-meta"><?= h(__('Départ {0}', $employee->end_date)) ?></span>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                        <td class="orbit-sticky-col-2 orbit-col-team">
                            <?php if ($row['actionType'] === 'team'): ?>
                                <?= $this->Html->link(
                                    __('+ ajouter à une équipe'),
                                    [
                                        'controller' => 'EmployeeTeamAssignments',
                                        'action' => 'add',
                                        '?' => [
                                            'employee_id' => $employee->id,
                                            'start_month' => $firstMonth,
                                            'occupation_percent' => 100,
                                        ],
                                    ],
                                    ['class' => 'orbit-action-link']
                                ) ?>
                            <?php else: ?>
                                <?= h($teamName) ?>
                            <?php endif; ?>
                        </td>
                        <td class="orbit-sticky-col-3 orbit-col-role">
                            <?php if ($row['actionType'] === 'role' && $assignment !== null): ?>
                                <?= $this->Html->link(
                                    __('+ ajouter un rôle'),
                                    [
                                        'controller' => 'EmployeeRoleAssignments',
                                        'action' => 'add',
                                        '?' => [
                                            'employee_team_assignment_id' => $assignment->id,
                                            'start_month' => $firstMonth,
                                            'allocation_percent' => 100,
                                        ],
                                    ],
                                    ['class' => 'orbit-action-link']
                                ) ?>
                            <?php else: ?>
                                <?= h($roleName) ?>
                            <?php endif; ?>
                        </td>
                        <?php foreach ($months as $month): ?>
                            <?php
                            $activeAssignment = $assignment !== null && $monthIsActive($assignment, $month['key']);
                            $activeRole = $roleAssignment !== null && $monthIsActive($roleAssignment, $month['key']);
                            $capacityValue = $activeAssignment && $activeRole
                                ? ((float)$assignmentPercent * (float)$allocation / 100)
                                : null;
                            if ($capacityValue !== null) {
                                $globalTotals[$month['key']] += $capacityValue;
                                $addToTotals($teamTotals, $teamName, $month['key'], $capacityValue);
                                $addToTotals($roleTotals, $roleName, $month['key'], $capacityValue);
                                $addToTotals($teamRoleTotals, $teamRoleKey($teamName, $roleName), $month['key'], $capacityValue);
                            }
                            $stateClass = $rowIsIncomplete && $activeRole ? ' orbit-cell-error' : '';
                            ?>
                            <td class="orbit-month-col<?= h($stateClass) ?>" data-month="<?= h($month['key']) ?>">
                                <?php if ($isAction): ?>
                                    &nbsp;
                                <?php elseif ($activeAssignment && $activeRole): ?>
                                    <input
                                        class="orbit-cell-input"
                                        type="text"
                                        value="<?= h($formatPercent($allocation)) ?>"
                                        aria-label="<?= h(__('Allocation {0} {1} {2}', $employeeLabel, $roleName, $month['label'])) ?>"
                                        data-allocation-input
                                        data-update-url="<?= h($this->Url->build(['controller' => 'Employees', 'action' => 'updateRoleAllocation', $roleAssignment->id])) ?>"
                                        data-employee-id="<?= h((string)$employee->id) ?>"
                                        data-employee-team-assignment-id="<?= h((string)$assignment->id) ?>"
                                        data-role-assignment-id="<?= h((string)$roleAssignment->id) ?>"
                                        data-month="<?= h($month['key']) ?>"
                                        data-occupation-percent="<?= h((string)$assignmentPercent) ?>"
                                        data-capacity-percent="<?= h($formatPercent($capacityValue)) ?>"
                                        data-total-team="<?= h($teamName) ?>"
                                        data-total-role="<?= h($roleName) ?>"
                                        data-total-team-role="<?= h($teamRoleKey($teamName, $roleName)) ?>"
                                    >
                                <?php else: ?>
                                    <span class="orbit-muted-cell"><?= h(__('Hors période')) ?></span>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                        <td class="orbit-row-status">
                            <?php if ($isAction): ?>
                                <?= h(__('Action')) ?>
                            <?php elseif ($rowIsIncomplete): ?>
                                <span class="orbit-pill orbit-pill-danger" data-row-status><?= h(__('Allocation à compléter')) ?></span>
                            <?php else: ?>
                                <span class="orbit-pill" data-row-status><?= h(__('Synchronisé')) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endforeach; ?>
            <tr class="orbit-total-row" data-total-row="global">
                <td class="orbit-sticky-col orbit-col-employee"><?= h(__('Total global')) ?></td>
                <td class="orbit-sticky-col-2 orbit-col-team"><?= h(__('Toutes équipes')) ?></td>
                <td class="orbit-sticky-col-3 orbit-col-role"><?= h(__('Tous rôles')) ?></td>
                <?php foreach ($months as $month): ?>
                    <td class="orbit-month-col" data-total-month="<?= h($month['key']) ?>"><?= h($formatPercent($globalTotals[$month['key']])) ?></td>
                <?php endforeach; ?>
                <td><?= h(__('Capacité %')) ?></td>
            </tr>
            <?php foreach ($teamTotals as $teamName => $totals): ?>
                <tr class="orbit-total-row orbit-subtotal-row" data-total-row="team" data-total-key="<?= h($teamName) ?>">
                    <td class="orbit-sticky-col orbit-col-employee"><?= h(__('Total équipe')) ?></td>
                    <td class="orbit-sticky-col-2 orbit-col-team"><?= h($teamName) ?></td>
                    <td class="orbit-sticky-col-3 orbit-col-role"><?= h(__('Tous rôles')) ?></td>
                    <?php foreach ($months as $month): ?>
                        <td class="orbit-month-col" data-total-month="<?= h($month['key']) ?>"><?= h($formatPercent($totals[$month['key']])) ?></td>
                    <?php endforeach; ?>
                    <td><?= h(__('Capacité %')) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php foreach ($roleTotals as $roleName => $totals): ?>
                <tr class="orbit-total-row orbit-subtotal-row" data-total-row="role" data-total-key="<?= h($roleName) ?>">
                    <td class="orbit-sticky-col orbit-col-employee"><?= h(__('Total rôle')) ?></td>
                    <td class="orbit-sticky-col-2 orbit-col-team"><?= h(__('Toutes équipes')) ?></td>
                    <td class="orbit-sticky-col-3 orbit-col-role"><?= h($roleName) ?></td>
                    <?php foreach ($months as $month): ?>
                        <td class="orbit-month-col" data-total-month="<?= h($month['key']) ?>"><?= h($formatPercent($totals[$month['key']])) ?></td>
                    <?php endforeach; ?>
                    <td><?= h(__('Capacité %')) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php foreach ($teamRoleTotals as $teamRoleName => $totals): ?>
                <?php [$teamName, $roleName] = array_map('rawurldecode', explode('|', $teamRoleName, 2)); ?>
                <tr class="orbit-total-row orbit-subtotal-row" data-total-row="team-role" data-total-key="<?= h($teamRoleName) ?>">
                    <td class="orbit-sticky-col orbit-col-employee"><?= h(__('Total équipe/rôle')) ?></td>
                    <td class="orbit-sticky-col-2 orbit-col-team"><?= h($teamName) ?></td>
                    <td class="orbit-sticky-col-3 orbit-col-role"><?= h($roleName) ?></td>
                    <?php foreach ($months as $month): ?>
                        <td class="orbit-month-col" data-total-month="<?= h($month['key']) ?>"><?= h($formatPercent($totals[$month['key']])) ?></td>
                    <?php endforeach; ?>
                    <td><?= h(__('Capacité %')) ?></td>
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

<script>
(() => {
    const grid = document.querySelector('[data-orbit-employee-grid]');
    if (!grid) {
        return;
    }

    const csrfToken = document.querySelector('meta[name="csrfToken"]')?.getAttribute('content') || '';
    const formatter = new Intl.NumberFormat('fr-FR', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 1,
    });

    const parsePercent = (value) => {
        const normalized = value.trim().replace(/\s/g, '').replace(',', '.');
        if (normalized === '') {
            return null;
        }

        const parsed = Number(normalized);
        return Number.isFinite(parsed) ? parsed : Number.NaN;
    };

    const formatPercent = (value) => formatter.format(Math.round(value * 10) / 10);

    const setCellState = (input, state, message) => {
        const cell = input.closest('td');
        const row = input.closest('tr');
        const status = row?.querySelector('[data-row-status]');
        if (!cell) {
            return;
        }

        cell.classList.remove('orbit-cell-error', 'orbit-cell-saving', 'orbit-cell-saved');
        if (state) {
            cell.classList.add(`orbit-cell-${state}`);
        }
        input.title = message || '';
        if (status && message) {
            status.textContent = message;
            status.classList.toggle('orbit-pill-danger', state === 'error');
        }
    };

    const updateMirroredCells = (sourceInput, allocation) => {
        grid.querySelectorAll(`[data-role-assignment-id="${sourceInput.dataset.roleAssignmentId}"]`).forEach((input) => {
            input.value = formatPercent(allocation);
            const occupation = parsePercent(input.dataset.occupationPercent || '0') || 0;
            input.dataset.capacityPercent = String(occupation * allocation / 100);
        });
    };

    const recalculateTotals = () => {
        const totals = new Map();
        const addTotal = (type, key, month, value) => {
            const totalKey = `${type}|${key}|${month}`;
            totals.set(totalKey, (totals.get(totalKey) || 0) + value);
        };

        grid.querySelectorAll('[data-allocation-input]').forEach((input) => {
            const month = input.dataset.month || '';
            const allocation = parsePercent(input.value);
            const occupation = parsePercent(input.dataset.occupationPercent || '0') || 0;
            if (!month || allocation === null || Number.isNaN(allocation)) {
                return;
            }

            const capacity = occupation * allocation / 100;
            addTotal('global', '', month, capacity);
            addTotal('team', input.dataset.totalTeam || '', month, capacity);
            addTotal('role', input.dataset.totalRole || '', month, capacity);
            addTotal('team-role', input.dataset.totalTeamRole || '', month, capacity);
        });

        grid.querySelectorAll('[data-total-row] [data-total-month]').forEach((cell) => {
            const row = cell.closest('[data-total-row]');
            const type = row?.dataset.totalRow || '';
            const key = row?.dataset.totalKey || '';
            const month = cell.dataset.totalMonth || '';
            cell.textContent = formatPercent(totals.get(`${type}|${key}|${month}`) || 0);
        });
    };

    const saveAllocation = async (input) => {
        const allocation = parsePercent(input.value);
        if (allocation === null || Number.isNaN(allocation) || allocation < 0 || allocation > 100) {
            setCellState(input, 'error', 'Allocation 0-100 requise');
            return;
        }

        setCellState(input, 'saving', 'Enregistrement...');

        try {
            const response = await fetch(input.dataset.updateUrl, {
                method: 'PATCH',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken,
                },
                body: JSON.stringify({
                    employee_id: input.dataset.employeeId,
                    employee_team_assignment_id: input.dataset.employeeTeamAssignmentId,
                    allocation_percent: allocation,
                    month: input.dataset.month,
                }),
            });
            const payload = await response.json();
            if (!response.ok || !payload.success) {
                throw new Error(payload.message || 'Erreur serveur');
            }

            updateMirroredCells(input, Number(payload.allocation_percent));
            recalculateTotals();
            setCellState(input, 'saved', payload.message || 'Enregistré');
        } catch (error) {
            setCellState(input, 'error', error.message || 'Erreur serveur');
        }
    };

    grid.querySelectorAll('[data-allocation-input]').forEach((input) => {
        input.addEventListener('change', () => saveAllocation(input));
    });

    const selectEmployee = (target) => {
        const employeeId = target.dataset.employeeId;
        const employeeName = target.dataset.employeeName || '';
        if (!employeeId) {
            return;
        }

        grid.querySelectorAll('[data-employee-row], [data-employee-select]').forEach((node) => {
            node.classList.toggle('is-selected', node.dataset.employeeId === employeeId);
        });

        window.dispatchEvent(new CustomEvent('orbit:employee-selected', {
            detail: {employeeId, employeeName},
        }));
    };

    grid.querySelectorAll('[data-employee-row]').forEach((row) => {
        row.addEventListener('click', (event) => {
            if (event.target.closest('a, input, button')) {
                return;
            }
            selectEmployee(row);
        });
    });

    grid.querySelectorAll('[data-employee-select]').forEach((cell) => {
        cell.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                selectEmployee(cell);
            }
        });
    });
})();
</script>
