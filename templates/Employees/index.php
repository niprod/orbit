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
?>
<div class="orbit-page-header">
    <div class="orbit-page-title">
        <h1><?= h(__('Salariés')) ?></h1>
        <p><?= h(__('Affectations par équipe, rôle et mois. Les cellules sont prévues pour l\'enregistrement automatique.')) ?></p>
    </div>
    <div class="orbit-status-row">
        <span class="orbit-pill"><?= h(__('2026')) ?></span>
        <span class="orbit-pill"><?= h(__('Autosave prêt')) ?></span>
        <span class="orbit-pill"><?= h(__('Erreurs en rouge pâle')) ?></span>
    </div>
</div>

<div class="orbit-grid-shell">
    <table class="orbit-grid">
        <thead>
            <tr>
                <th class="orbit-sticky-col orbit-col-employee"><?= h(__('Nom du salarié')) ?></th>
                <th class="orbit-sticky-col-2 orbit-col-team"><?= h(__('Équipe')) ?></th>
                <th class="orbit-sticky-col-3 orbit-col-role"><?= h(__('Rôle')) ?></th>
                <?php foreach ($months as $month): ?>
                    <th class="orbit-month-col"><?= h($month['label']) ?></th>
                <?php endforeach; ?>
                <th><?= h(__('État')) ?></th>
            </tr>
        </thead>
        <tbody>
            <?php
            $totals = [];
            foreach ($months as $month) {
                $totals[$month['key']] = 0.0;
            }
            ?>
            <?php foreach ($employees as $employee): ?>
                <?php
                $assignments = $employee->employee_team_assignments ?? [];
                $rows = [];
                foreach ($assignments as $assignment) {
                    $roleAssignments = $assignment->employee_role_assignments ?? [];
                    if ($roleAssignments === []) {
                        $rows[] = [
                            'team' => $assignment->team->name ?? __('Équipe inconnue'),
                            'role' => __('+ ajouter un rôle'),
                            'assignment' => $assignment,
                            'roleAssignment' => null,
                            'isAction' => true,
                        ];
                        continue;
                    }

                    foreach ($roleAssignments as $roleAssignment) {
                        $rows[] = [
                            'team' => $assignment->team->name ?? __('Équipe inconnue'),
                            'role' => $roleAssignment->role->name ?? __('Rôle inconnu'),
                            'assignment' => $assignment,
                            'roleAssignment' => $roleAssignment,
                            'isAction' => false,
                        ];
                    }

                    $rows[] = [
                        'team' => $assignment->team->name ?? __('Équipe inconnue'),
                        'role' => __('+ ajouter un rôle'),
                        'assignment' => $assignment,
                        'roleAssignment' => null,
                        'isAction' => true,
                    ];
                }

                $rows[] = [
                    'team' => __('+ ajouter à une équipe'),
                    'role' => '',
                    'assignment' => null,
                    'roleAssignment' => null,
                    'isAction' => true,
                ];

                $rowspan = count($rows);
                $employeeName = trim($employee->first_name . ' ' . $employee->last_name);
                ?>
                <?php foreach ($rows as $index => $row): ?>
                    <?php
                    $roleAssignment = $row['roleAssignment'];
                    $assignment = $row['assignment'];
                    $isAction = $row['isAction'];
                    $allocation = $roleAssignment?->allocation_percent;
                    $assignmentPercent = $assignment?->occupation_percent;
                    $rowIsIncomplete = $roleAssignment !== null && (float)$allocation <= 0;
                    ?>
                    <tr class="<?= $isAction ? 'orbit-action-row' : '' ?>">
                        <?php if ($index === 0): ?>
                            <td class="orbit-sticky-col orbit-col-employee orbit-employee-cell" rowspan="<?= h((string)$rowspan) ?>">
                                <span class="orbit-employee-name"><?= h($employeeName !== '' ? $employeeName : __('Sans nom')) ?></span>
                                <span class="orbit-employee-meta"><?= h($employee->email) ?></span>
                                <?php if ($employee->end_date !== null): ?>
                                    <span class="orbit-employee-meta"><?= h(__('Départ {0}', $employee->end_date)) ?></span>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                        <td class="orbit-sticky-col-2 orbit-col-team"><?= h((string)$row['team']) ?></td>
                        <td class="orbit-sticky-col-3 orbit-col-role"><?= h((string)$row['role']) ?></td>
                        <?php foreach ($months as $offset => $month): ?>
                            <?php
                            $activeAssignment = $assignment !== null && $monthIsActive($assignment, $month['key']);
                            $activeRole = $roleAssignment !== null && $monthIsActive($roleAssignment, $month['key']);
                            $value = $activeAssignment && $activeRole
                                ? ((float)$assignmentPercent * (float)$allocation / 100)
                                : null;
                            if ($value !== null) {
                                $totals[$month['key']] += $value;
                            }
                            $stateClass = '';
                            if ($rowIsIncomplete && $activeRole) {
                                $stateClass = ' orbit-cell-error';
                            } elseif ($value !== null && $offset === 2) {
                                $stateClass = ' orbit-cell-saved';
                            } elseif ($value !== null && $offset === 3) {
                                $stateClass = ' orbit-cell-saving';
                            }
                            ?>
                            <td class="orbit-month-col<?= h($stateClass) ?>">
                                <?php if ($isAction): ?>
                                    &nbsp;
                                <?php else: ?>
                                    <input class="orbit-cell-input" type="text" value="<?= h($value === null ? '' : $formatPercent($value)) ?>" aria-label="<?= h($employeeName . ' ' . $row['role'] . ' ' . $month['label']) ?>">
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                        <td>
                            <?php if ($isAction): ?>
                                <?= h(__('Action')) ?>
                            <?php elseif ($rowIsIncomplete): ?>
                                <span class="orbit-pill"><?= h(__('Erreur')) ?></span>
                            <?php else: ?>
                                <span class="orbit-pill"><?= h(__('Enregistré')) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endforeach; ?>
            <tr class="orbit-total-row">
                <td class="orbit-sticky-col orbit-col-employee"><?= h(__('Total')) ?></td>
                <td class="orbit-sticky-col-2 orbit-col-team"><?= h(__('Toutes équipes')) ?></td>
                <td class="orbit-sticky-col-3 orbit-col-role"><?= h(__('Tous rôles')) ?></td>
                <?php foreach ($months as $month): ?>
                    <td class="orbit-month-col"><?= h($formatPercent($totals[$month['key']])) ?></td>
                <?php endforeach; ?>
                <td><?= h(__('Recalculé')) ?></td>
            </tr>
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
document.querySelectorAll('.orbit-cell-input').forEach((input) => {
    input.addEventListener('change', () => {
        const cell = input.closest('td');
        if (!cell) {
            return;
        }

        cell.classList.remove('orbit-cell-error', 'orbit-cell-saved');
        cell.classList.add('orbit-cell-saving');

        window.setTimeout(() => {
            cell.classList.remove('orbit-cell-saving');
            if (input.value.trim() !== '' && Number.isNaN(Number(input.value.replace(',', '.')))) {
                cell.classList.add('orbit-cell-error');
                return;
            }
            cell.classList.add('orbit-cell-saved');
        }, 450);
    });
});
</script>
