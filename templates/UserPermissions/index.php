<?php
/**
 * @var \Cake\Collection\CollectionInterface|\Cake\Datasource\ResultSetInterface $users
 * @var \Cake\Collection\CollectionInterface|\Cake\Datasource\ResultSetInterface $departments
 * @var \Cake\Collection\CollectionInterface|\Cake\Datasource\ResultSetInterface $services
 * @var iterable<\App\Model\Entity\UserPermission> $userPermissions
 */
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
                    <?php $userName = trim((string)$user->first_name . ' ' . (string)$user->last_name); ?>
                    <tr>
                        <td><?= h($userName !== '' ? $userName : __('Sans nom')) ?></td>
                        <td><?= h($user->email) ?></td>
                        <td class="orbit-admin-row-actions">
                            <?= $this->Html->link(__('Voir'), ['controller' => 'Users', 'action' => 'view', $user->id]) ?>
                            <?= $this->Html->link(__('Modifier'), ['controller' => 'Users', 'action' => 'edit', $user->id]) ?>
                            <?= $this->Form->postLink(__('Supprimer'), ['controller' => 'Users', 'action' => 'delete', $user->id], ['method' => 'delete', 'confirm' => __('Supprimer l’utilisateur {0} ?', $userName)]) ?>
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
                            <?= $this->Html->link(__('Voir'), ['controller' => 'Departments', 'action' => 'view', $department->id]) ?>
                            <?= $this->Html->link(__('Modifier'), ['controller' => 'Departments', 'action' => 'edit', $department->id]) ?>
                            <?= $this->Form->postLink(__('Supprimer'), ['controller' => 'Departments', 'action' => 'delete', $department->id], ['method' => 'delete', 'confirm' => __('Supprimer le département {0} ?', $department->name)]) ?>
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
                            <?= $this->Html->link(__('Voir'), ['controller' => 'Services', 'action' => 'view', $service->id]) ?>
                            <?= $this->Html->link(__('Modifier'), ['controller' => 'Services', 'action' => 'edit', $service->id]) ?>
                            <?= $this->Form->postLink(__('Supprimer'), ['controller' => 'Services', 'action' => 'delete', $service->id], ['method' => 'delete', 'confirm' => __('Supprimer le service {0} ?', $service->name)]) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <section class="orbit-admin-panel">
        <div class="orbit-admin-panel-header">
            <h2><?= h(__('Droits')) ?></h2>
            <?= $this->Html->link(__('Créer un droit'), ['controller' => 'UserPermissions', 'action' => 'add'], ['class' => 'orbit-admin-link']) ?>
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
                        <td><?= h($userPermission->user->first_name ?? '') ?></td>
                        <td><?= h($userPermission->role) ?></td>
                        <td><?= h($userPermission->scope_level) ?></td>
                        <td class="orbit-admin-row-actions">
                            <?= $this->Html->link(__('Voir'), ['action' => 'view', $userPermission->id]) ?>
                            <?= $this->Html->link(__('Modifier'), ['action' => 'edit', $userPermission->id]) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>
</div>
