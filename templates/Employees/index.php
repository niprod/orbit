<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\Employee> $employees
 * @var \App\Model\Entity\Employee $employee
 * @var \App\Model\Entity\EmployeeTeamAssignment $employeeTeamAssignment
 * @var \App\Model\Entity\EmployeeRoleAssignment $employeeRoleAssignment
 * @var \App\Model\Entity\Team $team
 * @var \App\Model\Entity\Role $role
 * @var array<int, string> $teamOptions
 * @var array<int, string> $roleOptions
 * @var array<int, string> $roleDepartments
 * @var array<int, array{key:string,label:string}> $months
 * @var array<string, array> $employeeDiagnostics
 * @var array<int, array{id:int,label:string,roles:array}> $manageableRoleHierarchy
 * @var array<string, array{id:int,label:string,canAddDirectTeam:bool,directTeams:array,services:array}> $manageableTeamHierarchy
 * @var bool $canManageDepartment
 */

$formatPercent = static function ($value): string {
    if ($value === null || $value === '') {
        return '';
    }

    $formatted = rtrim(rtrim(number_format((float)$value, 1, ',', ' '), '0'), ',');

    return $formatted === '0' ? '' : $formatted;
};

$formatEtp = static function ($value): string {
    if ($value === null || $value === '') {
        return '';
    }

    $formatted = rtrim(rtrim(number_format((float)$value / 100, 2, ',', ' '), '0'), ',');

    return $formatted === '0' ? '' : $formatted;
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

$currentMonthKey = $currentMonthKey ?? (date('Y-m'));
$firstMonth = $currentMonthKey;
$employeeDiagnostics = $employeeDiagnostics ?? [
    'employeeMonths' => [],
    'assignmentMonths' => [],
    'employeeSummary' => [],
];
$globalTotals = $emptyMonthTotals();
$teamTotals = [];
$roleTotals = [];
$teamRoleTotals = [];

$diagnosticMessage = static function (?array $diagnostic): ?string {
    if ($diagnostic === null || empty($diagnostic['message'])) {
        return null;
    }

    return (string)$diagnostic['message'];
};

$allManagedTeams = [];
foreach ($manageableTeamHierarchy ?? [] as $departmentBucket) {
    foreach ($departmentBucket['directTeams'] as $managedTeam) {
        $allManagedTeams[(int)$managedTeam->id] = $managedTeam;
    }
    foreach ($departmentBucket['services'] as $serviceBucket) {
        foreach ($serviceBucket['teams'] as $managedTeam) {
            $allManagedTeams[(int)$managedTeam->id] = $managedTeam;
        }
    }
}
$allManagedRoles = [];
foreach ($manageableRoleHierarchy ?? [] as $departmentBucket) {
    foreach ($departmentBucket['roles'] as $managedRole) {
        $allManagedRoles[(int)$managedRole->id] = $managedRole;
    }
}
$monthGroups = [];
foreach ($months as $month) {
    $monthGroups[$month['year']]['months'][] = $month;
}
$gridYearsBefore = $gridYearsBefore ?? 1;
$gridYearsAfter = $gridYearsAfter ?? 2;
$gridShellBeforeUrl = $this->Url->build([
    'controller' => 'Employees',
    'action' => 'index',
    '?' => [
        'grid_years_before' => $gridYearsBefore + 1,
        'grid_years_after' => $gridYearsAfter,
    ],
]);
$gridShellAfterUrl = $this->Url->build([
    'controller' => 'Employees',
    'action' => 'index',
    '?' => [
        'grid_years_before' => $gridYearsBefore,
        'grid_years_after' => $gridYearsAfter + 1,
    ],
]);
$modalReturnUrl = function (string $modalId): string {
    return $this->Url->build([
        'controller' => 'Employees',
        'action' => 'index',
        '?' => ['open_modal' => $modalId],
    ]);
};
?>
<div class="orbit-page-header">
    <div class="orbit-page-title">
        <h1><?= h(__('Ressources')) ?></h1>
        <p><?= h(__('Affectations mensuelles par équipe et rôle.')) ?></p>
    </div>
    <div class="orbit-status-row">
        <span class="orbit-pill"><?= h(__('2026')) ?></span>
        <span class="orbit-pill"><?= h(__('Affectations')) ?></span>
        <span class="orbit-pill"><?= h(__('Erreur serveur visible')) ?></span>
    </div>
</div>

<?php if ($canManageDepartment) : ?>
<div id="orbit-resource-modal" class="orbit-modal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="orbit-resource-modal-title">
    <button class="orbit-modal-backdrop" type="button" data-modal-close aria-label="<?= h(__('Fermer')) ?>"></button>
    <div class="orbit-modal-dialog">
        <div class="orbit-modal-header">
            <h2 id="orbit-resource-modal-title"><?= h(__('Ajouter une ressource')) ?></h2>
            <button class="orbit-modal-close" type="button" data-modal-close aria-label="<?= h(__('Fermer')) ?>">x</button>
        </div>
        <?= $this->Form->create($employee, ['url' => ['controller' => 'Employees', 'action' => 'add'], 'class' => 'orbit-modal-form']) ?>
        <?= $this->Form->hidden('return_url', ['value' => $this->request->getRequestTarget()]) ?>
        <div class="orbit-modal-body">
            <?= $this->Form->control('first_name', ['label' => __('Prénom')]) ?>
            <?= $this->Form->control('last_name', ['label' => __('Nom')]) ?>
            <?= $this->Form->control('start_date', ['label' => __('Date de début'), 'empty' => true]) ?>
        </div>
        <div class="orbit-modal-footer">
            <button class="button button-outline" type="button" data-modal-close><?= h(__('Annuler')) ?></button>
            <?= $this->Form->button(__('Créer la ressource'), ['class' => 'orbit-command orbit-command-primary']) ?>
        </div>
        <?= $this->Form->end() ?>
    </div>
</div>

<div id="orbit-roles-modal" class="orbit-modal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="orbit-roles-modal-title">
    <button class="orbit-modal-backdrop" type="button" data-modal-close aria-label="<?= h(__('Fermer')) ?>"></button>
    <div class="orbit-modal-dialog orbit-modal-dialog-wide">
        <div class="orbit-modal-header">
            <h2 id="orbit-roles-modal-title"><?= h(__('Gérer les rôles')) ?></h2>
            <button class="orbit-modal-close" type="button" data-modal-close aria-label="<?= h(__('Fermer')) ?>">x</button>
        </div>
        <div class="orbit-team-manager">
            <?php if (($manageableRoleHierarchy ?? []) === []) : ?>
                <p class="orbit-empty-state"><?= h(__('Aucun département en gestion pour l’utilisateur courant.')) ?></p>
            <?php else : ?>
                <div class="orbit-team-tree">
                    <?php foreach ($manageableRoleHierarchy as $departmentBucket) : ?>
                        <section class="orbit-team-department">
                            <div class="orbit-team-tree-row orbit-team-tree-row-department">
                                <h3><?= h(__('Département - {0}', $departmentBucket['label'])) ?></h3>
                                <button class="orbit-command" type="button" data-modal-open="orbit-role-add-department-<?= h((string)$departmentBucket['id']) ?>"><span class="orbit-command-icon">+</span><span><?= h(__('Ajouter un rôle')) ?></span></button>
                            </div>
                            <?php foreach ($departmentBucket['roles'] as $managedRole) : ?>
                                <div class="orbit-team-tree-row orbit-team-tree-row-team">
                                    <span><?= h($managedRole->name) ?></span>
                                    <div class="orbit-team-actions">
                                        <button class="orbit-command" type="button" data-modal-open="orbit-role-edit-<?= h((string)$managedRole->id) ?>"><span class="orbit-command-icon">M</span><span><?= h(__('Modifier')) ?></span></button>
                                        <?= $this->Form->postLink(
                                            '<span class="orbit-command-icon">-</span><span>' . h(__('Supprimer')) . '</span>',
                                            ['controller' => 'Roles', 'action' => 'delete', $managedRole->id],
                                            [
                                                'class' => 'orbit-command orbit-command-secondary',
                                                'escape' => false,
                                                'confirm' => __('Supprimer le rôle {0} ?', $managedRole->name),
                                                'data' => ['return_url' => $modalReturnUrl('orbit-roles-modal')],
                                            ],
                                        ) ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </section>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <div class="orbit-modal-footer">
            <button class="button button-outline" type="button" data-modal-close><?= h(__('Fermer')) ?></button>
        </div>
    </div>
</div>

<div id="orbit-role-add-modal" class="orbit-modal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="orbit-role-add-modal-title">
    <button class="orbit-modal-backdrop" type="button" data-modal-close aria-label="<?= h(__('Fermer')) ?>"></button>
    <div class="orbit-modal-dialog">
        <div class="orbit-modal-header">
            <h2 id="orbit-role-add-modal-title"><?= h(__('Créer un rôle')) ?></h2>
            <button class="orbit-modal-close" type="button" data-modal-close aria-label="<?= h(__('Fermer')) ?>">x</button>
        </div>
        <?= $this->Form->create($role, ['url' => ['controller' => 'Roles', 'action' => 'add'], 'class' => 'orbit-modal-form']) ?>
        <?= $this->Form->hidden('return_url', ['value' => $modalReturnUrl('orbit-resource-modal')]) ?>
        <div class="orbit-modal-body">
            <?= $this->Form->control('department_id', ['label' => __('Département'), 'options' => $roleDepartments ?? [], 'empty' => __('Choisir un département')]) ?>
            <?= $this->Form->control('name', ['label' => __('Nom du rôle')]) ?>
        </div>
        <div class="orbit-modal-footer">
            <button class="button button-outline" type="button" data-modal-close><?= h(__('Annuler')) ?></button>
            <?= $this->Form->button(__('Créer le rôle'), ['class' => 'orbit-command orbit-command-primary']) ?>
        </div>
        <?= $this->Form->end() ?>
    </div>
</div>

    <?php foreach ($manageableRoleHierarchy ?? [] as $departmentBucket) : ?>
    <div id="orbit-role-add-department-<?= h((string)$departmentBucket['id']) ?>" class="orbit-modal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="orbit-role-add-department-<?= h((string)$departmentBucket['id']) ?>-title">
        <button class="orbit-modal-backdrop" type="button" data-modal-close aria-label="<?= h(__('Fermer')) ?>"></button>
        <div class="orbit-modal-dialog">
            <div class="orbit-modal-header">
                <h2 id="orbit-role-add-department-<?= h((string)$departmentBucket['id']) ?>-title"><?= h(__('Ajouter un rôle')) ?></h2>
                <button class="orbit-modal-close" type="button" data-modal-close aria-label="<?= h(__('Fermer')) ?>">x</button>
            </div>
                <?= $this->Form->create($role, ['url' => ['controller' => 'Roles', 'action' => 'add'], 'class' => 'orbit-modal-form']) ?>
                <?= $this->Form->hidden('return_url', ['value' => $modalReturnUrl('orbit-roles-modal')]) ?>
                <?= $this->Form->hidden('department_id', ['value' => $departmentBucket['id']]) ?>
            <div class="orbit-modal-body orbit-modal-body-single">
                <div class="orbit-form-context"><?= h(__('Département - {0}', $departmentBucket['label'])) ?></div>
                    <?= $this->Form->control('name', ['label' => __('Nom du rôle')]) ?>
            </div>
            <div class="orbit-modal-footer">
                <button class="button button-outline" type="button" data-modal-close><?= h(__('Annuler')) ?></button>
                    <?= $this->Form->button(__('Créer le rôle'), ['class' => 'orbit-command orbit-command-primary']) ?>
            </div>
                <?= $this->Form->end() ?>
        </div>
    </div>
    <?php endforeach; ?>

    <?php foreach ($allManagedRoles as $managedRole) : ?>
    <div id="orbit-role-edit-<?= h((string)$managedRole->id) ?>" class="orbit-modal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="orbit-role-edit-<?= h((string)$managedRole->id) ?>-title">
        <button class="orbit-modal-backdrop" type="button" data-modal-close aria-label="<?= h(__('Fermer')) ?>"></button>
        <div class="orbit-modal-dialog">
            <div class="orbit-modal-header">
                <h2 id="orbit-role-edit-<?= h((string)$managedRole->id) ?>-title"><?= h(__('Modifier un rôle')) ?></h2>
                <button class="orbit-modal-close" type="button" data-modal-close aria-label="<?= h(__('Fermer')) ?>">x</button>
            </div>
                <?= $this->Form->create($managedRole, ['url' => ['controller' => 'Roles', 'action' => 'edit', $managedRole->id], 'class' => 'orbit-modal-form']) ?>
                <?= $this->Form->hidden('return_url', ['value' => $modalReturnUrl('orbit-roles-modal')]) ?>
                <?= $this->Form->hidden('department_id', ['value' => $managedRole->department_id]) ?>
            <div class="orbit-modal-body orbit-modal-body-single">
                    <?= $this->Form->control('name', ['label' => __('Nom du rôle')]) ?>
            </div>
            <div class="orbit-modal-footer">
                <button class="button button-outline" type="button" data-modal-close><?= h(__('Annuler')) ?></button>
                    <?= $this->Form->button(__('Enregistrer'), ['class' => 'orbit-command orbit-command-primary']) ?>
            </div>
                <?= $this->Form->end() ?>
        </div>
    </div>
    <?php endforeach; ?>

<div id="orbit-teams-modal" class="orbit-modal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="orbit-teams-modal-title">
    <button class="orbit-modal-backdrop" type="button" data-modal-close aria-label="<?= h(__('Fermer')) ?>"></button>
    <div class="orbit-modal-dialog orbit-modal-dialog-wide">
        <div class="orbit-modal-header">
            <h2 id="orbit-teams-modal-title"><?= h(__('Gérer les équipes')) ?></h2>
            <button class="orbit-modal-close" type="button" data-modal-close aria-label="<?= h(__('Fermer')) ?>">x</button>
        </div>
        <div class="orbit-team-manager">
            <?php if (($manageableTeamHierarchy ?? []) === []) : ?>
                <p class="orbit-empty-state"><?= h(__('Aucune équipe en gestion pour l’utilisateur courant.')) ?></p>
            <?php else : ?>
                <div class="orbit-team-tree">
                    <?php foreach ($manageableTeamHierarchy as $departmentBucket) : ?>
                        <section class="orbit-team-department">
                            <div class="orbit-team-tree-row orbit-team-tree-row-department">
                                <h3><?= h(__('Département - {0}', $departmentBucket['label'])) ?></h3>
                                <?php if ($departmentBucket['canAddDirectTeam']) : ?>
                                    <button class="orbit-command" type="button" data-modal-open="orbit-team-add-department-<?= h((string)$departmentBucket['id']) ?>"><span class="orbit-command-icon">+</span><span><?= h(__('Ajouter une équipe')) ?></span></button>
                                <?php endif; ?>
                            </div>
                            <?php foreach ($departmentBucket['directTeams'] as $managedTeam) : ?>
                                <div class="orbit-team-tree-row orbit-team-tree-row-team">
                                    <span><?= h($managedTeam->name) ?></span>
                                    <div class="orbit-team-actions">
                                        <button class="orbit-command" type="button" data-modal-open="orbit-team-edit-<?= h((string)$managedTeam->id) ?>"><span class="orbit-command-icon">M</span><span><?= h(__('Modifier')) ?></span></button>
                                        <?= $this->Form->postLink(
                                            '<span class="orbit-command-icon">-</span><span>' . h(__('Supprimer')) . '</span>',
                                            ['controller' => 'Teams', 'action' => 'delete', $managedTeam->id],
                                            [
                                                'class' => 'orbit-command orbit-command-secondary',
                                                'escape' => false,
                                                'confirm' => __('Supprimer l’équipe {0} ?', $managedTeam->name),
                                                'data' => ['return_url' => $modalReturnUrl('orbit-teams-modal')],
                                            ],
                                        ) ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            <?php foreach ($departmentBucket['services'] as $serviceBucket) : ?>
                                <div class="orbit-team-tree-row orbit-team-tree-row-service">
                                    <h4><?= h(__('Service {0}', $serviceBucket['label'])) ?></h4>
                                    <button class="orbit-command" type="button" data-modal-open="orbit-team-add-service-<?= h((string)$serviceBucket['id']) ?>"><span class="orbit-command-icon">+</span><span><?= h(__('Ajouter une équipe')) ?></span></button>
                                </div>
                                <?php foreach ($serviceBucket['teams'] as $managedTeam) : ?>
                                    <div class="orbit-team-tree-row orbit-team-tree-row-team">
                                        <span><?= h($managedTeam->name) ?></span>
                                        <div class="orbit-team-actions">
                                            <button class="orbit-command" type="button" data-modal-open="orbit-team-edit-<?= h((string)$managedTeam->id) ?>"><span class="orbit-command-icon">M</span><span><?= h(__('Modifier')) ?></span></button>
                                            <?= $this->Form->postLink(
                                                '<span class="orbit-command-icon">-</span><span>' . h(__('Supprimer')) . '</span>',
                                                ['controller' => 'Teams', 'action' => 'delete', $managedTeam->id],
                                                [
                                                    'class' => 'orbit-command orbit-command-secondary',
                                                    'escape' => false,
                                                    'confirm' => __('Supprimer l’équipe {0} ?', $managedTeam->name),
                                                    'data' => ['return_url' => $modalReturnUrl('orbit-teams-modal')],
                                                ],
                                            ) ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                        </section>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <div class="orbit-modal-footer">
            <button class="button button-outline" type="button" data-modal-close><?= h(__('Fermer')) ?></button>
        </div>
    </div>
</div>

    <?php foreach ($manageableTeamHierarchy ?? [] as $departmentBucket) : ?>
        <?php if ($departmentBucket['canAddDirectTeam']) : ?>
        <div id="orbit-team-add-department-<?= h((string)$departmentBucket['id']) ?>" class="orbit-modal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="orbit-team-add-department-<?= h((string)$departmentBucket['id']) ?>-title">
            <button class="orbit-modal-backdrop" type="button" data-modal-close aria-label="<?= h(__('Fermer')) ?>"></button>
            <div class="orbit-modal-dialog">
                <div class="orbit-modal-header">
                    <h2 id="orbit-team-add-department-<?= h((string)$departmentBucket['id']) ?>-title"><?= h(__('Ajouter une équipe')) ?></h2>
                    <button class="orbit-modal-close" type="button" data-modal-close aria-label="<?= h(__('Fermer')) ?>">x</button>
                </div>
                <?= $this->Form->create($team, ['url' => ['controller' => 'Teams', 'action' => 'add'], 'class' => 'orbit-modal-form']) ?>
                <?= $this->Form->hidden('return_url', ['value' => $modalReturnUrl('orbit-teams-modal')]) ?>
                <?= $this->Form->hidden('department_id', ['value' => $departmentBucket['id']]) ?>
                <div class="orbit-modal-body orbit-modal-body-single">
                    <div class="orbit-form-context"><?= h(__('Département - {0}', $departmentBucket['label'])) ?></div>
                    <?= $this->Form->control('name', ['label' => __('Nom de l’équipe')]) ?>
                </div>
                <div class="orbit-modal-footer">
                    <button class="button button-outline" type="button" data-modal-close><?= h(__('Annuler')) ?></button>
                    <?= $this->Form->button(__('Créer l’équipe'), ['class' => 'orbit-command orbit-command-primary']) ?>
                </div>
                <?= $this->Form->end() ?>
            </div>
        </div>
        <?php endif; ?>
        <?php foreach ($departmentBucket['services'] as $serviceBucket) : ?>
        <div id="orbit-team-add-service-<?= h((string)$serviceBucket['id']) ?>" class="orbit-modal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="orbit-team-add-service-<?= h((string)$serviceBucket['id']) ?>-title">
            <button class="orbit-modal-backdrop" type="button" data-modal-close aria-label="<?= h(__('Fermer')) ?>"></button>
            <div class="orbit-modal-dialog">
                <div class="orbit-modal-header">
                    <h2 id="orbit-team-add-service-<?= h((string)$serviceBucket['id']) ?>-title"><?= h(__('Ajouter une équipe')) ?></h2>
                    <button class="orbit-modal-close" type="button" data-modal-close aria-label="<?= h(__('Fermer')) ?>">x</button>
                </div>
                <?= $this->Form->create($team, ['url' => ['controller' => 'Teams', 'action' => 'add'], 'class' => 'orbit-modal-form']) ?>
                <?= $this->Form->hidden('return_url', ['value' => $modalReturnUrl('orbit-teams-modal')]) ?>
                <?= $this->Form->hidden('service_id', ['value' => $serviceBucket['id']]) ?>
                <div class="orbit-modal-body orbit-modal-body-single">
                    <div class="orbit-form-context"><?= h(__('Service {0}', $serviceBucket['label'])) ?></div>
                    <?= $this->Form->control('name', ['label' => __('Nom de l’équipe')]) ?>
                </div>
                <div class="orbit-modal-footer">
                    <button class="button button-outline" type="button" data-modal-close><?= h(__('Annuler')) ?></button>
                    <?= $this->Form->button(__('Créer l’équipe'), ['class' => 'orbit-command orbit-command-primary']) ?>
                </div>
                <?= $this->Form->end() ?>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endforeach; ?>

    <?php foreach ($allManagedTeams as $managedTeam) : ?>
    <div id="orbit-team-edit-<?= h((string)$managedTeam->id) ?>" class="orbit-modal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="orbit-team-edit-<?= h((string)$managedTeam->id) ?>-title">
        <button class="orbit-modal-backdrop" type="button" data-modal-close aria-label="<?= h(__('Fermer')) ?>"></button>
        <div class="orbit-modal-dialog">
            <div class="orbit-modal-header">
                <h2 id="orbit-team-edit-<?= h((string)$managedTeam->id) ?>-title"><?= h(__('Modifier une équipe')) ?></h2>
                <button class="orbit-modal-close" type="button" data-modal-close aria-label="<?= h(__('Fermer')) ?>">x</button>
            </div>
                <?= $this->Form->create($managedTeam, ['url' => ['controller' => 'Teams', 'action' => 'edit', $managedTeam->id], 'class' => 'orbit-modal-form']) ?>
                <?= $this->Form->hidden('return_url', ['value' => $modalReturnUrl('orbit-teams-modal')]) ?>
                <?= $this->Form->hidden('department_id', ['value' => $managedTeam->department_id]) ?>
                <?= $this->Form->hidden('service_id', ['value' => $managedTeam->service_id]) ?>
            <div class="orbit-modal-body orbit-modal-body-single">
                    <?= $this->Form->control('name', ['label' => __('Nom de l’équipe')]) ?>
            </div>
            <div class="orbit-modal-footer">
                <button class="button button-outline" type="button" data-modal-close><?= h(__('Annuler')) ?></button>
                    <?= $this->Form->button(__('Enregistrer'), ['class' => 'orbit-command orbit-command-primary']) ?>
            </div>
                <?= $this->Form->end() ?>
        </div>
    </div>
    <?php endforeach; ?>
<?php endif; ?>

<div id="orbit-employee-archive-modal" class="orbit-modal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="orbit-employee-archive-modal-title">
    <button class="orbit-modal-backdrop" type="button" data-modal-close aria-label="<?= h(__('Fermer')) ?>"></button>
    <div class="orbit-modal-dialog">
        <div class="orbit-modal-header">
            <h2 id="orbit-employee-archive-modal-title"><?= h(__('Archiver un salarié')) ?></h2>
            <button class="orbit-modal-close" type="button" data-modal-close aria-label="<?= h(__('Fermer')) ?>">x</button>
        </div>
        <?= $this->Form->create(null, ['url' => ['controller' => 'Employees', 'action' => 'archive', 0], 'id' => 'orbit-employee-archive-form', 'class' => 'orbit-modal-form']) ?>
        <div class="orbit-modal-body orbit-modal-body-single">
            <div class="orbit-form-context" data-employee-archive-name></div>
            <?= $this->Form->control('archive_date', ['label' => __('Date d’archive'), 'type' => 'date', 'value' => date('Y-m-d')]) ?>
        </div>
        <div class="orbit-modal-footer">
            <button class="button button-outline" type="button" data-modal-close><?= h(__('Annuler')) ?></button>
            <?= $this->Form->button(__('Archiver'), ['class' => 'orbit-command orbit-command-primary']) ?>
        </div>
        <?= $this->Form->end() ?>
    </div>
</div>

<?php foreach ($employees as $modalEmployee) : ?>
    <?php
    $modalEmployeeName = trim($modalEmployee->first_name . ' ' . $modalEmployee->last_name);
    $modalEmployeeLabel = $modalEmployeeName !== '' ? $modalEmployeeName : __('Sans nom');
    ?>
    <div id="orbit-employee-team-add-<?= h((string)$modalEmployee->id) ?>" class="orbit-modal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="orbit-employee-team-add-<?= h((string)$modalEmployee->id) ?>-title">
        <button class="orbit-modal-backdrop" type="button" data-modal-close aria-label="<?= h(__('Fermer')) ?>"></button>
        <div class="orbit-modal-dialog">
            <div class="orbit-modal-header">
                <h2 id="orbit-employee-team-add-<?= h((string)$modalEmployee->id) ?>-title"><?= h(__('Ajouter à une équipe')) ?></h2>
                <button class="orbit-modal-close" type="button" data-modal-close aria-label="<?= h(__('Fermer')) ?>">x</button>
            </div>
            <?= $this->Form->create($employeeTeamAssignment, ['url' => ['controller' => 'Employees', 'action' => 'addTeamAssignment'], 'class' => 'orbit-modal-form']) ?>
            <?= $this->Form->hidden('employee_id', ['value' => $modalEmployee->id]) ?>
            <div class="orbit-modal-body orbit-modal-body-single">
                <div class="orbit-form-context"><?= h($modalEmployeeLabel) ?></div>
                <?= $this->Form->control('team_id', ['label' => __('Équipe'), 'options' => $teamOptions ?? [], 'empty' => __('Choisir une équipe')]) ?>
                <?= $this->Form->control('start_month', ['label' => __('Mois de début'), 'value' => $firstMonth, 'placeholder' => __('AAAA-MM')]) ?>
            </div>
            <div class="orbit-modal-footer">
                <button class="button button-outline" type="button" data-modal-close><?= h(__('Annuler')) ?></button>
                <?= $this->Form->button(__('Ajouter'), ['class' => 'orbit-command orbit-command-primary']) ?>
            </div>
            <?= $this->Form->end() ?>
        </div>
    </div>
    <?php foreach (($modalEmployee->employee_team_assignments ?? []) as $assignmentModal) : ?>
        <div id="orbit-employee-role-add-<?= h((string)$assignmentModal->id) ?>" class="orbit-modal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="orbit-employee-role-add-<?= h((string)$assignmentModal->id) ?>-title">
            <button class="orbit-modal-backdrop" type="button" data-modal-close aria-label="<?= h(__('Fermer')) ?>"></button>
            <div class="orbit-modal-dialog">
                <div class="orbit-modal-header">
                    <h2 id="orbit-employee-role-add-<?= h((string)$assignmentModal->id) ?>-title"><?= h(__('Ajouter un rôle')) ?></h2>
                    <button class="orbit-modal-close" type="button" data-modal-close aria-label="<?= h(__('Fermer')) ?>">x</button>
                </div>
                <?= $this->Form->create($employeeRoleAssignment, ['url' => ['controller' => 'Employees', 'action' => 'addRoleAssignment'], 'class' => 'orbit-modal-form']) ?>
                <?= $this->Form->hidden('employee_team_assignment_id', ['value' => $assignmentModal->id]) ?>
                <div class="orbit-modal-body orbit-modal-body-single">
                    <div class="orbit-form-context"><?= h($modalEmployeeLabel . ' - ' . ($assignmentModal->team->name ?? __('Équipe inconnue'))) ?></div>
                    <?= $this->Form->control('role_id', ['label' => __('Rôle'), 'options' => $roleOptions ?? [], 'empty' => __('Choisir un rôle')]) ?>
                    <?= $this->Form->control('start_month', ['label' => __('Mois de début'), 'value' => $firstMonth, 'placeholder' => __('AAAA-MM')]) ?>
                </div>
                <div class="orbit-modal-footer">
                    <button class="button button-outline" type="button" data-modal-close><?= h(__('Annuler')) ?></button>
                    <?= $this->Form->button(__('Ajouter'), ['class' => 'orbit-command orbit-command-primary']) ?>
                </div>
                <?= $this->Form->end() ?>
            </div>
        </div>
    <?php endforeach; ?>
<?php endforeach; ?>

<div class="orbit-grid-shell" data-grid-shell data-grid-current-month="<?= h($currentMonthKey) ?>" data-grid-years-before="<?= h((string)$gridYearsBefore) ?>" data-grid-years-after="<?= h((string)$gridYearsAfter) ?>" data-grid-prev-url="<?= h(htmlspecialchars_decode($gridShellBeforeUrl, ENT_QUOTES)) ?>" data-grid-next-url="<?= h(htmlspecialchars_decode($gridShellAfterUrl, ENT_QUOTES)) ?>">
    <table class="orbit-grid" data-orbit-employee-grid>
        <thead>
            <tr>
                <th class="orbit-sticky-col orbit-col-employee orbit-year-sticky-spacer"></th>
                <th class="orbit-sticky-col-2 orbit-col-team orbit-year-sticky-spacer"></th>
                <th class="orbit-sticky-col-3 orbit-col-role orbit-year-sticky-spacer"></th>
                <th class="orbit-year-control-col" rowspan="2">
                    <button class="orbit-year-control-button" type="button" data-grid-shift="previous" aria-label="<?= h(__('Année précédente')) ?>">
                        <span class="orbit-command-icon">←</span>
                        <span><?= h(__('Année précédente')) ?></span>
                    </button>
                </th>
                <?php foreach ($monthGroups as $year => $yearGroup) : ?>
                    <th class="orbit-year-col" colspan="<?= h((string)count($yearGroup['months'])) ?>"><?= h($year) ?></th>
                <?php endforeach; ?>
                <th class="orbit-year-control-col" rowspan="2">
                    <button class="orbit-year-control-button" type="button" data-grid-shift="next" aria-label="<?= h(__('Année suivante')) ?>">
                        <span class="orbit-command-icon">→</span>
                        <span><?= h(__('Année suivante')) ?></span>
                    </button>
                </th>
                <th class="orbit-year-status-spacer"></th>
            </tr>
            <tr>
                <th class="orbit-sticky-col orbit-col-employee"><?= h(__('Nom de la ressource')) ?></th>
                <th class="orbit-sticky-col-2 orbit-col-team"><?= h(__('Équipe')) ?></th>
                <th class="orbit-sticky-col-3 orbit-col-role"><?= h(__('Rôle')) ?></th>
                <?php foreach ($months as $month) : ?>
                    <th class="orbit-month-col orbit-month-header-cell" data-month-column="<?= h($month['key']) ?>"><?= h($month['shortLabel']) ?></th>
                <?php endforeach; ?>
                <th><?= h(__('État')) ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($employees as $employee) : ?>
                <?php
                $assignments = $employee->employee_team_assignments ?? [];
                $rows = [];
                foreach ($assignments as $assignment) {
                    $teamName = $assignment->team->name ?? __('Équipe inconnue');
                    $roleAssignments = $assignment->employee_role_assignments ?? [];
                    $groupedRoleAssignments = [];
                    foreach ($roleAssignments as $roleAssignment) {
                        $roleId = (int)$roleAssignment->role_id;
                        if (!isset($groupedRoleAssignments[$roleId])) {
                            $groupedRoleAssignments[$roleId] = [
                                'team' => $teamName,
                                'roleId' => $roleId,
                                'role' => $roleAssignment->role->name ?? __('Rôle inconnu'),
                                'assignment' => $assignment,
                                'roleAssignments' => [],
                            ];
                        }
                        $groupedRoleAssignments[$roleId]['roleAssignments'][] = $roleAssignment;
                    }

                    foreach ($groupedRoleAssignments as &$group) {
                        usort($group['roleAssignments'], static function ($left, $right): int {
                            return [$left->start_month, $left->end_month ?? '', $left->id] <=> [$right->start_month, $right->end_month ?? '', $right->id];
                        });
                        $group['primaryRoleAssignment'] = $group['roleAssignments'][0] ?? null;
                    }
                    unset($group);
                    uasort($groupedRoleAssignments, static function (array $left, array $right): int {
                        return strcmp($left['role'], $right['role']);
                    });

                    if ($groupedRoleAssignments === []) {
                        $rows[] = [
                            'team' => $teamName,
                            'role' => '',
                            'roleId' => null,
                            'assignment' => $assignment,
                            'roleAssignments' => [],
                            'primaryRoleAssignment' => null,
                            'isAction' => false,
                            'actionType' => null,
                        ];
                        continue;
                    }

                    foreach ($groupedRoleAssignments as $group) {
                        $rows[] = $group + [
                            'isAction' => false,
                            'actionType' => null,
                        ];
                    }
                }

                if ($rows === []) {
                    $rows[] = [
                        'team' => '',
                        'role' => '',
                        'roleId' => null,
                        'assignment' => null,
                        'roleAssignments' => [],
                        'primaryRoleAssignment' => null,
                        'isAction' => false,
                        'actionType' => null,
                    ];
                }

                $rowspan = count($rows);
                $employeeName = trim($employee->first_name . ' ' . $employee->last_name);
                $employeeLabel = $employeeName !== '' ? $employeeName : __('Sans nom');
                $defaultAssignment = null;
                $defaultTeamName = '';
                foreach ($rows as $candidateRow) {
                    if (($candidateRow['assignment'] ?? null) !== null) {
                        $defaultAssignment = $candidateRow['assignment'];
                        $defaultTeamName = (string)($candidateRow['team'] ?? '');
                        break;
                    }
                }
                ?>
                <?php foreach ($rows as $index => $row) : ?>
                    <?php
                    $assignment = $row['assignment'];
                    $roleAssignments = $row['roleAssignments'] ?? [];
                    $roleAssignment = $row['primaryRoleAssignment'] ?? null;
                    $isAction = $row['isAction'];
                    $teamName = (string)$row['team'];
                    $roleName = (string)$row['role'];
                    $roleId = $row['roleId'] ?? null;
                    $rowDiagnosticMessages = [];
                    foreach ($months as $rowMonth) {
                        if ($assignment === null || !$monthIsActive($assignment, $rowMonth['key'])) {
                            continue;
                        }

                        $activeRowRoleAssignment = null;
                        foreach ($roleAssignments as $candidateRoleAssignment) {
                            if ($monthIsActive($candidateRoleAssignment, $rowMonth['key'])) {
                                $activeRowRoleAssignment = $candidateRoleAssignment;
                                break;
                            }
                        }

                        if ($activeRowRoleAssignment === null) {
                            continue;
                        }

                        $employeeMonthDiagnostic = $employeeDiagnostics['employeeMonths'][(string)$employee->id][$rowMonth['key']] ?? null;
                        $employeeMessage = $diagnosticMessage($employeeMonthDiagnostic);
                        if ($employeeMessage !== null) {
                            $rowDiagnosticMessages[] = $employeeMessage;
                        }
                    }
                    $rowDiagnosticMessages = array_values(array_unique($rowDiagnosticMessages));
                    ?>
                    <tr
                        class="<?= $isAction ? 'orbit-action-row' : '' ?>"
                        data-employee-row
                        data-employee-id="<?= h((string)$employee->id) ?>"
                        data-employee-name="<?= h($employeeLabel) ?>"
                        data-employee-team-assignment-id="<?= h($assignment !== null ? (string)$assignment->id : '') ?>"
                        data-employee-team-name="<?= h($assignment !== null ? $teamName : '') ?>"
                        data-delete-team-url="<?= h($canManageDepartment && $assignment !== null ? $this->Url->build(['controller' => 'Employees', 'action' => 'deleteTeamAssignment', $assignment->id]) : '') ?>"
                        data-delete-team-message="<?= h($canManageDepartment && $assignment !== null ? __('Supprimer l’affectation équipe {0} de {1} ? Les rôles liés à cette affectation seront aussi supprimés.', $teamName, $employeeLabel) : '') ?>"
                        data-role-id="<?= h($roleId !== null ? (string)$roleId : '') ?>"
                        data-role-assignment-id="<?= h($roleAssignment !== null ? (string)$roleAssignment->id : '') ?>"
                        data-role-name="<?= h($roleName) ?>"
                        data-delete-role-url="<?= h($canManageDepartment && $assignment !== null && $roleId !== null && $roleAssignment !== null ? $this->Url->build(['controller' => 'Employees', 'action' => 'deleteRoleAssignment', $roleAssignment->id]) : '') ?>"
                        data-delete-role-message="<?= h($canManageDepartment && $assignment !== null && $roleId !== null ? __('Supprimer le rôle {0} de {1} dans l’équipe {2} ?', $roleName, $employeeLabel, $teamName) : '') ?>"
                    >
                        <?php if ($index === 0) : ?>
                            <td
                                class="orbit-sticky-col orbit-col-employee orbit-employee-cell"
                                rowspan="<?= h((string)$rowspan) ?>"
                                data-selection-target="resource"
                                data-employee-id="<?= h((string)$employee->id) ?>"
                                data-employee-name="<?= h($employeeLabel) ?>"
                                data-employee-team-assignment-id="<?= h($defaultAssignment !== null ? (string)$defaultAssignment->id : '') ?>"
                                data-employee-team-name="<?= h($defaultAssignment !== null ? $defaultTeamName : '') ?>"
                                tabindex="0"
                            >
                                <span class="orbit-employee-name"><?= h($employeeLabel) ?></span>
                                <span class="orbit-employee-meta"><?= h($employee->email) ?></span>
                                <?php foreach (($employeeDiagnostics['employeeSummary'][(string)$employee->id] ?? []) as $summaryMessage) : ?>
                                    <span class="orbit-cell-note" data-employee-diagnostic-summary><?= h($summaryMessage) ?></span>
                                <?php endforeach; ?>
                            </td>
                        <?php endif; ?>
                        <td
                            class="orbit-sticky-col-2 orbit-col-team orbit-selectable-cell"
                            data-selection-target="team"
                            data-employee-id="<?= h((string)$employee->id) ?>"
                            data-employee-name="<?= h($employeeLabel) ?>"
                            data-employee-team-assignment-id="<?= h($assignment !== null ? (string)$assignment->id : '') ?>"
                            data-employee-team-name="<?= h($assignment !== null ? $teamName : '') ?>"
                            data-delete-team-url="<?= h($canManageDepartment && $assignment !== null ? $this->Url->build(['controller' => 'Employees', 'action' => 'deleteTeamAssignment', $assignment->id]) : '') ?>"
                            data-delete-team-message="<?= h($canManageDepartment && $assignment !== null ? __('Supprimer l’affectation équipe {0} de {1} ? Les rôles liés à cette affectation seront aussi supprimés.', $teamName, $employeeLabel) : '') ?>"
                            tabindex="0"
                        >
                            <?= h($teamName) ?>
                        </td>
                        <td
                            class="orbit-sticky-col-3 orbit-col-role orbit-selectable-cell"
                            data-selection-target="role"
                            data-employee-id="<?= h((string)$employee->id) ?>"
                            data-employee-name="<?= h($employeeLabel) ?>"
                            data-employee-team-assignment-id="<?= h($assignment !== null ? (string)$assignment->id : '') ?>"
                            data-employee-team-name="<?= h($assignment !== null ? $teamName : '') ?>"
                            data-role-id="<?= h($roleId !== null ? (string)$roleId : '') ?>"
                            data-role-assignment-id="<?= h($roleAssignment !== null ? (string)$roleAssignment->id : '') ?>"
                            data-role-name="<?= h($roleName) ?>"
                            data-delete-role-url="<?= h($canManageDepartment && $assignment !== null && $roleId !== null && $roleAssignment !== null ? $this->Url->build(['controller' => 'Employees', 'action' => 'deleteRoleAssignment', $roleAssignment->id]) : '') ?>"
                            data-delete-role-message="<?= h($canManageDepartment && $assignment !== null && $roleId !== null ? __('Supprimer le rôle {0} de {1} dans l’équipe {2} ?', $roleName, $employeeLabel, $teamName) : '') ?>"
                            tabindex="0"
                        >
                            <?= h($roleName) ?>
                        </td>
                        <td class="orbit-year-control-spacer"></td>
                        <?php foreach ($months as $month) : ?>
                            <?php
                            $activeAssignment = $assignment !== null && $monthIsActive($assignment, $month['key']);
                            $activeRowRoleAssignment = null;
                            foreach ($roleAssignments as $candidateRoleAssignment) {
                                if ($monthIsActive($candidateRoleAssignment, $month['key'])) {
                                    $activeRowRoleAssignment = $candidateRoleAssignment;
                                    break;
                                }
                            }
                            $employeeMonthDiagnostic = $employeeDiagnostics['employeeMonths'][(string)$employee->id][$month['key']] ?? null;
                            $cellMessages = array_values(array_filter([
                                $activeRowRoleAssignment !== null ? $diagnosticMessage($employeeMonthDiagnostic) : null,
                            ]));
                            $cellDiagnosticMessage = implode(' ', array_unique($cellMessages));
                            $capacityValue = $activeAssignment && $activeRowRoleAssignment !== null
                                ? (float)$activeRowRoleAssignment->allocation_percent
                                : null;
                            if ($capacityValue !== null) {
                                $globalTotals[$month['key']] += $capacityValue;
                                $addToTotals($teamTotals, $teamName, $month['key'], $capacityValue);
                                $addToTotals($roleTotals, $roleName, $month['key'], $capacityValue);
                                $addToTotals($teamRoleTotals, $teamRoleKey($teamName, $roleName), $month['key'], $capacityValue);
                            }
                            $stateClass = $cellDiagnosticMessage !== '' ? ' orbit-diagnostic-error' : '';
                            ?>
                            <td
                                class="orbit-month-col<?= h($stateClass) ?>"
                                data-month="<?= h($month['key']) ?>"
                                data-diagnostic-cell
                                data-employee-id="<?= h((string)$employee->id) ?>"
                                data-employee-team-assignment-id="<?= h($assignment !== null ? (string)$assignment->id : '') ?>"
                                data-active-assignment="<?= $activeAssignment ? '1' : '0' ?>"
                            >
                                <?php if ($isAction) : ?>
                                    &nbsp;
                                    <span class="orbit-cell-note" data-cell-diagnostic<?= $cellDiagnosticMessage === '' ? ' hidden' : '' ?>><?= h($cellDiagnosticMessage) ?></span>
                                <?php elseif ($activeAssignment && $activeRowRoleAssignment !== null) : ?>
                                    <input
                                        class="orbit-cell-input"
                                        type="text"
                                        value="<?= h($formatPercent($activeRowRoleAssignment->allocation_percent)) ?>"
                                        aria-label="<?= h(__('Affectation {0} {1} {2}', $employeeLabel, $roleName, $month['label'])) ?>"
                                        data-allocation-input
                                        data-update-url="<?= h($this->Url->build(['controller' => 'Employees', 'action' => 'updateRoleAllocation', $activeRowRoleAssignment->id])) ?>"
                                        data-employee-id="<?= h((string)$employee->id) ?>"
                                        data-employee-team-assignment-id="<?= h((string)$assignment->id) ?>"
                                        data-role-assignment-id="<?= h((string)$activeRowRoleAssignment->id) ?>"
                                        data-month="<?= h($month['key']) ?>"
                                        data-capacity-percent="<?= h($formatPercent($capacityValue)) ?>"
                                        data-total-team="<?= h($teamName) ?>"
                                        data-total-role="<?= h($roleName) ?>"
                                        data-total-team-role="<?= h($teamRoleKey($teamName, $roleName)) ?>"
                                    >
                                    <span class="orbit-cell-note" data-cell-diagnostic<?= $cellDiagnosticMessage === '' ? ' hidden' : '' ?>><?= h($cellDiagnosticMessage) ?></span>
                                <?php else : ?>
                                    <span class="orbit-cell-note" data-cell-diagnostic<?= $cellDiagnosticMessage === '' ? ' hidden' : '' ?>><?= h($cellDiagnosticMessage) ?></span>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                        <td class="orbit-year-control-spacer"></td>
                        <td class="orbit-row-status">
                            <?php if ($isAction) : ?>
                                <?= h(__('Action')) ?>
                            <?php elseif ($rowDiagnosticMessages !== []) : ?>
                                <span class="orbit-pill orbit-pill-danger" data-row-status><?= h($rowDiagnosticMessages[0]) ?></span>
                            <?php elseif ($roleAssignments === []) : ?>
                                <span class="orbit-pill" data-row-status><?= h(__('Aucun rôle')) ?></span>
                            <?php else : ?>
                                <span class="orbit-pill" data-row-status><?= h(__('Affecté')) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endforeach; ?>
            <tr class="orbit-total-row" data-total-row="global">
                <td class="orbit-sticky-col orbit-col-employee"><?= h(__('Total global')) ?></td>
                <td class="orbit-sticky-col-2 orbit-col-team"><?= h(__('Toutes équipes')) ?></td>
                <td class="orbit-sticky-col-3 orbit-col-role"><?= h(__('Tous rôles')) ?></td>
                <td class="orbit-year-control-spacer"></td>
                <?php foreach ($months as $month) : ?>
                    <td class="orbit-month-col" data-total-month="<?= h($month['key']) ?>"><?= h($formatEtp($globalTotals[$month['key']])) ?></td>
                <?php endforeach; ?>
                <td class="orbit-year-control-spacer"></td>
                <td><?= h(__('Affectations')) ?></td>
            </tr>
            <?php foreach ($teamTotals as $teamName => $totals) : ?>
                <tr class="orbit-total-row orbit-subtotal-row" data-total-row="team" data-total-key="<?= h($teamName) ?>">
                    <td class="orbit-sticky-col orbit-col-employee"><?= h(__('Total équipe')) ?></td>
                    <td class="orbit-sticky-col-2 orbit-col-team"><?= h($teamName) ?></td>
                    <td class="orbit-sticky-col-3 orbit-col-role"><?= h(__('Tous rôles')) ?></td>
                    <td class="orbit-year-control-spacer"></td>
                    <?php foreach ($months as $month) : ?>
                        <td class="orbit-month-col" data-total-month="<?= h($month['key']) ?>"><?= h($formatEtp($totals[$month['key']])) ?></td>
                    <?php endforeach; ?>
                    <td class="orbit-year-control-spacer"></td>
                    <td><?= h(__('Affectations')) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php foreach ($roleTotals as $roleName => $totals) : ?>
                <tr class="orbit-total-row orbit-subtotal-row" data-total-row="role" data-total-key="<?= h($roleName) ?>">
                    <td class="orbit-sticky-col orbit-col-employee"><?= h(__('Total rôle')) ?></td>
                    <td class="orbit-sticky-col-2 orbit-col-team"><?= h(__('Toutes équipes')) ?></td>
                    <td class="orbit-sticky-col-3 orbit-col-role"><?= h($roleName) ?></td>
                    <td class="orbit-year-control-spacer"></td>
                    <?php foreach ($months as $month) : ?>
                        <td class="orbit-month-col" data-total-month="<?= h($month['key']) ?>"><?= h($formatEtp($totals[$month['key']])) ?></td>
                    <?php endforeach; ?>
                    <td class="orbit-year-control-spacer"></td>
                    <td><?= h(__('Affectations')) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php foreach ($teamRoleTotals as $teamRoleName => $totals) : ?>
                <?php [$teamName, $roleName] = array_map('rawurldecode', explode('|', $teamRoleName, 2)); ?>
                <tr class="orbit-total-row orbit-subtotal-row" data-total-row="team-role" data-total-key="<?= h($teamRoleName) ?>">
                    <td class="orbit-sticky-col orbit-col-employee"><?= h(__('Total équipe/rôle')) ?></td>
                    <td class="orbit-sticky-col-2 orbit-col-team"><?= h($teamName) ?></td>
                    <td class="orbit-sticky-col-3 orbit-col-role"><?= h($roleName) ?></td>
                    <td class="orbit-year-control-spacer"></td>
                    <?php foreach ($months as $month) : ?>
                        <td class="orbit-month-col" data-total-month="<?= h($month['key']) ?>"><?= h($formatEtp($totals[$month['key']])) ?></td>
                    <?php endforeach; ?>
                    <td class="orbit-year-control-spacer"></td>
                    <td><?= h(__('Affectations')) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script>
(() => {
    const grid = document.querySelector('[data-orbit-employee-grid]');
    const gridShell = document.querySelector('[data-grid-shell]');
    if (!grid) {
        return;
    }

    const csrfToken = document.querySelector('meta[name="csrfToken"]')?.getAttribute('content') || '';
    const currentMonthKey = gridShell?.dataset.gridCurrentMonth || '';
    const formatter = new Intl.NumberFormat('fr-FR', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 1,
    });
    const parsePercent = (value) => {
        const normalized = String(value || '').trim().replace(/\s/g, '').replace(',', '.');
        if (normalized === '') {
            return 0;
        }

        const parsed = Number(normalized);
        return Number.isFinite(parsed) ? parsed : Number.NaN;
    };
    const formatPercent = (value) => {
        const numeric = Number(value);
        if (!Number.isFinite(numeric) || numeric === 0) {
            return '';
        }

        return formatter.format(Math.round(numeric * 10) / 10);
    };
    const formatEtp = (value) => {
        const numeric = Number(value) / 100;
        if (!Number.isFinite(numeric) || numeric === 0) {
            return '';
        }

        return formatter.format(Math.round(numeric * 100) / 100);
    };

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

    const monthInSegment = (month, segment) => {
        if (!month || !segment.start_month || month < segment.start_month) {
            return false;
        }

        return !segment.end_month || month <= segment.end_month;
    };

    const updateRoleAssignmentUrl = (url, roleAssignmentId) => {
        return String(url || '').replace(/\/update-role-allocation\/\d+/, `/update-role-allocation/${roleAssignmentId}`);
    };

    const decodeGridUrl = (url) => String(url || '').replace(/&amp;/g, '&');

    const scrollToCurrentMonth = () => {
        if (!gridShell || !currentMonthKey) {
            return;
        }

        const currentMonthHeader = grid.querySelector(`thead [data-month-column="${currentMonthKey}"]`);
        if (!currentMonthHeader) {
            return;
        }

        currentMonthHeader.scrollIntoView({block: 'nearest', inline: 'start'});
    };

    grid.querySelectorAll('[data-grid-shift]').forEach((button) => {
        button.addEventListener('click', () => {
            const url = button.dataset.gridShift === 'previous'
                ? gridShell?.dataset.gridPrevUrl
                : gridShell?.dataset.gridNextUrl;
            if (url) {
                window.location.assign(decodeGridUrl(url));
            }
        });
    });

    if (gridShell) {
        let dragStartX = 0;
        let dragStartScrollLeft = 0;
        let isDragging = false;
        let hasDragged = false;
        let isMouseDragging = false;

        const canStartGridDrag = (event) => !event.target.closest('input, textarea, select, button, a, .orbit-sticky-col, .orbit-sticky-col-2, .orbit-sticky-col-3');
        const startGridDrag = (clientX) => {
            isDragging = true;
            hasDragged = false;
            dragStartX = clientX;
            dragStartScrollLeft = gridShell.scrollLeft;
            gridShell.classList.add('is-dragging');
        };
        const moveGridDrag = (clientX) => {
            const deltaX = clientX - dragStartX;
            if (Math.abs(deltaX) > 3) {
                hasDragged = true;
            }
            gridShell.scrollLeft = dragStartScrollLeft - deltaX;
        };
        const stopGridDrag = () => {
            if (!isDragging) {
                return;
            }

            isDragging = false;
            isMouseDragging = false;
            gridShell.classList.remove('is-dragging');
        };

        gridShell.addEventListener('pointerdown', (event) => {
            if (event.button !== 0 || !canStartGridDrag(event)) {
                hasDragged = false;
                return;
            }

            startGridDrag(event.clientX);
            gridShell.setPointerCapture(event.pointerId);
        });

        gridShell.addEventListener('pointermove', (event) => {
            if (!isDragging) {
                return;
            }

            moveGridDrag(event.clientX);
            if (hasDragged) {
                event.preventDefault();
            }
        });

        const stopPointerGridDrag = (event) => {
            if (!isDragging) {
                return;
            }

            if (gridShell.hasPointerCapture(event.pointerId)) {
                gridShell.releasePointerCapture(event.pointerId);
            }
            stopGridDrag();
        };

        gridShell.addEventListener('pointerup', stopPointerGridDrag);
        gridShell.addEventListener('pointercancel', stopPointerGridDrag);
        gridShell.addEventListener('mousedown', (event) => {
            if (event.button !== 0 || !canStartGridDrag(event)) {
                hasDragged = false;
                return;
            }

            isMouseDragging = true;
            startGridDrag(event.clientX);
        });
        window.addEventListener('mousemove', (event) => {
            if (!isMouseDragging) {
                return;
            }

            moveGridDrag(event.clientX);
            if (hasDragged) {
                event.preventDefault();
            }
        });
        window.addEventListener('mouseup', () => {
            if (isMouseDragging) {
                stopGridDrag();
            }
        });
        gridShell.addEventListener('click', (event) => {
            if (hasDragged && canStartGridDrag(event)) {
                event.preventDefault();
                event.stopPropagation();
                hasDragged = false;
            }
        }, true);
    }

    const updateSplitRoleCells = (sourceInput, fallbackAllocation, segments) => {
        const originalRoleAssignmentId = sourceInput.dataset.roleAssignmentId;
        const safeSegments = Array.isArray(segments) ? segments : [];
        grid.querySelectorAll(`[data-role-assignment-id="${originalRoleAssignmentId}"]`).forEach((input) => {
            const month = input.dataset.month || '';
            const segment = safeSegments.find((candidate) => monthInSegment(month, candidate));
            const allocation = segment ? Number(segment.allocation_percent) : fallbackAllocation;
            const roleAssignmentId = segment ? segment.id : originalRoleAssignmentId;
            input.value = formatPercent(allocation);
            input.dataset.capacityPercent = String(allocation);
            input.dataset.roleAssignmentId = String(roleAssignmentId);
            input.dataset.updateUrl = updateRoleAssignmentUrl(input.dataset.updateUrl, roleAssignmentId);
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
            if (!month || allocation === null || Number.isNaN(allocation)) {
                return;
            }

            addTotal('global', '', month, allocation);
            addTotal('team', input.dataset.totalTeam || '', month, allocation);
            addTotal('role', input.dataset.totalRole || '', month, allocation);
            addTotal('team-role', input.dataset.totalTeamRole || '', month, allocation);
        });

        grid.querySelectorAll('[data-total-row] [data-total-month]').forEach((cell) => {
            const row = cell.closest('[data-total-row]');
            const type = row?.dataset.totalRow || '';
            const key = row?.dataset.totalKey || '';
            const month = cell.dataset.totalMonth || '';
            cell.textContent = formatEtp(totals.get(`${type}|${key}|${month}`) || 0);
        });
    };

    const saveAllocation = async (input) => {
        const allocation = parsePercent(input.value);
        if (Number.isNaN(allocation) || allocation < 0 || allocation > 100) {
            setCellState(input, 'error', 'Affectation 0-100 requise');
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

            updateSplitRoleCells(input, Number(payload.allocation_percent), payload.segments);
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
        const employeeTeamAssignmentId = target.dataset.employeeTeamAssignmentId || '';
        const employeeTeamName = target.dataset.employeeTeamName || '';
        const roleAssignmentId = target.dataset.roleAssignmentId || '';
        const roleId = target.dataset.roleId || '';
        const roleName = target.dataset.roleName || '';
        const deleteTeamUrl = target.dataset.deleteTeamUrl || '';
        const deleteTeamMessage = target.dataset.deleteTeamMessage || '';
        const deleteRoleUrl = target.dataset.deleteRoleUrl || '';
        const deleteRoleMessage = target.dataset.deleteRoleMessage || '';
        const selectionType = target.dataset.selectionTarget || 'resource';
        if (!employeeId) {
            return;
        }

        grid.querySelectorAll('[data-selection-target]').forEach((node) => {
            node.classList.toggle('is-selected', node === target);
        });

        window.dispatchEvent(new CustomEvent('orbit:employee-selected', {
            detail: {
                employeeId,
                employeeName,
                employeeTeamAssignmentId,
                employeeTeamName,
                selectionType,
                roleAssignmentId: selectionType === 'role' ? roleAssignmentId : '',
                roleId: selectionType === 'role' ? roleId : '',
                roleName: selectionType === 'role' ? roleName : '',
                deleteTeamUrl: selectionType === 'team' ? deleteTeamUrl : '',
                deleteTeamMessage: selectionType === 'team' ? deleteTeamMessage : '',
                deleteRoleUrl: selectionType === 'role' ? deleteRoleUrl : '',
                deleteRoleMessage: selectionType === 'role' ? deleteRoleMessage : '',
            },
        }));
    };

    grid.querySelectorAll('[data-selection-target]').forEach((cell) => {
        cell.addEventListener('click', (event) => {
            if (event.target.closest('a, input, button')) {
                return;
            }
            selectEmployee(cell);
        });
        cell.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                selectEmployee(cell);
            }
        });
    });

    scrollToCurrentMonth();
})();
</script>
