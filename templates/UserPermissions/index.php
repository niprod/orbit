<?php
/**
 * @var \Cake\Collection\CollectionInterface|\Cake\Datasource\ResultSetInterface $users
 * @var \Cake\Collection\CollectionInterface|\Cake\Datasource\ResultSetInterface $departments
 * @var \Cake\Collection\CollectionInterface|\Cake\Datasource\ResultSetInterface $services
 * @var iterable<\App\Model\Entity\UserPermission> $userPermissions
 * @var \Cake\Collection\CollectionInterface|string[] $userOptions
 * @var \Cake\Collection\CollectionInterface|string[] $departmentOptions
 * @var \Cake\Collection\CollectionInterface|string[] $serviceOptions
 * @var \App\Model\Entity\User $newUser
 * @var \App\Model\Entity\Department $newDepartment
 * @var \App\Model\Entity\Service $newService
 * @var \App\Model\Entity\UserPermission $newUserPermission
 * @var array<string, string> $roleOptions
 * @var array<string, string> $scopeOptions
 * @var array<string, string> $visibilityOptions
 * @var array<string, array> $deleteImpacts
 */

$returnUrl = $this->request->getRequestTarget();

$renderModal = function (string $id, string $title, callable $content): void {
    ?>
    <div id="<?= h($id) ?>" class="orbit-modal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="<?= h($id) ?>-title">
        <button class="orbit-modal-backdrop" type="button" data-modal-close aria-label="<?= h(__('Fermer')) ?>"></button>
        <div class="orbit-modal-dialog">
            <div class="orbit-modal-header">
                <h2 id="<?= h($id) ?>-title"><?= h($title) ?></h2>
                <button class="orbit-modal-close" type="button" data-modal-close aria-label="<?= h(__('Fermer')) ?>">x</button>
            </div>
            <?php $content(); ?>
        </div>
    </div>
    <?php
};

$userName = static function ($user): string {
    $name = trim((string)$user->first_name . ' ' . (string)$user->last_name);

    return $name !== '' ? $name : __('Sans nom');
};

$permissionUserName = static function ($permission): string {
    $name = trim((string)($permission->user->first_name ?? '') . ' ' . (string)($permission->user->last_name ?? ''));

    return $name !== '' ? $name : __('Utilisateur sans nom');
};

$renderUserFields = function ($user): void {
    echo $this->Form->control('first_name', ['label' => __('Prénom')]);
    echo $this->Form->control('last_name', ['label' => __('Nom')]);
    echo $this->Form->control('email', ['label' => __('Email')]);
    echo $this->Form->control('start_date', ['label' => __('Date d’arrivée'), 'empty' => true]);
    echo $this->Form->control('end_date', ['label' => __('Date de départ'), 'empty' => true]);
};

$renderDepartmentFields = function ($department): void {
    echo $this->Form->control('name', ['label' => __('Nom')]);
    echo $this->Form->control('code', ['label' => __('Code')]);
};

$renderServiceFields = function ($service) use ($departmentOptions, $userOptions): void {
    echo $this->Form->control('department_id', ['label' => __('Département'), 'options' => $departmentOptions]);
    echo $this->Form->control('name', ['label' => __('Nom')]);
    echo $this->Form->control('responsible_user_id', ['label' => __('Responsable'), 'options' => $userOptions, 'empty' => true]);
};

$renderPermissionFields = function ($permission) use ($userOptions, $departmentOptions, $serviceOptions, $roleOptions, $scopeOptions, $visibilityOptions): void {
    echo $this->Form->control('user_id', ['label' => __('Utilisateur'), 'options' => $userOptions]);
    echo $this->Form->control('role', ['label' => __('Rôle'), 'options' => $roleOptions]);
    echo $this->Form->control('scope_level', ['label' => __('Périmètre'), 'options' => $scopeOptions, 'empty' => true]);
    echo $this->Form->control('department_id', ['label' => __('Département'), 'options' => $departmentOptions, 'empty' => true]);
    echo $this->Form->control('service_id', ['label' => __('Service'), 'options' => $serviceOptions, 'empty' => true]);
    echo $this->Form->control('manager_visibility', ['label' => __('Visibilité manager'), 'options' => $visibilityOptions, 'empty' => true]);
};

