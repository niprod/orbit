<?php
/**
 * @var \App\View\AppView $this
 */

$cakeDescription = 'Orbit';
$controller = (string)$this->request->getParam('controller');
$action = (string)$this->request->getParam('action');
$scope = (string)$this->request->getQuery('scope', '');
switch ($controller) {
    case 'Employees':
    case 'EmployeeTeamAssignments':
    case 'EmployeeRoleAssignments':
        $activeTab = 'employees';
        break;
    case 'Projects':
    case 'ProjectVersions':
    case 'Activities':
    case 'ActivityRoleLoads':
    case 'Milestones':
        $activeTab = $controller === 'Projects' && $action === 'index' && in_array($scope, ['service', 'department', 'society'], true)
            ? $scope : 'projects';
        break;
    case 'Services':
        $activeTab = 'service';
        break;
    case 'Departments':
    case 'Teams':
    case 'Capacity':
        $activeTab = 'department';
        break;
    case 'UserPermissions':
    case 'Roles':
        $activeTab = 'administration';
        break;
    case 'MyAccount':
        $activeTab = 'my-account';
        break;
    default:
        $activeTab = 'projects';
}
$currentUserName = !empty($orbitCurrentUser)
    ? trim($orbitCurrentUser->first_name . ' ' . $orbitCurrentUser->last_name)
    : __('No user selected');
