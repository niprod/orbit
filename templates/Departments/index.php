<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\Department> $departments
 * @var array<int, int> $serviceCounts
 * @var array<int, int> $teamCounts
 * @var array<int, int> $projectCounts
 * @var array<int, int> $roleCounts
 */
?>
<div class="departments index content">
    <div class="orbit-page-header">
        <div class="orbit-page-title">
            <h3><?= __('Départements') ?></h3>
            <p><?= __('Synthèse des départements, services, équipes, rôles et projets département.') ?></p>
        </div>
        <?= $this->Html->link(__('New Department'), ['action' => 'add'], ['class' => 'button']) ?>
    </div>

    <div class="orbit-grid-shell">
        <table class="orbit-grid">
            <thead>
                <tr>
                    <th><?= $this->Paginator->sort('name', __('Département')) ?></th>
                    <th><?= $this->Paginator->sort('code', __('Code')) ?></th>
                    <th><?= __('Services') ?></th>
                    <th><?= __('Équipes') ?></th>
                    <th><?= __('Projets département') ?></th>
                    <th><?= __('Rôles') ?></th>
                    <th class="actions"><?= __('Actions') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($departments as $department): ?>
                <?php $departmentId = (int)$department->id; ?>
                <tr>
                    <td>
                        <strong><?= $this->Html->link($department->name, ['action' => 'view', $department->id]) ?></strong>
                    </td>
                    <td><?= h($department->code) ?></td>
                    <td><?= $this->Number->format($serviceCounts[$departmentId] ?? 0) ?></td>
                    <td><?= $this->Number->format($teamCounts[$departmentId] ?? 0) ?></td>
                    <td><?= $this->Number->format($projectCounts[$departmentId] ?? 0) ?></td>
                    <td><?= $this->Number->format($roleCounts[$departmentId] ?? 0) ?></td>
                    <td class="actions">
                        <?= $this->Html->link(__('Capacité'), ['controller' => 'Capacity', 'action' => 'index', '?' => ['department_id' => $department->id]]) ?>
                        <?= $this->Html->link(__('Projets'), ['controller' => 'Projects', 'action' => 'index', '?' => ['department_id' => $department->id]]) ?>
                        <?= $this->Html->link(__('View'), ['action' => 'view', $department->id]) ?>
                        <?= $this->Html->link(__('Edit'), ['action' => 'edit', $department->id]) ?>
                        <?= $this->Form->postLink(
                            __('Delete'),
                            ['action' => 'delete', $department->id],
                            [
                                'method' => 'delete',
                                'confirm' => __('Are you sure you want to delete {0}?', $department->name),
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
