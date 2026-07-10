<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\ActivityRoleLoad> $activityRoleLoads
 */
?>
<div class="activityRoleLoads index content">
    <?= $this->Html->link(__('New Activity Role Load'), ['action' => 'add'], ['class' => 'button float-right']) ?>
    <h3><?= __('Activity Role Loads') ?></h3>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th><?= $this->Paginator->sort('id') ?></th>
                    <th><?= $this->Paginator->sort('activity_id') ?></th>
                    <th><?= $this->Paginator->sort('role_id') ?></th>
                    <th><?= $this->Paginator->sort('month_key') ?></th>
                    <th><?= $this->Paginator->sort('load_value') ?></th>
                    <th><?= $this->Paginator->sort('created_at') ?></th>
                    <th><?= $this->Paginator->sort('updated_at') ?></th>
                    <th class="actions"><?= __('Actions') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($activityRoleLoads as $activityRoleLoad): ?>
                <tr>
                    <td><?= $this->Number->format($activityRoleLoad->id) ?></td>
                    <td><?= $activityRoleLoad->hasValue('activity') ? $this->Html->link($activityRoleLoad->activity->name, ['controller' => 'Activities', 'action' => 'view', $activityRoleLoad->activity->id]) : '' ?></td>
                    <td><?= $activityRoleLoad->hasValue('role') ? $this->Html->link($activityRoleLoad->role->name, ['controller' => 'Roles', 'action' => 'view', $activityRoleLoad->role->id]) : '' ?></td>
                    <td><?= h($activityRoleLoad->month_key) ?></td>
                    <td><?= $this->Number->format($activityRoleLoad->load_value) ?></td>
                    <td><?= h($activityRoleLoad->created_at) ?></td>
                    <td><?= h($activityRoleLoad->updated_at) ?></td>
                    <td class="actions">
                        <?= $this->Html->link(__('View'), ['action' => 'view', $activityRoleLoad->id]) ?>
                        <?= $this->Html->link(__('Edit'), ['action' => 'edit', $activityRoleLoad->id]) ?>
                        <?= $this->Form->postLink(
                            __('Delete'),
                            ['action' => 'delete', $activityRoleLoad->id],
                            [
                                'method' => 'delete',
                                'confirm' => __('Are you sure you want to delete # {0}?', $activityRoleLoad->id),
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