$currentRole = $orbitCurrentPermission !== null ? $orbitCurrentPermission->role : '';
$orbitCssVersion = (string)filemtime(WWW_ROOT . 'css' . DS . 'orbit.css');
// phpcs:disable Generic.Files.LineLength.TooLong
$ribbonIcons = [
    'activity' => '<svg viewBox="0 0 32 32" focusable="false"><path class="orbit-icon-paper" d="M7 5h14l4 4v18H7z"/><path class="orbit-icon-line" d="M21 5v5h5M11 14h9M11 19h7"/><path class="orbit-icon-accent" d="M21 21h5M23.5 18.5v5"/></svg>',
    'archive' => '<svg viewBox="0 0 32 32" focusable="false"><path class="orbit-icon-paper" d="M7 11h18v14H7z"/><path class="orbit-icon-line" d="M5 7h22v4H5zM12 15h8"/><path class="orbit-icon-muted-fill" d="M11 20h10v3H11z"/></svg>',
    'back' => '<svg viewBox="0 0 32 32" focusable="false"><path class="orbit-icon-line" d="M19 8l-8 8 8 8M12 16h14"/><path class="orbit-icon-muted" d="M7 6v20"/></svg>',
    'capacity' => '<svg viewBox="0 0 32 32" focusable="false"><path class="orbit-icon-paper" d="M6 8h20v16H6z"/><path class="orbit-icon-line" d="M6 14h20M12 8v16M19 8v16"/><path class="orbit-icon-accent-fill" d="M8 17h8v5H8zM20 10h4v12h-4z"/></svg>',
    'delete' => '<svg viewBox="0 0 32 32" focusable="false"><path class="orbit-icon-danger" d="M11 11l10 10M21 11L11 21"/><path class="orbit-icon-line" d="M8 8h16M13 8V6h6v2M10 11l1 15h10l1-15"/></svg>',
    'department' => '<svg viewBox="0 0 32 32" focusable="false"><path class="orbit-icon-paper" d="M6 8h20v18H6z"/><path class="orbit-icon-line" d="M11 26V6h10v20M10 13h3M10 18h3M19 13h3M19 18h3"/><path class="orbit-icon-accent-fill" d="M14 22h4v4h-4z"/></svg>',
    'edit' => '<svg viewBox="0 0 32 32" focusable="false"><path class="orbit-icon-paper" d="M7 6h15v20H7z"/><path class="orbit-icon-line" d="M11 12h8M11 17h6"/><path class="orbit-icon-accent" d="M18 23l6-6 3 3-6 6-4 1z"/></svg>',
    'export' => '<svg viewBox="0 0 32 32" focusable="false"><path class="orbit-icon-paper" d="M7 5h14l4 4v18H7z"/><path class="orbit-icon-line" d="M21 5v5h5M11 15h10M11 20h6M16 11v11M12 18l4 4 4-4"/><path class="orbit-icon-accent-fill" d="M9 10h7v5H9z"/></svg>',
    'filter' => '<svg viewBox="0 0 32 32" focusable="false"><path class="orbit-icon-paper" d="M6 7h20l-8 9v7l-4 2v-9z"/><path class="orbit-icon-line" d="M6 7h20l-8 9v7l-4 2v-9z"/><path class="orbit-icon-accent" d="M22 21h6M25 18v6"/></svg>',
    'milestone' => '<svg viewBox="0 0 32 32" focusable="false"><path class="orbit-icon-line" d="M9 6v22M10 8h14l-3 5 3 5H10"/><path class="orbit-icon-accent-fill" d="M11 10h9l-2 3 2 3h-9z"/></svg>',
    'new-project' => '<svg viewBox="0 0 32 32" focusable="false"><path class="orbit-icon-paper" d="M6 8h20v18H6z"/><path class="orbit-icon-line" d="M6 14h20M13 8v18"/><path class="orbit-icon-accent" d="M21 20h6M24 17v6"/></svg>',
    'new-version' => '<svg viewBox="0 0 32 32" focusable="false"><path class="orbit-icon-paper" d="M8 7h13l4 4v16H8z"/><path class="orbit-icon-line" d="M21 7v5h5M12 16h8M12 20h6"/><path class="orbit-icon-accent" d="M22 23h5M24.5 20.5v5"/></svg>',
    'next' => '<svg viewBox="0 0 32 32" focusable="false"><path class="orbit-icon-line" d="M13 8l8 8-8 8M6 16h14"/><path class="orbit-icon-muted" d="M25 6v20"/></svg>',
    'person-add' => '<svg viewBox="0 0 32 32" focusable="false"><path class="orbit-icon-paper" d="M8 26c1-5 5-8 9-8s8 3 9 8"/><circle class="orbit-icon-paper" cx="17" cy="11" r="5"/><path class="orbit-icon-line" d="M8 26c1-5 5-8 9-8s8 3 9 8M17 16a5 5 0 1 0 0-10 5 5 0 0 0 0 10z"/><path class="orbit-icon-accent" d="M7 12h6M10 9v6"/></svg>',
    'previous' => '<svg viewBox="0 0 32 32" focusable="false"><path class="orbit-icon-line" d="M19 8l-8 8 8 8M12 16h14"/><path class="orbit-icon-muted" d="M7 6v20"/></svg>',
    'project' => '<svg viewBox="0 0 32 32" focusable="false"><path class="orbit-icon-paper" d="M6 8h20v16H6z"/><path class="orbit-icon-line" d="M6 14h20M12 8v16"/><path class="orbit-icon-accent-fill" d="M15 17h8v4h-8z"/></svg>',
    'publish' => '<svg viewBox="0 0 32 32" focusable="false"><path class="orbit-icon-paper" d="M8 7h16v18H8z"/><path class="orbit-icon-line" d="M12 15l3 3 6-7M11 22h10"/><path class="orbit-icon-accent" d="M24 19v7H8v-7"/></svg>',
    'remove' => '<svg viewBox="0 0 32 32" focusable="false"><path class="orbit-icon-paper" d="M7 7h18v18H7z"/><path class="orbit-icon-line" d="M11 16h10"/><path class="orbit-icon-danger" d="M21 11l-10 10"/></svg>',
    'role' => '<svg viewBox="0 0 32 32" focusable="false"><path class="orbit-icon-paper" d="M7 9h18v15H7z"/><path class="orbit-icon-line" d="M11 9V7h10v2M11 15h10M11 20h7"/><path class="orbit-icon-accent-fill" d="M21 18h5v5h-5z"/></svg>',
    'service' => '<svg viewBox="0 0 32 32" focusable="false"><path class="orbit-icon-paper" d="M7 11h18v14H7z"/><path class="orbit-icon-line" d="M10 11V8h12v3M11 16h10M11 21h7"/><path class="orbit-icon-accent-fill" d="M20 19h5v5h-5z"/></svg>',
    'subactivity' => '<svg viewBox="0 0 32 32" focusable="false"><path class="orbit-icon-line" d="M8 7v18h8M12 13h7M12 19h7"/><path class="orbit-icon-paper" d="M16 10h10v12H16z"/><path class="orbit-icon-accent" d="M22 22h5M24.5 19.5v5"/></svg>',
    'team' => '<svg viewBox="0 0 32 32" focusable="false"><circle class="orbit-icon-paper" cx="12" cy="11" r="4"/><circle class="orbit-icon-paper" cx="21" cy="12" r="3"/><path class="orbit-icon-line" d="M5 25c1-5 4-8 8-8s7 3 8 8M18 18c3 0 6 2 7 6"/><path class="orbit-icon-accent" d="M22 7h6M25 4v6"/></svg>',
    'today' => '<svg viewBox="0 0 32 32" focusable="false"><path class="orbit-icon-paper" d="M7 8h18v17H7z"/><path class="orbit-icon-line" d="M7 13h18M11 6v5M21 6v5"/><path class="orbit-icon-accent-fill" d="M12 16h8v6h-8z"/></svg>',
    'user-add' => '<svg viewBox="0 0 32 32" focusable="false"><circle class="orbit-icon-paper" cx="14" cy="11" r="5"/><path class="orbit-icon-line" d="M5 26c1-5 5-8 9-8s8 3 9 8M14 16a5 5 0 1 0 0-10 5 5 0 0 0 0 10z"/><path class="orbit-icon-accent" d="M22 12h6M25 9v6"/></svg>',
];
$ribbonIcon = static function (string $name) use ($ribbonIcons): string {
    return '<span class="orbit-command-icon" aria-hidden="true">'
        . ($ribbonIcons[$name] ?? $ribbonIcons['project'])
        . '</span>';
};
$ribbonCommandContent = static function (string $icon, string $label) use ($ribbonIcon): string {
    return $ribbonIcon($icon) . '<span class="orbit-command-label">' . h($label) . '</span>';
};
?>
<!DOCTYPE html>
<html>
<head>
    <?= $this->Html->charset() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>
        <?= $cakeDescription ?>:
        <?= $this->fetch('title') ?>
    </title>
    <link rel="icon" href="<?= $this->Url->build('/favicon.svg') ?>" type="image/svg+xml">
    <meta name="csrfToken" content="<?= h((string)$this->request->getAttribute('csrfToken')) ?>">

    <?= $this->Html->css('normalize.min') ?>
    <?= $this->Html->css('/css/orbit.css?v=' . $orbitCssVersion) ?>

    <?= $this->fetch('meta') ?>
    <?= $this->fetch('css') ?>
    <?= $this->fetch('script') ?>
