<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\ActivityMilestoneDependency> $activityMilestoneDependencies
 */
?>
<div class="activityMilestoneDependencies index content">
    <?= $this->Html->link(__('New Activity Milestone Dependency'), ['action' => 'add'], ['class' => 'button float-right']) ?>
    <h3><?= __('Activity Milestone Dependencies') ?></h3>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th><?= $this->Paginator->sort('id') ?></th>
                    <th><?= $this->Paginator->sort('activity_id') ?></th>
                    <th><?= $this->Paginator->sort('source_project_id') ?></th>
                    <th><?= $this->Paginator->sort('milestone_stable_key') ?></th>
                    <th><?= $this->Paginator->sort('created_at') ?></th>
                    <th><?= $this->Paginator->sort('updated_at') ?></th>
                    <th class="actions"><?= __('Actions') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($activityMilestoneDependencies as $activityMilestoneDependency): ?>
                <tr>
                    <td><?= $this->Number->format($activityMilestoneDependency->id) ?></td>
                    <td><?= $activityMilestoneDependency->hasValue('activity') ? $this->Html->link($activityMilestoneDependency->activity->name, ['controller' => 'Activities', 'action' => 'view', $activityMilestoneDependency->activity->id]) : '' ?></td>
                    <td><?= $activityMilestoneDependency->hasValue('source_project') ? $this->Html->link($activityMilestoneDependency->source_project->name, ['controller' => 'Projects', 'action' => 'view', $activityMilestoneDependency->source_project->id]) : '' ?></td>
                    <td><?= h($activityMilestoneDependency->milestone_stable_key) ?></td>
                    <td><?= h($activityMilestoneDependency->created_at) ?></td>
                    <td><?= h($activityMilestoneDependency->updated_at) ?></td>
                    <td class="actions">
                        <?= $this->Html->link(__('View'), ['action' => 'view', $activityMilestoneDependency->id]) ?>
                        <?= $this->Html->link(__('Edit'), ['action' => 'edit', $activityMilestoneDependency->id]) ?>
                        <?= $this->Form->postLink(
                            __('Delete'),
                            ['action' => 'delete', $activityMilestoneDependency->id],
                            [
                                'method' => 'delete',
                                'confirm' => __('Are you sure you want to delete # {0}?', $activityMilestoneDependency->id),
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