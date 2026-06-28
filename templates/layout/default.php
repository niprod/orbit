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
                        <div class="orbit-command-group">
                            <button class="orbit-command orbit-command-primary" type="button" data-modal-open="orbit-resource-modal"><span class="orbit-command-icon">+</span><span><?= h(__('Ajouter une ressource')) ?></span></button>
                            <?php if ($controller === 'Employees' && $action === 'index') : ?>
                                <button class="orbit-command" type="button" data-modal-open="orbit-roles-modal"><span class="orbit-command-icon">R</span><span><?= h(__('Gérer les rôles')) ?></span></button>
                            <?php endif; ?>
                            <?php if ($controller === 'Employees' && $action === 'index') : ?>
                            <button class="orbit-command" type="button" data-modal-open="orbit-teams-modal"><span class="orbit-command-icon">E</span><span><?= h(__('Gérer les équipes')) ?></span></button>
                            <?php endif; ?>
                            <button class="orbit-command orbit-command-secondary" type="button" data-employee-delete-button data-delete-url-template="<?= h($this->Url->build(['controller' => 'Employees', 'action' => 'delete', '__ID__'])) ?>" disabled><span class="orbit-command-icon">-</span><span><?= h(__('Supprimer')) ?></span></button>
                            <?= $this->Form->create(null, [
                                'url' => ['controller' => 'Employees', 'action' => 'delete', 0],
                                'id' => 'orbit-employee-delete-form',
                                'class' => 'orbit-hidden-form',
                            ]) ?>
                            <?= $this->Form->end() ?>
                        </div>
                    <?php endif; ?>
                <?php elseif ($activeTab === 'projects') : ?>
                    <div class="orbit-command-group">
                        <?= $this->Html->link('<span class="orbit-command-icon">+</span><span>' . __('Nouveau projet') . '</span>', ['controller' => 'Projects', 'action' => 'add'], ['class' => 'orbit-command orbit-command-primary', 'escape' => false]) ?>
                        <?= $this->Html->link('<span class="orbit-command-icon">C</span><span>' . __('Capacité') . '</span>', ['controller' => 'Capacity', 'action' => 'index'], ['class' => 'orbit-command', 'escape' => false]) ?>
                    </div>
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
            const deleteButton = document.querySelector('[data-employee-delete-button]');
            const deleteForm = document.getElementById('orbit-employee-delete-form');
            if (!deleteButton || !deleteForm) {
                return;
            }

            let selectedEmployee = null;

            window.addEventListener('orbit:employee-selected', (event) => {
                selectedEmployee = event.detail;
                deleteButton.disabled = !selectedEmployee?.employeeId;
                if (selectedEmployee?.employeeName) {
                    deleteButton.setAttribute('title', `Supprimer ${selectedEmployee.employeeName}`);
                }
            });

            deleteButton.addEventListener('click', () => {
                if (!selectedEmployee?.employeeId) {
                    return;
                }

                if (!window.confirm(`Supprimer ${selectedEmployee.employeeName} ?`)) {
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