$renderFormModal = function (string $id, string $title, string $urlController, string $urlAction, $entity, callable $fields, string $submitLabel) use ($renderModal, $returnUrl): void {
    $renderModal($id, $title, function () use ($urlController, $urlAction, $entity, $fields, $submitLabel, $returnUrl): void {
        $url = ['controller' => $urlController, 'action' => $urlAction];
        if (!empty($entity->id)) {
            $url[] = $entity->id;
        }
        echo $this->Form->create($entity, ['url' => $url, 'class' => 'orbit-modal-form']);
        echo $this->Form->hidden('return_url', ['value' => $returnUrl]);
        ?>
        <div class="orbit-modal-body">
            <?php $fields($entity); ?>
        </div>
        <div class="orbit-modal-footer">
            <button class="button button-outline" type="button" data-modal-close><?= h(__('Annuler')) ?></button>
            <?= $this->Form->button($submitLabel, ['class' => 'orbit-command orbit-command-primary']) ?>
        </div>
        <?php
        echo $this->Form->end();
    });
};

$renderDeleteModal = function (string $id, string $title, array $url, string $intro, array $items, string $submitLabel) use ($renderModal, $returnUrl): void {
    $renderModal($id, $title, function () use ($url, $intro, $items, $submitLabel, $returnUrl): void {
        echo $this->Form->create(null, ['url' => $url, 'class' => 'orbit-modal-form']);
        echo $this->Form->hidden('return_url', ['value' => $returnUrl]);
        ?>
        <div class="orbit-modal-body orbit-modal-body-single">
            <div class="orbit-delete-warning">
                <strong><?= h(__('Suppression définitive')) ?></strong>
                <p><?= h($intro) ?></p>
                <?php if ($items !== []): ?>
                    <ul>
                        <?php foreach ($items as $item): ?>
                            <li><?= h($item) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
        <div class="orbit-modal-footer">
            <button class="button button-outline" type="button" data-modal-close><?= h(__('Annuler')) ?></button>
            <?= $this->Form->button($submitLabel, ['class' => 'orbit-command orbit-command-danger']) ?>
        </div>
        <?php
        echo $this->Form->end();
    });
};
?>
<div class="orbit-page-header">
    <div class="orbit-page-title">
        <h1><?= h(__('Administration')) ?></h1>
        <p><?= h(__('Gestion centralisée des utilisateurs, départements, services et droits applicatifs.')) ?></p>
    </div>
    <div class="orbit-status-row">
        <span class="orbit-pill"><?= h(__('CRUD utilisateurs')) ?></span>
        <span class="orbit-pill"><?= h(__('CRUD départements')) ?></span>
        <span class="orbit-pill"><?= h(__('CRUD services')) ?></span>
        <span class="orbit-pill"><?= h(__('CRUD droits')) ?></span>
    </div>
</div>

