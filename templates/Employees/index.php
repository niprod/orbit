<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\Employee> $employees
 * @var \App\Model\Entity\Employee $employee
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
        <p><?= h(__('Autosave réel sur l’occupation équipe et les allocations de rôle. Les totaux affichent la capacité calculée: occupation équipe x allocation rôle.')) ?></p>
    </div>
    <div class="orbit-status-row">
        <span class="orbit-pill"><?= h(__('2026')) ?></span>
        <span class="orbit-pill"><?= h(__('Occupation équipe éditable')) ?></span>
        <span class="orbit-pill"><?= h(__('Allocation rôle éditable')) ?></span>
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
            <?= $this->Form->control('team_id', ['label' => __('Équipe'), 'options' => $teamOptions ?? [], 'empty' => __('Choisir une équipe')]) ?>
            <?= $this->Form->control('role_id', ['label' => __('Rôle'), 'options' => $roleOptions ?? [], 'empty' => __('Choisir un rôle')]) ?>
            <button class="button button-outline orbit-modal-inline-action" type="button" data-modal-open="orbit-role-add-modal"><?= h(__('Créer un rôle')) ?></button>
            <?= $this->Form->control('assignment_start_month', ['label' => __('Mois de début'), 'value' => $firstMonth, 'placeholder' => __('AAAA-MM')]) ?>
            <?= $this->Form->control('assignment_end_month', ['label' => __('Mois de fin'), 'placeholder' => __('AAAA-MM'), 'empty' => true]) ?>
            <?= $this->Form->control('occupation_percent', ['label' => __('Occupation équipe (%)'), 'type' => 'number', 'min' => 0, 'max' => 100, 'step' => 1, 'value' => 100]) ?>
            <?= $this->Form->control('allocation_percent', ['label' => __('Allocation rôle (%)'), 'type' => 'number', 'min' => 0, 'max' => 100, 'step' => 1, 'value' => 100]) ?>
            <?= $this->Form->control('start_date', ['label' => __('Date d’arrivée'), 'empty' => true]) ?>
            <?= $this->Form->control('end_date', ['label' => __('Date de départ'), 'empty' => true]) ?>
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

