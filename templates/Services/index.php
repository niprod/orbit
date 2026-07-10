<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\Service> $services
 * @var array<int, int> $teamCounts
 * @var array<int, int> $projectCounts
 */
?>
<div class="services index content">
    <div class="orbit-page-header">
        <div class="orbit-page-title">
            <h3><?= __('Services') ?></h3>
            <p><?= __('Synthèse des services, responsables, équipes et projets associés.') ?></p>
        </div>
        <?= $this->Html->link(__('New Service'), ['action' => 'add'], ['class' => 'button']) ?>
    </div>

    <div class="orbit-grid-shell">
        <table class="orbit-grid">
            <thead>
                <tr>
                    <th><?= $this->Paginator->sort('name', __('Service')) ?></th>
                    <th><?= $this->Paginator->sort('department_id', __('Département')) ?></th>
                    <th><?= $this->Paginator->sort('responsible_user_id', __('Responsable')) ?></th>
                    <th><?= __('Équipes') ?></th>
                    <th><?= __('Projets service') ?></th>
                    <th class="actions"><?= __('Actions') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($services as $service): ?>
                <?php
                $serviceId = (int)$service->id;
                $responsibleName = '';
                if ($service->hasValue('responsible_user')) {
                    $responsibleName = trim($service->responsible_user->first_name . ' ' . $service->responsible_user->last_name);
                }
                ?>
                <tr>
                    <td>
                        <strong><?= $this->Html->link($service->name, ['action' => 'view', $service->id]) ?></strong>
                    </td>
                    <td>
                        <?= $service->hasValue('department')
                            ? $this->Html->link($service->department->name, ['controller' => 'Departments', 'action' => 'view', $service->department->id])
                            : __('Non renseigné') ?>
                    </td>
                    <td>
                        <?= $responsibleName !== ''
                            ? $this->Html->link($responsibleName, ['controller' => 'Users', 'action' => 'view', $service->responsible_user->id])
                            : __('Non assigné') ?>
                    </td>
                    <td><?= $this->Number->format($teamCounts[$serviceId] ?? 0) ?></td>
                    <td><?= $this->Number->format($projectCounts[$serviceId] ?? 0) ?></td>
                    <td class="actions">
                        <?= $this->Html->link(__('Vue service'), ['action' => 'view', $service->id]) ?>
                        <?= $this->Html->link(__('Capacité'), ['controller' => 'Capacity', 'action' => 'index', '?' => ['service_id' => $service->id]]) ?>
                        <?= $this->Html->link(__('Projets'), ['controller' => 'Projects', 'action' => 'index', '?' => ['service_id' => $service->id]]) ?>
                        <?= $this->Html->link(__('Edit'), ['action' => 'edit', $service->id]) ?>
                        <?= $this->Form->postLink(
                            __('Delete'),
                            ['action' => 'delete', $service->id],
                            [
                                'method' => 'delete',
                                'confirm' => __('Are you sure you want to delete {0}?', $service->name),
                            ]
                        ) ?>
                    </td>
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
</div>
