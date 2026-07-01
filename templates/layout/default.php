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
        $activeTab = $controller === 'Projects' && $action === 'index' && $scope === 'society'
            ? 'society'
            : 'projects';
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
    default:
        $activeTab = 'projects';
}
$currentUserName = !empty($orbitCurrentUser)
    ? trim($orbitCurrentUser->first_name . ' ' . $orbitCurrentUser->last_name)
    : __('No user selected');
$currentRole = $orbitCurrentPermission !== null ? $orbitCurrentPermission->role : __('Development mode');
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
    <?= $this->Html->meta('icon') ?>
    <meta name="csrfToken" content="<?= h((string)$this->request->getAttribute('csrfToken')) ?>">

    <?= $this->Html->css(['normalize.min', 'orbit']) ?>

    <?= $this->fetch('meta') ?>
    <?= $this->fetch('css') ?>
    <?= $this->fetch('script') ?>
</head>
<body>
    <div class="orbit-app">
        <header class="orbit-topbar">
            <?= $this->Html->link(
                '<span class="orbit-brand-mark">O</span><span>Orbit</span>',
                ['controller' => 'Projects', 'action' => 'index'],
                ['class' => 'orbit-brand', 'escape' => false],
            ) ?>
            <div class="orbit-topbar-user">
                <div class="orbit-current-user">
                    <strong><?= h($currentUserName) ?></strong>
                    <span><?= h((string)$currentRole) ?></span>
                </div>
                <?php if (!empty($orbitCurrentUser)) : ?>
                    <?= $this->Form->postLink(__('Clear'), ['controller' => 'Session', 'action' => 'clearUser'], ['class' => 'orbit-clear-user']) ?>
                <?php endif; ?>
                <?= $this->Form->create(null, ['url' => ['controller' => 'Session', 'action' => 'switchUser'], 'class' => 'orbit-user-switch']) ?>
                <?= $this->Form->hidden('return_url', ['value' => $this->request->getRequestTarget()]) ?>
                <?= $this->Form->select('user_id', $orbitUsers ?? [], ['empty' => __('Select user'), 'value' => $orbitCurrentUser !== null ? $orbitCurrentUser->id : null, 'aria-label' => __('Current user')]) ?>
                <?= $this->Form->button(__('Use')) ?>
                <?= $this->Form->end() ?>
            </div>
        </header>

        <nav class="orbit-ribbon" aria-label="<?= h(__('Main navigation')) ?>">
            <div class="orbit-tabs">
                <?= $this->Html->link(__('Ressources'), ['controller' => 'Employees', 'action' => 'index'], ['class' => 'orbit-tab' . ($activeTab === 'employees' ? ' is-active' : '')]) ?>
                <?= $this->Html->link(__('Projets'), ['controller' => 'Projects', 'action' => 'index'], ['class' => 'orbit-tab' . ($activeTab === 'projects' ? ' is-active' : '')]) ?>
                <?= $this->Html->link(__('Service'), ['controller' => 'Services', 'action' => 'index'], ['class' => 'orbit-tab' . ($activeTab === 'service' ? ' is-active' : '')]) ?>
                <?= $this->Html->link(__('Département'), ['controller' => 'Capacity', 'action' => 'index'], ['class' => 'orbit-tab' . ($activeTab === 'department' ? ' is-active' : '')]) ?>
                <?= $this->Html->link(__('Société'), ['controller' => 'Projects', 'action' => 'index', '?' => ['scope' => 'society']], ['class' => 'orbit-tab' . ($activeTab === 'society' ? ' is-active' : '')]) ?>
                <?= $this->Html->link(__('Administration'), ['controller' => 'UserPermissions', 'action' => 'index'], ['class' => 'orbit-tab' . ($activeTab === 'administration' ? ' is-active' : '')]) ?>
            </div>
            <div class="orbit-ribbon-commands">
                <?php if ($activeTab === 'employees') : ?>
                    <?php if (!empty($orbitCanManageDepartment)) : ?>
                        <div class="orbit-command-group orbit-command-group-labeled" aria-label="<?= h(__('Responsable')) ?>">
                            <div class="orbit-command-set">
                                <button class="orbit-command orbit-command-primary" type="button" data-modal-open="orbit-resource-modal"><span class="orbit-command-icon">+</span><span><?= h(__('Ajouter une ressource')) ?></span></button>
                            <?php if ($controller === 'Employees' && $action === 'index') : ?>
                                <button class="orbit-command" type="button" data-modal-open="orbit-roles-modal"><span class="orbit-command-icon">R</span><span><?= h(__('Gérer les rôles')) ?></span></button>
                            <?php endif; ?>
                            <?php if ($controller === 'Employees' && $action === 'index') : ?>
                            <button class="orbit-command" type="button" data-modal-open="orbit-teams-modal"><span class="orbit-command-icon">E</span><span><?= h(__('Gérer les équipes')) ?></span></button>
                            <?php endif; ?>
                            </div>
                            <div class="orbit-command-group-label"><?= h(__('Responsable')) ?></div>
                        </div>
                    <?php endif; ?>
                    <div class="orbit-command-group orbit-command-group-labeled" aria-label="<?= h(__('Ressource sélectionnée')) ?>" data-selected-resource-group hidden>
                        <div class="orbit-command-set">
                            <button class="orbit-command" type="button" data-employee-add-role-button disabled><span class="orbit-command-icon">+</span><span><?= h(__('Ajouter un rôle')) ?></span></button>
                            <button class="orbit-command" type="button" data-employee-add-team-button disabled><span class="orbit-command-icon">+</span><span><?= h(__('Ajouter à une équipe')) ?></span></button>
                            <?php if (!empty($orbitCanManageDepartment)) : ?>
                                <button class="orbit-command orbit-command-secondary" type="button" data-employee-delete-team-button disabled><span class="orbit-command-icon">-</span><span><?= h(__('Supprimer de l’équipe')) ?></span></button>
                                <button class="orbit-command orbit-command-secondary" type="button" data-employee-delete-role-button disabled><span class="orbit-command-icon">-</span><span><?= h(__('Supprimer le rôle')) ?></span></button>
                                <button class="orbit-command orbit-command-secondary" type="button" data-employee-archive-button data-archive-url-template="<?= h($this->Url->build(['controller' => 'Employees', 'action' => 'archive', '__ID__'])) ?>" disabled><span class="orbit-command-icon">A</span><span><?= h(__('Archiver')) ?></span></button>
                                <button class="orbit-command orbit-command-danger" type="button" data-employee-delete-button data-delete-url-template="<?= h($this->Url->build(['controller' => 'Employees', 'action' => 'delete', '__ID__'])) ?>" disabled><span class="orbit-command-icon">x</span><span><?= h(__('Supprimer')) ?></span></button>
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
                <?php elseif ($activeTab === 'projects') : ?>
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
                                <?= $this->Html->link('<span class="orbit-command-icon">←</span><span>' . __('Projets') . '</span>', ['controller' => 'Projects', 'action' => 'index'], ['class' => 'orbit-command', 'escape' => false]) ?>
                                <?= $this->Html->link('<span class="orbit-command-icon">C</span><span>' . __('Capacité') . '</span>', ['controller' => 'Capacity', 'action' => 'index'], ['class' => 'orbit-command', 'escape' => false]) ?>
                            </div>
                            <div class="orbit-command-group-label"><?= h(__('Navigation')) ?></div>
                        </div>
                        <?php if (!empty($canManageProject)) : ?>
                        <div class="orbit-command-group orbit-command-group-labeled" aria-label="<?= h(__('Projet')) ?>">
                            <div class="orbit-command-set">
                                <button class="orbit-command" type="button" data-modal-open="orbit-project-edit-modal"><span class="orbit-command-icon">P</span><span><?= h(__('Modifier')) ?></span></button>
                                <button class="orbit-command orbit-command-secondary" type="button" data-submit-form="orbit-project-archive-form" data-confirm="<?= h(__('Archiver ce projet ? Les versions non publiées seront supprimées.')) ?>"><span class="orbit-command-icon">A</span><span><?= h(__('Archiver')) ?></span></button>
                                <button class="orbit-command orbit-command-danger" type="button" data-submit-form="orbit-project-delete-form" data-confirm="<?= h(__('Supprimer ce projet ?')) ?>"><span class="orbit-command-icon">x</span><span><?= h(__('Supprimer')) ?></span></button>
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
                                    <button class="orbit-command" type="button" data-modal-open="orbit-project-version-modal"><span class="orbit-command-icon">+</span><span><?= h(__('Nouvelle')) ?></span></button>
                                    <?php if ($projectVersion->status === 'draft') : ?>
                                        <button class="orbit-command" type="button" data-modal-open="orbit-project-publish-modal"><span class="orbit-command-icon">✓</span><span><?= h(__('Publier')) ?></span></button>
                                        <button class="orbit-command orbit-command-secondary" type="button" data-submit-form="orbit-project-version-delete-form" data-confirm="<?= h(__('Supprimer cette version de travail ?')) ?>"><span class="orbit-command-icon">-</span><span><?= h(__('Suppr. version')) ?></span></button>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                            <div class="orbit-command-group-label"><?= h(__('Version')) ?></div>
                        </div>
                        <?php if (!empty($canManageProject) && $projectVersion->status === 'draft') : ?>
                        <div class="orbit-command-group orbit-command-group-labeled" aria-label="<?= h(__('Planning')) ?>">
                            <div class="orbit-command-set">
                                <button class="orbit-command orbit-command-primary" type="button" data-project-add-root-button><span class="orbit-command-icon">+</span><span><?= h(__('Activité')) ?></span></button>
                                <button class="orbit-command" type="button" data-project-add-child-button disabled><span class="orbit-command-icon">+</span><span><?= h(__('Sous-activité')) ?></span></button>
                                <button class="orbit-command" type="button" data-modal-open="orbit-project-milestone-modal"><span class="orbit-command-icon">J</span><span><?= h(__('Jalon')) ?></span></button>
                                <button class="orbit-command orbit-command-secondary" type="button" data-project-delete-activity-button disabled><span class="orbit-command-icon">-</span><span><?= h(__('Supprimer activité')) ?></span></button>
                            </div>
                            <div class="orbit-command-group-label"><?= h(__('Planning')) ?></div>
                        </div>
                        <?php endif; ?>
                        <div class="orbit-command-group orbit-command-group-labeled" aria-label="<?= h(__('Affichage')) ?>">
                            <div class="orbit-command-set">
                                <button class="orbit-command" type="button" data-grid-today><span class="orbit-command-icon">T</span><span><?= h(__('Aujourd’hui')) ?></span></button>
                                <button class="orbit-command" type="button" data-grid-shift="previous"><span class="orbit-command-icon">←</span><span><?= h(__('Avant')) ?></span></button>
                                <button class="orbit-command" type="button" data-grid-shift="next"><span class="orbit-command-icon">→</span><span><?= h(__('Après')) ?></span></button>
                            </div>
                            <div class="orbit-command-group-label"><?= h(__('Affichage')) ?></div>
                        </div>
                    <?php else : ?>
                        <div class="orbit-command-group">
                            <?= $this->Html->link('<span class="orbit-command-icon">+</span><span>' . __('Nouveau projet') . '</span>', ['controller' => 'Projects', 'action' => 'add'], ['class' => 'orbit-command orbit-command-primary', 'escape' => false]) ?>
                            <?= $this->Html->link('<span class="orbit-command-icon">C</span><span>' . __('Capacité') . '</span>', ['controller' => 'Capacity', 'action' => 'index'], ['class' => 'orbit-command', 'escape' => false]) ?>
                        </div>
                    <?php endif; ?>
                <?php elseif ($activeTab === 'service') : ?>
                    <div class="orbit-command-group">
                        <?= $this->Html->link('<span class="orbit-command-icon">+</span><span>' . __('Nouveau projet') . '</span>', ['controller' => 'Projects', 'action' => 'add'], ['class' => 'orbit-command orbit-command-primary', 'escape' => false]) ?>
                        <?= $this->Html->link('<span class="orbit-command-icon">P</span><span>' . __('Projets') . '</span>', ['controller' => 'Projects', 'action' => 'index'], ['class' => 'orbit-command', 'escape' => false]) ?>
                    </div>
                <?php elseif ($activeTab === 'department') : ?>
                    <div class="orbit-command-group">
                        <?= $this->Html->link('<span class="orbit-command-icon">C</span><span>' . __('Capacité') . '</span>', ['controller' => 'Capacity', 'action' => 'index'], ['class' => 'orbit-command orbit-command-primary', 'escape' => false]) ?>
                        <?= $this->Html->link('<span class="orbit-command-icon">P</span><span>' . __('Projets') . '</span>', ['controller' => 'Projects', 'action' => 'index'], ['class' => 'orbit-command', 'escape' => false]) ?>
                    </div>
                <?php elseif ($activeTab === 'society') : ?>
                    <div class="orbit-command-group">
                        <?= $this->Html->link('<span class="orbit-command-icon">+</span><span>' . __('Nouveau projet') . '</span>', ['controller' => 'Projects', 'action' => 'add'], ['class' => 'orbit-command orbit-command-primary', 'escape' => false]) ?>
                        <?= $this->Html->link('<span class="orbit-command-icon">C</span><span>' . __('Capacité') . '</span>', ['controller' => 'Capacity', 'action' => 'index'], ['class' => 'orbit-command', 'escape' => false]) ?>
                        <?= $this->Html->link('<span class="orbit-command-icon">P</span><span>' . __('Projets') . '</span>', ['controller' => 'Projects', 'action' => 'index'], ['class' => 'orbit-command', 'escape' => false]) ?>
                    </div>
                <?php else : ?>
                    <div class="orbit-command-group">
                        <button class="orbit-command orbit-command-primary" type="button" data-modal-open="admin-user-add"><span class="orbit-command-icon">+</span><span><?= h(__('Ajouter un Utilisateur')) ?></span></button>
                        <button class="orbit-command" type="button" data-modal-open="admin-service-add"><span class="orbit-command-icon">+</span><span><?= h(__('Ajouter un Service')) ?></span></button>
                        <button class="orbit-command" type="button" data-modal-open="admin-department-add"><span class="orbit-command-icon">+</span><span><?= h(__('Ajouter un Département')) ?></span></button>
                    </div>
                <?php endif; ?>
            </div>
        </nav>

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
                    deleteRoleButton.disabled = !selectedEmployee?.deleteRoleUrl || (!selectedEmployee?.roleId && !selectedEmployee?.roleAssignmentId);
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
                        addRoleButton?.setAttribute('title', `Ajouter un rôle à ${selectedEmployee.employeeName} dans ${selectedEmployee.employeeTeamName}`);
                    } else {
                        addRoleButton?.setAttribute('title', 'Sélectionnez une ligne d’équipe pour ajouter un rôle');
                    }
                    if (selectedEmployee.employeeTeamName) {
                        deleteTeamButton?.setAttribute('title', `Supprimer ${selectedEmployee.employeeName} de ${selectedEmployee.employeeTeamName}`);
                    }
                    if (selectedEmployee.roleName) {
                        deleteRoleButton?.setAttribute('title', `Supprimer le rôle ${selectedEmployee.roleName} de ${selectedEmployee.employeeName}`);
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
                if (!selectedEmployee?.employeeTeamAssignmentId || (!selectedEmployee?.roleId && !selectedEmployee?.roleAssignmentId)) {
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

                archiveForm.action = archiveButton.dataset.archiveUrlTemplate.replace('__ID__', selectedEmployee.employeeId);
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

                deleteForm.action = deleteButton.dataset.deleteUrlTemplate.replace('__ID__', selectedEmployee.employeeId);
                deleteForm.submit();
            });
        <?php endif; ?>
    })();
    </script>
</body>
</html>