<div class="orbit-grid-shell">
    <table class="orbit-grid" data-orbit-employee-grid>
        <thead>
            <tr>
                <th class="orbit-sticky-col orbit-col-employee"><?= h(__('Nom de la ressource')) ?></th>
                <th class="orbit-sticky-col-2 orbit-col-team"><?= h(__('Équipe')) ?></th>
                <th class="orbit-sticky-col-3 orbit-col-role"><?= h(__('Rôle')) ?></th>
                <?php foreach ($months as $month) : ?>
                    <th class="orbit-month-col"><?= h($month['label']) ?><span class="orbit-col-hint"><?= h(__('Alloc. %')) ?></span></th>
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
                    if ($roleAssignments === []) {
                        $rows[] = [
                            'team' => $teamName,
                            'role' => __('+ ajouter un rôle'),
                            'assignment' => $assignment,
                            'roleAssignment' => null,
                            'isAction' => true,
                            'actionType' => 'role',
                            'showOccupation' => true,
                        ];
                        continue;
                    }

                    foreach ($roleAssignments as $roleIndex => $roleAssignment) {
                        $rows[] = [
                            'team' => $teamName,
                            'role' => $roleAssignment->role->name ?? __('Rôle inconnu'),
                            'assignment' => $assignment,
                            'roleAssignment' => $roleAssignment,
                            'isAction' => false,
                            'actionType' => null,
                            'showOccupation' => $roleIndex === 0,
                        ];
                    }

                    $rows[] = [
                        'team' => $teamName,
                        'role' => __('+ ajouter un rôle'),
                        'assignment' => $assignment,
                        'roleAssignment' => null,
                        'isAction' => true,
                        'actionType' => 'role',
                        'showOccupation' => false,
                    ];
                }

                $rows[] = [
                    'team' => __('+ ajouter à une équipe'),
                    'role' => '',
                    'assignment' => null,
                    'roleAssignment' => null,
                    'isAction' => true,
                    'actionType' => 'team',
                    'showOccupation' => false,
                ];

                $rowspan = count($rows);
                $employeeName = trim($employee->first_name . ' ' . $employee->last_name);
                $employeeLabel = $employeeName !== '' ? $employeeName : __('Sans nom');
                ?>
                <?php foreach ($rows as $index => $row) : ?>
                    <?php
                    $roleAssignment = $row['roleAssignment'];
                    $assignment = $row['assignment'];
                    $isAction = $row['isAction'];
                    $showOccupation = (bool)($row['showOccupation'] ?? false);
                    $allocation = $roleAssignment !== null ? $roleAssignment->allocation_percent : null;
                    $assignmentPercent = $assignment !== null ? $assignment->occupation_percent : null;
                    $rowIsIncomplete = $roleAssignment !== null && (float)$allocation <= 0;
                    $teamName = (string)$row['team'];
                    $roleName = (string)$row['role'];
                    $rowDiagnosticMessages = [];
                    foreach ($months as $rowMonth) {
                        if ($assignment === null || !$monthIsActive($assignment, $rowMonth['key'])) {
                            continue;
                        }

                        $employeeMonthDiagnostic = $employeeDiagnostics['employeeMonths'][(string)$employee->id][$rowMonth['key']] ?? null;
                        $employeeMessage = $diagnosticMessage($employeeMonthDiagnostic);
                        if ($employeeMessage !== null) {
                            $rowDiagnosticMessages[] = $employeeMessage;
                        }

                        if ($roleAssignment === null || !$monthIsActive($roleAssignment, $rowMonth['key'])) {
                            continue;
                        }

                        $assignmentMonthDiagnostic = $employeeDiagnostics['assignmentMonths'][(string)$assignment->id][$rowMonth['key']] ?? null;
                        $assignmentMessage = $diagnosticMessage($assignmentMonthDiagnostic);
                        if ($assignmentMessage !== null) {
                            $rowDiagnosticMessages[] = $assignmentMessage;
                        }
                    }
                    $rowDiagnosticMessages = array_values(array_unique($rowDiagnosticMessages));
                    ?>
                    <tr class="<?= $isAction ? 'orbit-action-row' : '' ?>" data-employee-row data-employee-id="<?= h((string)$employee->id) ?>" data-employee-name="<?= h($employeeLabel) ?>">
                        <?php if ($index === 0) : ?>
                            <td class="orbit-sticky-col orbit-col-employee orbit-employee-cell" rowspan="<?= h((string)$rowspan) ?>" data-employee-select data-employee-id="<?= h((string)$employee->id) ?>" data-employee-name="<?= h($employeeLabel) ?>" tabindex="0">
                                <span class="orbit-employee-name"><?= h($employeeLabel) ?></span>
                                <span class="orbit-employee-meta"><?= h($employee->email) ?></span>
                                <?php if ($employee->end_date !== null) : ?>
                                    <span class="orbit-employee-meta"><?= h(__('Départ {0}', $employee->end_date)) ?></span>
                                <?php endif; ?>
                                <?php foreach (($employeeDiagnostics['employeeSummary'][(string)$employee->id] ?? []) as $summaryMessage) : ?>
                                    <span class="orbit-cell-note" data-employee-diagnostic-summary><?= h($summaryMessage) ?></span>
                                <?php endforeach; ?>
                            </td>
                        <?php endif; ?>
                        <td class="orbit-sticky-col-2 orbit-col-team">
                            <?php if ($row['actionType'] === 'team') : ?>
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
                                    ['class' => 'orbit-action-link'],
                                ) ?>
                            <?php else : ?>
                                <?= h($teamName) ?>
                                <?php if ($canManageDepartment && $assignment !== null && $showOccupation) : ?>
                                    <button
                                        class="orbit-inline-danger"
                                        type="button"
                                        data-delete-team-assignment
                                        data-delete-url="<?= h($this->Url->build(['controller' => 'Employees', 'action' => 'deleteTeamAssignment', $assignment->id])) ?>"
                                        data-confirm-message="<?= h(__('Supprimer l’affectation équipe {0} de {1} ? Les rôles liés à cette affectation seront aussi supprimés.', $teamName, $employeeLabel)) ?>"
                                        data-employee-id="<?= h((string)$employee->id) ?>"
                                        data-employee-team-assignment-id="<?= h((string)$assignment->id) ?>"
                                    ><?= h(__('Supprimer l’équipe')) ?></button>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <td class="orbit-sticky-col-3 orbit-col-role">
                            <?php if ($row['actionType'] === 'role' && $assignment !== null) : ?>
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
                                    ['class' => 'orbit-action-link'],
                                ) ?>
                            <?php else : ?>
                                <?= h($roleName) ?>
                                <?php if ($canManageDepartment && $roleAssignment !== null && $assignment !== null) : ?>
                                    <button
                                        class="orbit-inline-danger"
                                        type="button"
                                        data-delete-role-assignment
                                        data-delete-url="<?= h($this->Url->build(['controller' => 'Employees', 'action' => 'deleteRoleAssignment', $roleAssignment->id])) ?>"
                                        data-confirm-message="<?= h(__('Supprimer le rôle {0} de {1} dans l’équipe {2} ?', $roleName, $employeeLabel, $teamName)) ?>"
                                        data-employee-id="<?= h((string)$employee->id) ?>"
                                        data-employee-team-assignment-id="<?= h((string)$assignment->id) ?>"
                                        data-role-assignment-id="<?= h((string)$roleAssignment->id) ?>"
                                    ><?= h(__('Supprimer le rôle')) ?></button>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <?php foreach ($months as $month) : ?>
                            <?php
                            $activeAssignment = $assignment !== null && $monthIsActive($assignment, $month['key']);
                            $activeRole = $roleAssignment !== null && $monthIsActive($roleAssignment, $month['key']);
                            $employeeMonthDiagnostic = $employeeDiagnostics['employeeMonths'][(string)$employee->id][$month['key']] ?? null;
                            $assignmentMonthDiagnostic = $assignment !== null
                                ? ($employeeDiagnostics['assignmentMonths'][(string)$assignment->id][$month['key']] ?? null)
                                : null;
                            $cellMessages = array_values(array_filter([
                                $activeAssignment ? $diagnosticMessage($employeeMonthDiagnostic) : null,
                                $activeRole ? $diagnosticMessage($assignmentMonthDiagnostic) : null,
                            ]));
                            $cellDiagnosticMessage = implode(' ', array_unique($cellMessages));
                            $capacityValue = $activeAssignment && $activeRole
                                ? ((float)$assignmentPercent * (float)$allocation / 100)
                                : null;
                            if ($capacityValue !== null) {
                                $globalTotals[$month['key']] += $capacityValue;
                                $addToTotals($teamTotals, $teamName, $month['key'], $capacityValue);
                                $addToTotals($roleTotals, $roleName, $month['key'], $capacityValue);
                                $addToTotals($teamRoleTotals, $teamRoleKey($teamName, $roleName), $month['key'], $capacityValue);
                            }
                            $stateClass = ($rowIsIncomplete && $activeRole) || $cellDiagnosticMessage !== '' ? ' orbit-diagnostic-error' : '';
                            ?>
                            <td
                                class="orbit-month-col<?= h($stateClass) ?>"
                                data-month="<?= h($month['key']) ?>"
                                data-diagnostic-cell
                                data-employee-id="<?= h((string)$employee->id) ?>"
                                data-employee-team-assignment-id="<?= h($assignment !== null ? (string)$assignment->id : '') ?>"
                                data-active-assignment="<?= $activeAssignment ? '1' : '0' ?>"
                                data-occupation-percent="<?= h($assignmentPercent !== null ? (string)$assignmentPercent : '') ?>"
                            >
                                <?php if ($isAction) : ?>
                                    <?php if ($showOccupation && $activeAssignment) : ?>
                                        <label class="orbit-cell-mini-label">
                                            <span><?= h(__('Occ. équipe')) ?></span>
                                            <input
                                                class="orbit-cell-input orbit-cell-input-occupation"
                                                type="text"
                                                value="<?= h($formatPercent($assignmentPercent)) ?>"
                                                aria-label="<?= h(__('Occupation équipe {0} {1} {2}', $employeeLabel, $teamName, $month['label'])) ?>"
                                                data-occupation-input
                                                data-update-url="<?= h($this->Url->build(['controller' => 'Employees', 'action' => 'updateTeamOccupation', $assignment->id])) ?>"
                                                data-employee-id="<?= h((string)$employee->id) ?>"
                                                data-employee-team-assignment-id="<?= h((string)$assignment->id) ?>"
                                                data-month="<?= h($month['key']) ?>"
                                            >
                                        </label>
                                    <?php endif; ?>
                                    &nbsp;
                                    <span class="orbit-cell-note" data-cell-diagnostic<?= $cellDiagnosticMessage === '' ? ' hidden' : '' ?>><?= h($cellDiagnosticMessage) ?></span>
                                <?php elseif ($activeAssignment && $activeRole) : ?>
                                    <?php if ($showOccupation) : ?>
                                        <label class="orbit-cell-mini-label">
                                            <span><?= h(__('Occ. équipe')) ?></span>
                                            <input
                                                class="orbit-cell-input orbit-cell-input-occupation"
                                                type="text"
                                                value="<?= h($formatPercent($assignmentPercent)) ?>"
                                                aria-label="<?= h(__('Occupation équipe {0} {1} {2}', $employeeLabel, $teamName, $month['label'])) ?>"
                                                data-occupation-input
                                                data-update-url="<?= h($this->Url->build(['controller' => 'Employees', 'action' => 'updateTeamOccupation', $assignment->id])) ?>"
                                                data-employee-id="<?= h((string)$employee->id) ?>"
                                                data-employee-team-assignment-id="<?= h((string)$assignment->id) ?>"
                                                data-month="<?= h($month['key']) ?>"
                                            >
                                        </label>
                                    <?php endif; ?>
                                    <div class="orbit-cell-mini-label">
                                        <span><?= h(__('Alloc. rôle')) ?></span>
                                    </div>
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
                                    <span class="orbit-cell-note" data-cell-diagnostic<?= $cellDiagnosticMessage === '' ? ' hidden' : '' ?>><?= h($cellDiagnosticMessage) ?></span>
                                <?php else : ?>
                                    <?php if ($showOccupation && $activeAssignment) : ?>
                                        <label class="orbit-cell-mini-label">
                                            <span><?= h(__('Occ. équipe')) ?></span>
                                            <input
                                                class="orbit-cell-input orbit-cell-input-occupation"
                                                type="text"
                                                value="<?= h($formatPercent($assignmentPercent)) ?>"
                                                aria-label="<?= h(__('Occupation équipe {0} {1} {2}', $employeeLabel, $teamName, $month['label'])) ?>"
                                                data-occupation-input
                                                data-update-url="<?= h($this->Url->build(['controller' => 'Employees', 'action' => 'updateTeamOccupation', $assignment->id])) ?>"
                                                data-employee-id="<?= h((string)$employee->id) ?>"
                                                data-employee-team-assignment-id="<?= h((string)$assignment->id) ?>"
                                                data-month="<?= h($month['key']) ?>"
                                            >
                                        </label>
                                    <?php endif; ?>
                                    <span class="orbit-muted-cell"><?= h(__('Hors période')) ?></span>
                                    <span class="orbit-cell-note" data-cell-diagnostic<?= $cellDiagnosticMessage === '' ? ' hidden' : '' ?>><?= h($cellDiagnosticMessage) ?></span>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                        <td class="orbit-row-status">
                            <?php if ($isAction) : ?>
                                <?= h(__('Action')) ?>
                            <?php elseif ($rowIsIncomplete) : ?>
                                <span class="orbit-pill orbit-pill-danger" data-row-status><?= h(__('Allocation à compléter')) ?></span>
                            <?php elseif ($rowDiagnosticMessages !== []) : ?>
                                <span class="orbit-pill orbit-pill-danger" data-row-status><?= h($rowDiagnosticMessages[0]) ?></span>
                            <?php else : ?>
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
                <?php foreach ($months as $month) : ?>
                    <td class="orbit-month-col" data-total-month="<?= h($month['key']) ?>"><?= h($formatPercent($globalTotals[$month['key']])) ?></td>
                <?php endforeach; ?>
                <td><?= h(__('Capacité %')) ?></td>
            </tr>
            <?php foreach ($teamTotals as $teamName => $totals) : ?>
                <tr class="orbit-total-row orbit-subtotal-row" data-total-row="team" data-total-key="<?= h($teamName) ?>">
                    <td class="orbit-sticky-col orbit-col-employee"><?= h(__('Total équipe')) ?></td>
                    <td class="orbit-sticky-col-2 orbit-col-team"><?= h($teamName) ?></td>
                    <td class="orbit-sticky-col-3 orbit-col-role"><?= h(__('Tous rôles')) ?></td>
                    <?php foreach ($months as $month) : ?>
                        <td class="orbit-month-col" data-total-month="<?= h($month['key']) ?>"><?= h($formatPercent($totals[$month['key']])) ?></td>
                    <?php endforeach; ?>
                    <td><?= h(__('Capacité %')) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php foreach ($roleTotals as $roleName => $totals) : ?>
                <tr class="orbit-total-row orbit-subtotal-row" data-total-row="role" data-total-key="<?= h($roleName) ?>">
                    <td class="orbit-sticky-col orbit-col-employee"><?= h(__('Total rôle')) ?></td>
                    <td class="orbit-sticky-col-2 orbit-col-team"><?= h(__('Toutes équipes')) ?></td>
                    <td class="orbit-sticky-col-3 orbit-col-role"><?= h($roleName) ?></td>
                    <?php foreach ($months as $month) : ?>
                        <td class="orbit-month-col" data-total-month="<?= h($month['key']) ?>"><?= h($formatPercent($totals[$month['key']])) ?></td>
                    <?php endforeach; ?>
                    <td><?= h(__('Capacité %')) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php foreach ($teamRoleTotals as $teamRoleName => $totals) : ?>
                <?php [$teamName, $roleName] = array_map('rawurldecode', explode('|', $teamRoleName, 2)); ?>
                <tr class="orbit-total-row orbit-subtotal-row" data-total-row="team-role" data-total-key="<?= h($teamRoleName) ?>">
                    <td class="orbit-sticky-col orbit-col-employee"><?= h(__('Total équipe/rôle')) ?></td>
                    <td class="orbit-sticky-col-2 orbit-col-team"><?= h($teamName) ?></td>
                    <td class="orbit-sticky-col-3 orbit-col-role"><?= h($roleName) ?></td>
                    <?php foreach ($months as $month) : ?>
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
        const normalized = String(value || '').trim().replace(/\s/g, '').replace(',', '.');
        if (normalized === '') {
            return null;
        }

        const parsed = Number(normalized);
        return Number.isFinite(parsed) ? parsed : Number.NaN;
    };

    const formatPercent = (value) => formatter.format(Math.round(value * 10) / 10);
    const formatDiagnosticPercent = (value) => formatPercent(value);

    const employeeOccupationMessage = (value) => `Occupation totale ${formatDiagnosticPercent(value)} %, maximum 100 %.`;
    const roleAllocationMessage = (value) => `Répartition rôles ${formatDiagnosticPercent(value)} %, attendu 100 %.`;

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

    const collectAllocationDiagnostics = () => {
        const employeeAssignments = new Map();
        const assignmentAllocations = new Map();
        const assignmentEmployees = new Map();

        grid.querySelectorAll('[data-diagnostic-cell][data-active-assignment="1"]').forEach((cell) => {
            const employeeId = cell.dataset.employeeId || '';
            const assignmentId = cell.dataset.employeeTeamAssignmentId || '';
            const month = cell.dataset.month || '';
            const occupation = parsePercent(cell.dataset.occupationPercent || '0') || 0;
            if (!employeeId || !assignmentId || !month) {
                return;
            }

            employeeAssignments.set(`${employeeId}|${month}|${assignmentId}`, {
                employeeId,
                month,
                occupation,
            });
            assignmentEmployees.set(assignmentId, employeeId);
        });

        grid.querySelectorAll('[data-allocation-input]').forEach((input) => {
            const employeeId = input.dataset.employeeId || '';
            const assignmentId = input.dataset.employeeTeamAssignmentId || '';
            const month = input.dataset.month || '';
            const allocation = parsePercent(input.value);
            if (!employeeId || !assignmentId || !month || allocation === null || Number.isNaN(allocation)) {
                return;
            }

            assignmentEmployees.set(assignmentId, employeeId);
            const assignmentKey = `${assignmentId}|${month}`;
            assignmentAllocations.set(assignmentKey, (assignmentAllocations.get(assignmentKey) || 0) + allocation);
        });

        const employeeTotals = new Map();
        employeeAssignments.forEach((entry) => {
            const key = `${entry.employeeId}|${entry.month}`;
            employeeTotals.set(key, (employeeTotals.get(key) || 0) + entry.occupation);
        });

        const employeeMonths = new Map();
        employeeTotals.forEach((total, key) => {
            if (total > 100.01) {
                employeeMonths.set(key, employeeOccupationMessage(total));
            }
        });

        const assignmentMonths = new Map();
        assignmentAllocations.forEach((total, key) => {
            if (Math.abs(total - 100) > 0.01) {
                assignmentMonths.set(key, roleAllocationMessage(total));
            }
        });

        return {employeeMonths, assignmentMonths, assignmentEmployees};
    };

    const refreshEmployeeDiagnosticSummary = (diagnostics) => {
        const messagesByEmployee = new Map();
        const addMessage = (employeeId, message) => {
            if (!messagesByEmployee.has(employeeId)) {
                messagesByEmployee.set(employeeId, new Set());
            }
            messagesByEmployee.get(employeeId).add(message);
        };

        diagnostics.employeeMonths.forEach((message, key) => {
            const [employeeId] = key.split('|');
            addMessage(employeeId, message);
        });

        diagnostics.assignmentMonths.forEach((message, key) => {
            const [assignmentId] = key.split('|');
            const employeeId = diagnostics.assignmentEmployees.get(assignmentId);
            if (employeeId) {
                addMessage(employeeId, message);
            }
        });

        grid.querySelectorAll('[data-employee-select]').forEach((cell) => {
            cell.querySelectorAll('[data-employee-diagnostic-summary]').forEach((node) => node.remove());
            const messages = Array.from(messagesByEmployee.get(cell.dataset.employeeId || '') || []);
            messages.forEach((message) => {
                const summary = document.createElement('span');
                summary.className = 'orbit-cell-note';
                summary.dataset.employeeDiagnosticSummary = '';
                summary.textContent = message;
                cell.appendChild(summary);
            });
        });
    };

    const refreshAllocationDiagnostics = () => {
        const diagnostics = collectAllocationDiagnostics();

        grid.querySelectorAll('[data-diagnostic-cell]').forEach((cell) => {
            const messages = [];
            const employeeId = cell.dataset.employeeId || '';
            const assignmentId = cell.dataset.employeeTeamAssignmentId || '';
            const month = cell.dataset.month || '';
            const employeeMessage = diagnostics.employeeMonths.get(`${employeeId}|${month}`);
            const assignmentMessage = diagnostics.assignmentMonths.get(`${assignmentId}|${month}`);
            if (employeeMessage) {
                messages.push(employeeMessage);
            }
            if (assignmentMessage && !messages.includes(assignmentMessage)) {
                messages.push(assignmentMessage);
            }

            const note = cell.querySelector('[data-cell-diagnostic]');
            cell.classList.toggle('orbit-diagnostic-error', messages.length > 0);
            if (note) {
                note.textContent = messages.join(' ');
                note.hidden = messages.length === 0;
            }
        });

        grid.querySelectorAll('[data-employee-row]').forEach((row) => {
            const status = row.querySelector('[data-row-status]');
            if (!status) {
                return;
            }

            const rowMessages = Array.from(row.querySelectorAll('[data-cell-diagnostic]'))
                .filter((node) => !node.hidden && node.textContent.trim() !== '')
                .map((node) => node.textContent.trim());
            const zeroAllocation = Array.from(row.querySelectorAll('[data-allocation-input]'))
                .some((input) => (parsePercent(input.value) || 0) <= 0);
            const message = rowMessages[0] || (zeroAllocation ? 'Allocation à compléter' : 'Synchronisé');
            status.textContent = message;
            status.classList.toggle('orbit-pill-danger', message !== 'Synchronisé');
        });

        refreshEmployeeDiagnosticSummary(diagnostics);
    };

    const updateMirroredCells = (sourceInput, allocation) => {
        grid.querySelectorAll(`[data-role-assignment-id="${sourceInput.dataset.roleAssignmentId}"]`).forEach((input) => {
            input.value = formatPercent(allocation);
            const occupation = parsePercent(input.dataset.occupationPercent || '0') || 0;
            input.dataset.capacityPercent = String(occupation * allocation / 100);
        });
    };

    const updateMirroredOccupationCells = (sourceInput, occupation) => {
        const assignmentId = sourceInput.dataset.employeeTeamAssignmentId || '';
        if (!assignmentId) {
            return;
        }

        grid.querySelectorAll(`[data-employee-team-assignment-id="${assignmentId}"]`).forEach((node) => {
            if (node.dataset) {
                node.dataset.occupationPercent = String(occupation);
            }
        });

        grid.querySelectorAll(`[data-occupation-input][data-employee-team-assignment-id="${assignmentId}"]`).forEach((input) => {
            input.value = formatPercent(occupation);
        });

        grid.querySelectorAll(`[data-allocation-input][data-employee-team-assignment-id="${assignmentId}"]`).forEach((input) => {
            const allocation = parsePercent(input.value);
            if (allocation === null || Number.isNaN(allocation)) {
                return;
            }

            input.dataset.occupationPercent = String(occupation);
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
            refreshAllocationDiagnostics();
        } catch (error) {
            setCellState(input, 'error', error.message || 'Erreur serveur');
        }
    };

    const saveOccupation = async (input) => {
        const occupation = parsePercent(input.value);
        if (occupation === null || Number.isNaN(occupation) || occupation < 0 || occupation > 100) {
            setCellState(input, 'error', 'Occupation équipe 0-100 requise');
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
                    occupation_percent: occupation,
                    month: input.dataset.month,
                }),
            });
            const payload = await response.json();
            if (!response.ok || !payload.success) {
                throw new Error(payload.message || 'Erreur serveur');
            }

            updateMirroredOccupationCells(input, Number(payload.occupation_percent));
            recalculateTotals();
            setCellState(input, 'saved', payload.message || 'Occupation équipe enregistrée');
            refreshAllocationDiagnostics();
        } catch (error) {
            setCellState(input, 'error', error.message || 'Erreur serveur');
        }
    };

    const deleteAssignment = async (button, payload) => {
        const confirmation = button.dataset.confirmMessage || 'Supprimer cette ligne ?';
        if (!window.confirm(confirmation)) {
            return;
        }

        const originalText = button.textContent;
        button.disabled = true;
        button.textContent = 'Suppression...';

        try {
            const response = await fetch(button.dataset.deleteUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken,
                },
                body: JSON.stringify(payload),
            });
            const data = await response.json();
            if (!response.ok || !data.success) {
                throw new Error(data.message || 'Suppression impossible');
            }

            window.alert(data.message || 'Suppression effectuée. La grille va être recalculée.');
            window.location.reload();
        } catch (error) {
            button.disabled = false;
            button.textContent = originalText;
            window.alert(error.message || 'Suppression impossible');
        }
    };

    grid.querySelectorAll('[data-allocation-input]').forEach((input) => {
        input.addEventListener('change', () => saveAllocation(input));
    });
    grid.querySelectorAll('[data-occupation-input]').forEach((input) => {
        input.addEventListener('change', () => saveOccupation(input));
    });
    <?php if ($canManageDepartment) : ?>
        grid.querySelectorAll('[data-delete-role-assignment]').forEach((button) => {
            button.addEventListener('click', () => deleteAssignment(button, {
                employee_id: button.dataset.employeeId,
                employee_team_assignment_id: button.dataset.employeeTeamAssignmentId,
                role_assignment_id: button.dataset.roleAssignmentId,
            }));
        });
        grid.querySelectorAll('[data-delete-team-assignment]').forEach((button) => {
            button.addEventListener('click', () => deleteAssignment(button, {
                employee_id: button.dataset.employeeId,
                employee_team_assignment_id: button.dataset.employeeTeamAssignmentId,
            }));
        });
    <?php endif; ?>
    refreshAllocationDiagnostics();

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