<div class="orbit-admin-grid">
    <section class="orbit-admin-panel">
        <div class="orbit-admin-panel-header">
            <h2><?= h(__('Utilisateurs')) ?></h2>
            <?= $this->Html->link(__('Voir tout'), ['controller' => 'Users', 'action' => 'index'], ['class' => 'orbit-admin-link']) ?>
        </div>
        <table class="orbit-admin-table">
            <thead>
                <tr>
                    <th><?= h(__('Nom')) ?></th>
                    <th><?= h(__('Email')) ?></th>
                    <th><?= h(__('Actions')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <?php $name = $userName($user); ?>
                    <tr>
                        <td><?= h($name) ?></td>
                        <td><?= h($user->email) ?></td>
                        <td class="orbit-admin-row-actions">
                            <button class="orbit-admin-action-button" type="button" data-modal-open="admin-user-edit-<?= h((string)$user->id) ?>"><?= h(__('Modifier')) ?></button>
                            <button class="orbit-admin-action-button orbit-admin-action-danger" type="button" data-modal-open="admin-user-delete-<?= h((string)$user->id) ?>"><?= h(__('Supprimer')) ?></button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <section class="orbit-admin-panel">
        <div class="orbit-admin-panel-header">
            <h2><?= h(__('Départements')) ?></h2>
            <?= $this->Html->link(__('Voir tout'), ['controller' => 'Departments', 'action' => 'index'], ['class' => 'orbit-admin-link']) ?>
        </div>
        <table class="orbit-admin-table">
            <thead>
                <tr>
                    <th><?= h(__('Nom')) ?></th>
                    <th><?= h(__('Code')) ?></th>
                    <th><?= h(__('Actions')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($departments as $department): ?>
                    <tr>
                        <td><?= h($department->name) ?></td>
                        <td><?= h($department->code) ?></td>
                        <td class="orbit-admin-row-actions">
                            <button class="orbit-admin-action-button" type="button" data-modal-open="admin-department-edit-<?= h((string)$department->id) ?>"><?= h(__('Modifier')) ?></button>
                            <button class="orbit-admin-action-button orbit-admin-action-danger" type="button" data-modal-open="admin-department-delete-<?= h((string)$department->id) ?>"><?= h(__('Supprimer')) ?></button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <section class="orbit-admin-panel">
        <div class="orbit-admin-panel-header">
            <h2><?= h(__('Services')) ?></h2>
            <?= $this->Html->link(__('Voir tout'), ['controller' => 'Services', 'action' => 'index'], ['class' => 'orbit-admin-link']) ?>
        </div>
        <table class="orbit-admin-table">
            <thead>
                <tr>
                    <th><?= h(__('Nom')) ?></th>
                    <th><?= h(__('Département')) ?></th>
                    <th><?= h(__('Actions')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($services as $service): ?>
                    <tr>
                        <td><?= h($service->name) ?></td>
                        <td><?= h($service->department->name ?? '') ?></td>
                        <td class="orbit-admin-row-actions">
                            <button class="orbit-admin-action-button" type="button" data-modal-open="admin-service-edit-<?= h((string)$service->id) ?>"><?= h(__('Modifier')) ?></button>
                            <button class="orbit-admin-action-button orbit-admin-action-danger" type="button" data-modal-open="admin-service-delete-<?= h((string)$service->id) ?>"><?= h(__('Supprimer')) ?></button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <section class="orbit-admin-panel">
        <div class="orbit-admin-panel-header">
            <h2><?= h(__('Droits')) ?></h2>
        </div>
        <table class="orbit-admin-table">
            <thead>
                <tr>
                    <th><?= h(__('Utilisateur')) ?></th>
                    <th><?= h(__('Rôle')) ?></th>
                    <th><?= h(__('Périmètre')) ?></th>
                    <th><?= h(__('Actions')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($userPermissions as $userPermission): ?>
                    <tr>
                        <td><?= h($permissionUserName($userPermission)) ?></td>
                        <td><?= h($roleOptions[$userPermission->role] ?? $userPermission->role) ?></td>
                        <td><?= h($scopeOptions[$userPermission->scope_level] ?? $userPermission->scope_level ?? __('Global')) ?></td>
                        <td class="orbit-admin-row-actions">
                            <button class="orbit-admin-action-button" type="button" data-modal-open="admin-permission-edit-<?= h((string)$userPermission->id) ?>"><?= h(__('Modifier')) ?></button>
                            <button class="orbit-admin-action-button orbit-admin-action-danger" type="button" data-modal-open="admin-permission-delete-<?= h((string)$userPermission->id) ?>"><?= h(__('Supprimer')) ?></button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>
</div>

<?php
$renderFormModal('admin-user-add', __('Ajouter un Utilisateur'), 'Users', 'add', $newUser, $renderUserFields, __('Créer l’utilisateur'));
$renderFormModal('admin-service-add', __('Ajouter un Service'), 'Services', 'add', $newService, $renderServiceFields, __('Créer le service'));
$renderFormModal('admin-department-add', __('Ajouter un Département'), 'Departments', 'add', $newDepartment, $renderDepartmentFields, __('Créer le département'));
$renderFormModal('admin-permission-add', __('Créer un Droit'), 'UserPermissions', 'add', $newUserPermission, $renderPermissionFields, __('Créer le droit'));

foreach ($users as $user) {
    $id = (int)$user->id;
    $impact = $deleteImpacts['users'][$id] ?? ['managedServices' => [], 'permissionScope' => null, 'permissionDepartment' => null, 'permissionService' => null];
    $items = [];
    foreach ($impact['managedServices'] as $serviceName) {
        $items[] = __('Attention, plus personne ne gérera le service {0}.', $serviceName);
    }
    if ($impact['permissionDepartment']) {
        $items[] = __('Attention, plus personne ne portera ce droit sur le département {0}.', $impact['permissionDepartment']);
    }
    if ($impact['permissionService']) {
        $items[] = __('Attention, plus personne ne portera ce droit sur le service {0}.', $impact['permissionService']);
    }
    if ($items === []) {
        $items[] = __('Cette suppression ne supprime pas d’autre objet métier.');
    }
    $renderFormModal('admin-user-edit-' . $id, __('Modifier l’utilisateur {0}', $userName($user)), 'Users', 'edit', $user, $renderUserFields, __('Enregistrer'));
    $renderDeleteModal('admin-user-delete-' . $id, __('Supprimer l’utilisateur {0}', $userName($user)), ['controller' => 'Users', 'action' => 'delete', $id], __('Vous allez supprimer cet utilisateur.'), $items, __('Supprimer l’utilisateur'));
}

foreach ($departments as $department) {
    $id = (int)$department->id;
    $impact = $deleteImpacts['departments'][$id] ?? ['services' => 0, 'teams' => 0, 'resources' => 0, 'projects' => 0];
    $items = [
        __('{0} service(s) concerné(s).', $impact['services']),
        __('{0} équipe(s) concernée(s).', $impact['teams']),
        __('{0} ressource(s) concernée(s).', $impact['resources']),
        __('{0} projet(s) concerné(s).', $impact['projects']),
    ];
    $renderFormModal('admin-department-edit-' . $id, __('Modifier le département {0}', $department->name), 'Departments', 'edit', $department, $renderDepartmentFields, __('Enregistrer'));
    $renderDeleteModal('admin-department-delete-' . $id, __('Supprimer le département {0}', $department->name), ['controller' => 'Departments', 'action' => 'delete', $id], __('Cette suppression impacte les éléments rattachés à ce département.'), $items, __('Supprimer le département'));
}

foreach ($services as $service) {
    $id = (int)$service->id;
    $impact = $deleteImpacts['services'][$id] ?? ['teams' => 0, 'resources' => 0, 'projects' => 0];
    $items = [
        __('{0} équipe(s) concernée(s).', $impact['teams']),
        __('{0} ressource(s) concernée(s).', $impact['resources']),
        __('{0} projet(s) concerné(s).', $impact['projects']),
    ];
    $renderFormModal('admin-service-edit-' . $id, __('Modifier le service {0}', $service->name), 'Services', 'edit', $service, $renderServiceFields, __('Enregistrer'));
    $renderDeleteModal('admin-service-delete-' . $id, __('Supprimer le service {0}', $service->name), ['controller' => 'Services', 'action' => 'delete', $id], __('Cette suppression impacte les éléments rattachés à ce service.'), $items, __('Supprimer le service'));
}

foreach ($userPermissions as $userPermission) {
    $id = (int)$userPermission->id;
    $impact = $deleteImpacts['permissions'][$id] ?? ['userName' => $permissionUserName($userPermission), 'role' => $userPermission->role];
    $items = [
        __('Attention, {0} n’aura plus ce droit applicatif.', $impact['userName']),
        __('Rôle supprimé : {0}.', $roleOptions[$impact['role']] ?? $impact['role']),
    ];
    $renderFormModal('admin-permission-edit-' . $id, __('Modifier le droit de {0}', $permissionUserName($userPermission)), 'UserPermissions', 'edit', $userPermission, $renderPermissionFields, __('Enregistrer'));
    $renderDeleteModal('admin-permission-delete-' . $id, __('Supprimer le droit de {0}', $permissionUserName($userPermission)), ['controller' => 'UserPermissions', 'action' => 'delete', $id], __('Vous allez supprimer un droit applicatif.'), $items, __('Supprimer le droit'));
}
?>
