<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\Milestone> $milestones
 */
?>
<div class="milestones index content">
    <?= $this->Html->link(__('New Milestone'), ['action' => 'add'], ['class' => 'button float-right']) ?>
    <h3><?= __('Milestones') ?></h3>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th><?= $this->Paginator->sort('id') ?></th>
                    <th><?= $this->Paginator->sort('project_id') ?></th>
                    <th><?= $this->Paginator->sort('project_version_id') ?></th>
                    <th><?= $this->Paginator->sort('stable_key') ?></th>
                    <th><?= $this->Paginator->sort('name') ?></th>
                    <th><?= $this->Paginator->sort('type') ?></th>
                    <th><?= $this->Paginator->sort('visibility') ?></th>
                    <th><?= $this->Paginator->sort('fixed_date') ?></th>
                    <th><?= $this->Paginator->sort('activity_id') ?></th>
                    <th><?= $this->Paginator->sort('linked_program_milestone_id') ?></th>
                    <th><?= $this->Paginator->sort('created_at') ?></th>
                    <th><?= $this->Paginator->sort('updated_at') ?></th>
                    <th class="actions"><?= __('Actions') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($milestones as $milestone): ?>
                <tr>
                    <td><?= $this->Number->format($milestone->id) ?></td>
                    <td><?= $milestone->hasValue('project') ? $this->Html->link($milestone->project->name, ['controller' => 'Projects', 'action' => 'view', $milestone->project->id]) : '' ?></td>
                    <td><?= $milestone->hasValue('project_version') ? $this->Html->link($milestone->project_version->name, ['controller' => 'ProjectVersions', 'action' => 'view', $milestone->project_version->id]) : '' ?></td>
                    <td><?= h($milestone->stable_key) ?></td>
                    <td><?= h($milestone->name) ?></td>
                    <td><?= h($milestone->type) ?></td>
                    <td><?= h($milestone->visibility) ?></td>
                    <td><?= h($milestone->fixed_date) ?></td>
                    <td><?= $milestone->hasValue('activity') ? $this->Html->link($milestone->activity->name, ['controller' => 'Activities', 'action' => 'view', $milestone->activity->id]) : '' ?></td>
                    <td><?= $milestone->hasValue('linked_program_milestone') ? $this->Html->link($milestone->linked_program_milestone->name, ['controller' => 'Milestones', 'action' => 'view', $milestone->linked_program_milestone->id]) : '' ?></td>
                    <td><?= h($milestone->created_at) ?></td>
                    <td><?= h($milestone->updated_at) ?></td>
                    <td class="actions">
                        <?= $this->Html->link(__('View'), ['action' => 'view', $milestone->id]) ?>
                        <?= $this->Html->link(__('Edit'), ['action' => 'edit', $milestone->id]) ?>
                        <?= $this->Form->postLink(
                            __('Delete'),
                            ['action' => 'delete', $milestone->id],
                            [
                                'method' => 'delete',
                                'confirm' => __('Are you sure you want to delete # {0}?', $milestone->id),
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