</head>
<body>
    <div class="orbit-app">
        <header class="orbit-topbar<?= !empty($orbitAuthenticatedAdmin) ? ' orbit-topbar-admin' : '' ?>">
            <?= $this->Html->link(
                $this->Html->image('/img/orbit-logo.svg', ['class' => 'orbit-brand-mark', 'alt' => '']) . '<span>Orbit</span>' . (!empty($orbitAuthenticatedAdmin) ? '<span class="orbit-admin-mode">Mode Administrateur</span>' : ''),
                ['controller' => 'Projects', 'action' => 'index'],
                ['class' => 'orbit-brand', 'escape' => false],
            ) ?>
            <div class="orbit-topbar-user">
                <div class="orbit-current-user">
                    <strong><?= h($currentUserName) ?></strong>
                    <span><?= h((string)$currentRole) ?></span>
                </div>
                <?= $this->Form->postLink(__('Déconnexion'), ['controller' => 'Session', 'action' => 'clearUser'], ['class' => 'orbit-clear-user']) ?>
                <?php if (!empty($orbitAuthenticatedAdmin)) : ?>
                    <?= $this->Form->create(null, ['url' => ['controller' => 'Session', 'action' => 'switchUser'], 'class' => 'orbit-user-switch']) ?>
                    <?= $this->Form->hidden('return_url', ['value' => $this->request->getRequestTarget()]) ?>
                    <?= $this->Form->select('user_id', $orbitUsers ?? [], ['empty' => __('Reprendre mon identité'), 'aria-label' => __('Impersonation')]) ?>
                    <?= $this->Form->button(__('Imiter')) ?>
                    <?= $this->Form->end() ?>
                <?php endif; ?>
            </div>
        </header>

        <nav class="orbit-ribbon" aria-label="<?= h(__('Main navigation')) ?>">
            <div class="orbit-tabs">
                <?= $this->Html->link(__('Ressources'), ['controller' => 'Employees', 'action' => 'index'], ['class' => 'orbit-tab' . ($activeTab === 'employees' ? ' is-active' : '')]) ?>
                <?= $this->Html->link(__('Projets'), ['controller' => 'Projects', 'action' => 'index'], ['class' => 'orbit-tab' . ($activeTab === 'projects' ? ' is-active' : '')]) ?>
                <?php if (!empty($orbitProjectOverviewAccess['service'])) : ?>
                    <?= $this->Html->link(__('Service'), ['controller' => 'Projects', 'action' => 'index', '?' => ['scope' => 'service']], ['class' => 'orbit-tab' . ($activeTab === 'service' ? ' is-active' : '')]) ?>
                <?php endif; ?>
                <?php if (!empty($orbitProjectOverviewAccess['department'])) : ?>
                    <?= $this->Html->link(__('Département'), ['controller' => 'Projects', 'action' => 'index', '?' => ['scope' => 'department']], ['class' => 'orbit-tab' . ($activeTab === 'department' ? ' is-active' : '')]) ?>
                <?php endif; ?>
                <?php if (!empty($orbitProjectOverviewAccess['society'])) : ?>
                    <?= $this->Html->link(__('Société'), ['controller' => 'Projects', 'action' => 'index', '?' => ['scope' => 'society']], ['class' => 'orbit-tab' . ($activeTab === 'society' ? ' is-active' : '')]) ?>
                <?php endif; ?>
                <?= $this->Html->link(__('Administration'), ['controller' => 'UserPermissions', 'action' => 'index'], ['class' => 'orbit-tab' . ($activeTab === 'administration' ? ' is-active' : '')]) ?>
                <?= $this->Html->link(__('Mon compte'), ['controller' => 'MyAccount', 'action' => 'index'], ['class' => 'orbit-tab' . ($activeTab === 'my-account' ? ' is-active' : '')]) ?>
            </div>
            <div class="orbit-ribbon-commands">
                <?php if ($activeTab === 'employees') : ?>
                    <?php if (!empty($orbitCanManageDepartment)) : ?>
                        <div class="orbit-command-group orbit-command-group-labeled" aria-label="<?= h(__('Responsable')) ?>">
                            <div class="orbit-command-set">
                                <button class="orbit-command orbit-command-large orbit-command-primary" type="button" data-modal-open="orbit-resource-modal"><?= $ribbonCommandContent('person-add', (string)__('Ajouter une ressource')) ?></button>
                                <div class="orbit-command-stack">
                            <?php if ($controller === 'Employees' && $action === 'index') : ?>
                                    <button class="orbit-command orbit-command-small" type="button" data-modal-open="orbit-roles-modal"><?= $ribbonCommandContent('role', (string)__('Gérer les rôles')) ?></button>
                            <?php endif; ?>
                            <?php if ($controller === 'Employees' && $action === 'index') : ?>
                                    <button class="orbit-command orbit-command-small" type="button" data-modal-open="orbit-teams-modal"><?= $ribbonCommandContent('team', (string)__('Gérer les équipes')) ?></button>
                            <?php endif; ?>
                                </div>
                            </div>
                            <div class="orbit-command-group-label"><?= h(__('Responsable')) ?></div>
                        </div>
                    <?php endif; ?>
                    <div class="orbit-command-group orbit-command-group-labeled" aria-label="<?= h(__('Ressource sélectionnée')) ?>" data-selected-resource-group hidden>
                        <div class="orbit-command-set">
                            <button class="orbit-command orbit-command-large" type="button" data-employee-add-role-button disabled><?= $ribbonCommandContent('role', (string)__('Ajouter un rôle')) ?></button>
                            <button class="orbit-command orbit-command-large" type="button" data-employee-add-team-button disabled><?= $ribbonCommandContent('team', (string)__('Ajouter à une équipe')) ?></button>
                            <?php if (!empty($orbitCanManageDepartment)) : ?>
                                <div class="orbit-command-stack">
                                    <button class="orbit-command orbit-command-small orbit-command-secondary" type="button" data-employee-delete-team-button disabled><?= $ribbonCommandContent('remove', (string)__('Supprimer de l’équipe')) ?></button>
                                    <button class="orbit-command orbit-command-small orbit-command-secondary" type="button" data-employee-delete-role-button disabled><?= $ribbonCommandContent('remove', (string)__('Supprimer le rôle')) ?></button>
                                    <button class="orbit-command orbit-command-small orbit-command-secondary" type="button" data-employee-archive-button data-archive-url-template="<?= h($this->Url->build(['controller' => 'Employees', 'action' => 'archive', '__ID__'])) ?>" disabled><?= $ribbonCommandContent('archive', (string)__('Archiver')) ?></button>
                                    <button class="orbit-command orbit-command-small orbit-command-danger" type="button" data-employee-delete-button data-delete-url-template="<?= h($this->Url->build(['controller' => 'Employees', 'action' => 'delete', '__ID__'])) ?>" disabled><?= $ribbonCommandContent('delete', (string)__('Supprimer')) ?></button>
                                </div>
                                <?= $this->Form->create(null, [
                                    'url' => ['controller' => 'Employees', 'action' => 'delete', 0],
                                    'id' => 'orbit-employee-delete-form',
                                    'class' => 'orbit-hidden-form',
                                ]) ?>
                                <?= $this->Form->end() ?>
                            <?php endif; ?>
                        </div>
                        <div class="orbit-command-group-label"><?= h(__('Ressource sélectionnée')) ?></div>
                    </div>
                <?php elseif ($activeTab === 'projects' || ($controller === 'Projects' && $action === 'index')) : ?>
                    <?php if ($controller === 'ProjectVersions' && $action === 'view' && isset($projectVersion)) : ?>
                        <?php
                        $projectRibbonStatusLabels = [
                            'draft' => __('Travail'),
                            'published' => __('Publiée'),
                            'archived' => __('Archivée'),
                        ];
                        ?>
                        <div class="orbit-command-group orbit-command-group-labeled" aria-label="<?= h(__('Navigation')) ?>">
                            <div class="orbit-command-set">
                                <div class="orbit-command-stack">
                                    <?= $this->Html->link($ribbonCommandContent('back', (string)__('Projets')), ['controller' => 'Projects', 'action' => 'index'], ['class' => 'orbit-command orbit-command-small', 'escape' => false]) ?>
                                    <?= $this->Html->link($ribbonCommandContent('capacity', (string)__('Capacité')), ['controller' => 'Capacity', 'action' => 'index'], ['class' => 'orbit-command orbit-command-small', 'escape' => false]) ?>
                                </div>
                            </div>
                            <div class="orbit-command-group-label"><?= h(__('Navigation')) ?></div>
                        </div>
                        <?php if (!empty($canManageProject)) : ?>
                        <div class="orbit-command-group orbit-command-group-labeled" aria-label="<?= h(__('Projet')) ?>">
                            <div class="orbit-command-set">
                                <button class="orbit-command orbit-command-large" type="button" data-modal-open="orbit-project-edit-modal"><?= $ribbonCommandContent('edit', (string)__('Modifier')) ?></button>
                                <div class="orbit-command-stack">
                                    <button class="orbit-command orbit-command-small orbit-command-secondary" type="button" data-submit-form="orbit-project-archive-form" data-confirm="<?= h(__('Archiver ce projet racine et ses enfants ? Les versions seront conservées en lecture seule.')) ?>"><?= $ribbonCommandContent('archive', (string)__('Archiver')) ?></button>
                                    <button class="orbit-command orbit-command-small orbit-command-danger" type="button" data-submit-form="orbit-project-delete-form" data-confirm="<?= h(__('Supprimer ce projet ?')) ?>"><?= $ribbonCommandContent('delete', (string)__('Supprimer')) ?></button>
                                </div>
                            </div>
                            <div class="orbit-command-group-label"><?= h(__('Projet')) ?></div>
                        </div>
                        <?php endif; ?>
                        <div class="orbit-command-group orbit-command-group-labeled orbit-command-group-wide" aria-label="<?= h(__('Version')) ?>">
                            <div class="orbit-command-set orbit-command-set-version">
                                <label class="orbit-ribbon-select-wrap">
                                    <span><?= h(__('Version')) ?></span>
                                    <select class="orbit-ribbon-select" data-project-version-switch aria-label="<?= h(__('Version du projet')) ?>">
                                        <?php foreach (($projectRibbonVersions ?? []) as $ribbonVersion) : ?>
                                            <?php
                                            $ribbonStatus = (string)$ribbonVersion->status;
                                            $ribbonLabel = ($projectRibbonStatusLabels[$ribbonStatus] ?? $ribbonStatus) . ' - ' . (string)$ribbonVersion->name;
                                            ?>
                                            <option
                                                value="<?= h($this->Url->build(['controller' => 'ProjectVersions', 'action' => 'view', $ribbonVersion->id])) ?>"
                                                <?= (int)$ribbonVersion->id === (int)$projectVersion->id ? 'selected' : '' ?>
                                            >
                                                <?= h($ribbonLabel) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </label>
                                <?php if (!empty($canManageProject)) : ?>
                                    <?php if ($projectVersion->status === 'draft') : ?>
                                        <button class="orbit-command orbit-command-large" type="button" data-modal-open="orbit-project-version-modal"><?= $ribbonCommandContent('new-version', (string)__('Nouvelle')) ?></button>
                                        <button class="orbit-command orbit-command-large" type="button" data-modal-open="orbit-project-publish-modal"><?= $ribbonCommandContent('publish', (string)__('Publier')) ?></button>
                                        <button class="orbit-command orbit-command-small orbit-command-secondary" type="button" data-submit-form="orbit-project-version-delete-form" data-confirm="<?= h(__('Supprimer cette version de travail ?')) ?>"><?= $ribbonCommandContent('remove', (string)__('Suppr. version')) ?></button>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                            <div class="orbit-command-group-label"><?= h(__('Version')) ?></div>
                        </div>
                        <?php if (!empty($canManageProject) && in_array($projectVersion->status, ['draft', 'published'], true)) : ?>
                        <div class="orbit-command-group orbit-command-group-labeled" aria-label="<?= h(__('Planning')) ?>">
                            <div class="orbit-command-set">
                                <button class="orbit-command orbit-command-large orbit-command-primary" type="button" data-project-add-root-button><?= $ribbonCommandContent('activity', (string)__('Activité')) ?></button>
                                <button class="orbit-command orbit-command-large" type="button" data-project-add-child-button disabled><?= $ribbonCommandContent('subactivity', (string)__('Sous-activité')) ?></button>
                                <div class="orbit-command-stack">
                                    <button class="orbit-command orbit-command-small" type="button" data-modal-open="orbit-project-milestone-modal"><?= $ribbonCommandContent('milestone', (string)__('Jalon')) ?></button>
                                    <button class="orbit-command orbit-command-small orbit-command-secondary" type="button" data-project-delete-activity-button disabled><?= $ribbonCommandContent('remove', (string)__('Supprimer activité')) ?></button>
                                </div>
                            </div>
                            <div class="orbit-command-group-label"><?= h(__('Planning')) ?></div>
                        </div>
                        <?php endif; ?>
                        <div class="orbit-command-group orbit-command-group-labeled" aria-label="<?= h(__('Export')) ?>">
                            <div class="orbit-command-set">
                                <?= $this->Html->link(
                                    $ribbonCommandContent('export', (string)__('Exporter Excel')),
                                    [
                                        'controller' => 'ProjectVersions',
                                        'action' => 'export',
                                        $projectVersion->id,
                                        '?' => [
                                            'grid_years_before' => $gridYearsBefore ?? 1,
                                            'grid_years_after' => $gridYearsAfter ?? 2,
                                        ],
                                    ],
                                    ['class' => 'orbit-command orbit-command-large', 'escape' => false],
                                ) ?>
                            </div>
                            <div class="orbit-command-group-label"><?= h(__('Export')) ?></div>
                        </div>
                        <div class="orbit-command-group orbit-command-group-labeled" aria-label="<?= h(__('Affichage')) ?>">
                            <div class="orbit-command-set">
                                <div class="orbit-command-stack">
                                    <button class="orbit-command orbit-command-small" type="button" data-grid-today><?= $ribbonCommandContent('today', (string)__('Aujourd’hui')) ?></button>
                                    <button class="orbit-command orbit-command-small" type="button" data-grid-shift="previous"><?= $ribbonCommandContent('previous', (string)__('Avant')) ?></button>
                                    <button class="orbit-command orbit-command-small" type="button" data-grid-shift="next"><?= $ribbonCommandContent('next', (string)__('Après')) ?></button>
                                </div>
                            </div>
                            <div class="orbit-command-group-label"><?= h(__('Affichage')) ?></div>
                        </div>
                    <?php else : ?>
                        <div class="orbit-command-group orbit-command-group-labeled" aria-label="<?= h(__('Projets')) ?>">
                            <div class="orbit-command-set">
                                <?= $this->Html->link($ribbonCommandContent('new-project', (string)__('Nouveau projet')), ['controller' => 'Projects', 'action' => 'add'], ['class' => 'orbit-command orbit-command-large orbit-command-primary', 'escape' => false]) ?>
                                <?= $this->Html->link($ribbonCommandContent('capacity', (string)__('Capacité')), ['controller' => 'Capacity', 'action' => 'index'], ['class' => 'orbit-command orbit-command-small', 'escape' => false]) ?>
                                <?php if (!empty($orbitCanAdmin)) : ?>
                                    <?= $this->Html->link($ribbonCommandContent('archive', (string)__('Corbeille')), ['controller' => 'Projects', 'action' => 'trash'], ['class' => 'orbit-command orbit-command-small', 'escape' => false]) ?>
                                <?php endif; ?>
                            </div>
                            <div class="orbit-command-group-label"><?= h(__('Projets')) ?></div>
                        </div>
                        <?php if ($controller === 'Projects' && $action === 'index') : ?>
                        <div class="orbit-command-group orbit-command-group-labeled" aria-label="<?= h(__('Projet sélectionné')) ?>">
                            <div class="orbit-command-set">
                                <button class="orbit-command orbit-command-large" type="button" data-project-list-command="open" disabled><?= $ribbonCommandContent('project', (string)__('Ouvrir')) ?></button>
                                <button class="orbit-command orbit-command-large" type="button" data-project-list-command="edit" disabled><?= $ribbonCommandContent('edit', (string)__('Modifier')) ?></button>
                                <div class="orbit-command-stack">
                                    <button class="orbit-command orbit-command-small" type="button" data-project-list-command="create-version" disabled><?= $ribbonCommandContent('new-version', (string)__('Nouvelle version')) ?></button>
                                    <button class="orbit-command orbit-command-small orbit-command-secondary" type="button" data-project-list-command="archive" disabled><?= $ribbonCommandContent('archive', (string)__('Archiver')) ?></button>
                                    <button class="orbit-command orbit-command-small orbit-command-danger" type="button" data-project-list-command="delete" disabled><?= $ribbonCommandContent('delete', (string)__('Supprimer')) ?></button>
                                </div>
                            </div>
                            <div class="orbit-command-group-label"><?= h(__('Projet sélectionné')) ?></div>
                        </div>
                        <div class="orbit-command-group orbit-command-group-labeled" aria-label="<?= h(__('Affichage')) ?>">
                            <div class="orbit-command-set">
                                <button class="orbit-command orbit-command-large" type="button" data-project-filter-toggle aria-expanded="false"><?= $ribbonCommandContent('filter', (string)__('Filtres')) ?></button>
                            </div>
                            <div class="orbit-command-group-label"><?= h(__('Affichage')) ?></div>
                        </div>
                        <?php endif; ?>
                    <?php endif; ?>
                <?php elseif ($activeTab === 'service') : ?>
                    <?php if (!empty($orbitCanAdmin)) : ?>
                    <div class="orbit-command-group orbit-command-group-labeled" aria-label="<?= h(__('Services')) ?>">
                        <div class="orbit-command-set">
                            <?= $this->Html->link($ribbonCommandContent('service', (string)__('Nouveau service')), ['controller' => 'Services', 'action' => 'add'], ['class' => 'orbit-command orbit-command-large orbit-command-primary', 'escape' => false]) ?>
                        </div>
                        <div class="orbit-command-group-label"><?= h(__('Services')) ?></div>
                    </div>
                    <?php endif; ?>
                    <?php if ($controller === 'Services' && $action === 'index') : ?>
                    <div class="orbit-command-group orbit-command-group-labeled" aria-label="<?= h(__('Service sélectionné')) ?>">
                        <div class="orbit-command-set">
                            <button class="orbit-command orbit-command-large" type="button" data-service-list-command="open" disabled><?= $ribbonCommandContent('service', (string)__('Ouvrir')) ?></button>
                            <button class="orbit-command orbit-command-large" type="button" data-service-list-command="capacity" disabled><?= $ribbonCommandContent('capacity', (string)__('Capacité')) ?></button>
                            <div class="orbit-command-stack">
                                <button class="orbit-command orbit-command-small" type="button" data-service-list-command="projects" disabled><?= $ribbonCommandContent('project', (string)__('Projets')) ?></button>
                                <button class="orbit-command orbit-command-small" type="button" data-service-list-command="edit" disabled><?= $ribbonCommandContent('edit', (string)__('Modifier')) ?></button>
                                <button class="orbit-command orbit-command-small orbit-command-danger" type="button" data-service-list-command="delete" disabled><?= $ribbonCommandContent('delete', (string)__('Supprimer')) ?></button>
                            </div>
                        </div>
                        <div class="orbit-command-group-label"><?= h(__('Service sélectionné')) ?></div>
                    </div>
                    <div class="orbit-command-group orbit-command-group-labeled" aria-label="<?= h(__('Affichage')) ?>">
                        <div class="orbit-command-set">
                            <button class="orbit-command orbit-command-large" type="button" data-service-filter-toggle aria-expanded="false"><?= $ribbonCommandContent('filter', (string)__('Filtres')) ?></button>
                        </div>
                        <div class="orbit-command-group-label"><?= h(__('Affichage')) ?></div>
                    </div>
                    <?php endif; ?>
                <?php elseif ($activeTab === 'department') : ?>
                    <div class="orbit-command-group orbit-command-group-labeled" aria-label="<?= h(__('Département')) ?>">
                        <div class="orbit-command-set">
                            <?= $this->Html->link($ribbonCommandContent('capacity', (string)__('Capacité')), ['controller' => 'Capacity', 'action' => 'index'], ['class' => 'orbit-command orbit-command-large orbit-command-primary', 'escape' => false]) ?>
                            <?= $this->Html->link($ribbonCommandContent('project', (string)__('Projets')), ['controller' => 'Projects', 'action' => 'index'], ['class' => 'orbit-command orbit-command-small', 'escape' => false]) ?>
                        </div>
                        <div class="orbit-command-group-label"><?= h(__('Département')) ?></div>
                    </div>
                <?php elseif ($activeTab === 'society') : ?>
                    <div class="orbit-command-group orbit-command-group-labeled" aria-label="<?= h(__('Société')) ?>">
                        <div class="orbit-command-set">
                            <?= $this->Html->link($ribbonCommandContent('new-project', (string)__('Nouveau projet')), ['controller' => 'Projects', 'action' => 'add'], ['class' => 'orbit-command orbit-command-large orbit-command-primary', 'escape' => false]) ?>
                            <div class="orbit-command-stack">
                                <?= $this->Html->link($ribbonCommandContent('capacity', (string)__('Capacité')), ['controller' => 'Capacity', 'action' => 'index'], ['class' => 'orbit-command orbit-command-small', 'escape' => false]) ?>
                                <?= $this->Html->link($ribbonCommandContent('project', (string)__('Projets')), ['controller' => 'Projects', 'action' => 'index'], ['class' => 'orbit-command orbit-command-small', 'escape' => false]) ?>
                            </div>
                        </div>
                        <div class="orbit-command-group-label"><?= h(__('Société')) ?></div>
                    </div>
                <?php else : ?>
                    <div class="orbit-command-group orbit-command-group-labeled" aria-label="<?= h(__('Création')) ?>">
                        <div class="orbit-command-set">
                            <button class="orbit-command orbit-command-large orbit-command-primary" type="button" data-modal-open="admin-user-add"><?= $ribbonCommandContent('user-add', (string)__('Ajouter un utilisateur')) ?></button>
                            <div class="orbit-command-stack">
                                <button class="orbit-command orbit-command-small" type="button" data-modal-open="admin-service-add"><?= $ribbonCommandContent('service', (string)__('Ajouter un service')) ?></button>
                                <button class="orbit-command orbit-command-small" type="button" data-modal-open="admin-department-add"><?= $ribbonCommandContent('department', (string)__('Ajouter un département')) ?></button>
                            </div>
                        </div>
                        <div class="orbit-command-group-label"><?= h(__('Création')) ?></div>
                    </div>
                <?php endif; ?>
            </div>
        </nav>
        <?php // phpcs:enable Generic.Files.LineLength.TooLong ?>

        <main class="orbit-main">
            <section class="orbit-workspace">
            <?= $this->Flash->render() ?>
            <?= $this->fetch('content') ?>
            </section>
        </main>
    </div>
    <script>
    (() => {
        const openButtons = document.querySelectorAll('[data-modal-open]');
        const openModal = (modalId) => {
            const modal = document.getElementById(modalId);
            if (!modal) {
                return false;
            }

            modal.classList.add('is-open');
            modal.setAttribute('aria-hidden', 'false');
            document.body.classList.add('orbit-modal-active');
            modal.querySelector('input, select, textarea, button, a')?.focus();

            return true;
        };
        const closeModal = (modal) => {
            modal.classList.remove('is-open');
            modal.setAttribute('aria-hidden', 'true');
            if (!document.querySelector('.orbit-modal.is-open')) {
                document.body.classList.remove('orbit-modal-active');
            }
        };

        openButtons.forEach((button) => {
            button.addEventListener('click', () => {
                openModal(button.dataset.modalOpen);
            });
        });

        document.querySelectorAll('[data-submit-form]').forEach((button) => {
            button.addEventListener('click', () => {
                const form = document.getElementById(button.dataset.submitForm || '');
                if (!form) {
                    return;
                }
                const confirmation = button.dataset.confirm || '';
                if (confirmation && !window.confirm(confirmation)) {
                    return;
                }
                form.submit();
            });
        });

        document.querySelectorAll('[data-project-version-switch]').forEach((select) => {
            select.addEventListener('change', () => {
                if (select.value) {
                    window.location.assign(select.value);
                }
            });
        });

        const requestedModal = new URLSearchParams(window.location.search).get('open_modal');
        if (requestedModal && openModal(requestedModal)) {
            const cleanUrl = new URL(window.location.href);
            cleanUrl.searchParams.delete('open_modal');
            window.history.replaceState({}, '', cleanUrl);
        }

        document.querySelectorAll('[data-team-department-select]').forEach((select) => {
            select.addEventListener('change', () => {
                if (select.value === '') {
                    return;
                }
                const form = select.closest('form');
                const serviceSelect = form?.querySelector('[data-team-service-select]');
                if (serviceSelect) {
                    serviceSelect.value = '';
                }
            });
        });

        document.querySelectorAll('[data-team-service-select]').forEach((select) => {
            select.addEventListener('change', () => {
                if (select.value === '') {
                    return;
                }
                const form = select.closest('form');
                const departmentSelect = form?.querySelector('[data-team-department-select]');
                if (departmentSelect) {
                    departmentSelect.value = '';
                }
            });
        });

        document.querySelectorAll('[data-modal-close]').forEach((button) => {
            button.addEventListener('click', () => {
                const modal = button.closest('.orbit-modal');
                if (modal) {
                    closeModal(modal);
                }
            });
        });

        document.addEventListener('keydown', (event) => {
            if (event.key !== 'Escape') {
                return;
            }

            document.querySelectorAll('.orbit-modal.is-open').forEach(closeModal);
        });

        <?php if ($activeTab === 'employees') : ?>
            const selectedResourceGroup = document.querySelector('[data-selected-resource-group]');
            const addTeamButton = document.querySelector('[data-employee-add-team-button]');
            const addRoleButton = document.querySelector('[data-employee-add-role-button]');
            const deleteTeamButton = document.querySelector('[data-employee-delete-team-button]');
            const deleteRoleButton = document.querySelector('[data-employee-delete-role-button]');
            const archiveButton = document.querySelector('[data-employee-archive-button]');
            const archiveForm = document.getElementById('orbit-employee-archive-form');
            const archiveName = document.querySelector('[data-employee-archive-name]');
            const deleteButton = document.querySelector('[data-employee-delete-button]');
            const deleteForm = document.getElementById('orbit-employee-delete-form');
            const csrfToken = document.querySelector('meta[name="csrfToken"]')?.getAttribute('content') || '';

            let selectedEmployee = null;

            window.addEventListener('orbit:employee-selected', (event) => {
                selectedEmployee = event.detail;
                if (selectedResourceGroup) {
                    selectedResourceGroup.hidden = !selectedEmployee?.employeeId;
                }
                if (addTeamButton) {
                    addTeamButton.disabled = !selectedEmployee?.employeeId;
                }
                if (addRoleButton) {
                    addRoleButton.disabled = !selectedEmployee?.employeeTeamAssignmentId;
                }
                if (deleteTeamButton) {
                    deleteTeamButton.disabled = !selectedEmployee?.deleteTeamUrl;
                }
                if (deleteRoleButton) {
                    const hasRoleSelection = selectedEmployee?.roleId || selectedEmployee?.roleAssignmentId;
                    deleteRoleButton.disabled = !selectedEmployee?.deleteRoleUrl || !hasRoleSelection;
                }
                if (archiveButton) {
                    archiveButton.disabled = !selectedEmployee?.employeeId;
                }
                if (deleteButton) {
                    deleteButton.disabled = !selectedEmployee?.employeeId;
                }
                if (selectedEmployee?.employeeName) {
                    addTeamButton?.setAttribute('title', `Ajouter ${selectedEmployee.employeeName} à une équipe`);
                    if (selectedEmployee.employeeTeamName) {
                        const roleTitle = `Ajouter un rôle à ${selectedEmployee.employeeName}`
                            + ` dans ${selectedEmployee.employeeTeamName}`;
                        addRoleButton?.setAttribute(
                            'title',
                            roleTitle,
                        );
                    } else {
                        addRoleButton?.setAttribute('title', 'Sélectionnez une ligne d’équipe pour ajouter un rôle');
                    }
                    if (selectedEmployee.employeeTeamName) {
                        deleteTeamButton?.setAttribute(
                            'title',
                            `Supprimer ${selectedEmployee.employeeName} de ${selectedEmployee.employeeTeamName}`,
                        );
                    }
                    if (selectedEmployee.roleName) {
                        deleteRoleButton?.setAttribute(
                            'title',
                            `Supprimer le rôle ${selectedEmployee.roleName} de ${selectedEmployee.employeeName}`,
                        );
                    }
                    archiveButton?.setAttribute('title', `Archiver ${selectedEmployee.employeeName}`);
                    deleteButton?.setAttribute('title', `Supprimer ${selectedEmployee.employeeName}`);
                }
            });

            const deleteSelectedAssignment = async (url, message, payload) => {
                if (!url) {
                    return;
                }
                if (!window.confirm(message || 'Supprimer cette affectation ?')) {
                    return;
                }

                const response = await fetch(url, {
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
                    window.alert(data.message || 'Suppression impossible');
                    return;
                }

                window.location.reload();
            };

            addTeamButton?.addEventListener('click', () => {
                if (!selectedEmployee?.employeeId) {
                    return;
                }

                openModal(`orbit-employee-team-add-${selectedEmployee.employeeId}`);
            });

            addRoleButton?.addEventListener('click', () => {
                if (!selectedEmployee?.employeeTeamAssignmentId) {
                    return;
                }

                openModal(`orbit-employee-role-add-${selectedEmployee.employeeTeamAssignmentId}`);
            });

            deleteTeamButton?.addEventListener('click', () => {
                if (!selectedEmployee?.employeeTeamAssignmentId) {
                    return;
                }

                deleteSelectedAssignment(selectedEmployee.deleteTeamUrl, selectedEmployee.deleteTeamMessage, {
                    employee_id: selectedEmployee.employeeId,
                    employee_team_assignment_id: selectedEmployee.employeeTeamAssignmentId,
                });
            });

            deleteRoleButton?.addEventListener('click', () => {
                const hasRoleSelection = selectedEmployee?.roleId || selectedEmployee?.roleAssignmentId;
                if (!selectedEmployee?.employeeTeamAssignmentId || !hasRoleSelection) {
                    return;
                }

                deleteSelectedAssignment(selectedEmployee.deleteRoleUrl, selectedEmployee.deleteRoleMessage, {
                    employee_id: selectedEmployee.employeeId,
                    employee_team_assignment_id: selectedEmployee.employeeTeamAssignmentId,
                    role_assignment_id: selectedEmployee.roleAssignmentId,
                    role_id: selectedEmployee.roleId,
                });
            });

            archiveButton?.addEventListener('click', () => {
                if (!selectedEmployee?.employeeId || !archiveForm) {
                    return;
                }

                archiveForm.action = archiveButton.dataset.archiveUrlTemplate.replace(
                    '__ID__',
                    selectedEmployee.employeeId,
                );
                if (archiveName) {
                    archiveName.textContent = selectedEmployee.employeeName || '';
                }
                openModal('orbit-employee-archive-modal');
            });

            deleteButton?.addEventListener('click', () => {
                if (!selectedEmployee?.employeeId || !deleteForm) {
                    return;
                }
                if (!window.confirm(`Supprimer ${selectedEmployee.employeeName || 'cette ressource'} ?`)) {
                    return;
                }

                deleteForm.action = deleteButton.dataset.deleteUrlTemplate.replace(
                    '__ID__',
                    selectedEmployee.employeeId,
                );
                deleteForm.submit();
            });
        <?php endif; ?>
    })();
    </script>
</body>
</html>
