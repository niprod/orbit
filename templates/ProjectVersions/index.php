<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\ProjectVersion> $projectVersions
 */
?>
<div class="projectVersions index content">
    <?= $this->Html->link(__('New Project Version'), ['action' => 'add'], ['class' => 'button float-right']) ?>
    <h3><?= __('Project Versions') ?></h3>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th><?= $this->Paginator->sort('id') ?></th>
                    <th><?= $this->Paginator->sort('project_id') ?></th>
                    <th><?= $this->Paginator->sort('name') ?></th>
                    <th><?= $this->Paginator->sort('status') ?></th>
                    <th><?= $this->Paginator->sort('published_at') ?></th>
                    <th><?= $this->Paginator->sort('created_at') ?></th>
                    <th><?= $this->Paginator->sort('updated_at') ?></th>
                    <th class="actions"><?= __('Actions') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($projectVersions as $projectVersion): ?>
                <tr>
                    <td><?= $this->Number->format($projectVersion->id) ?></td>
                    <td><?= $projectVersion->hasValue('project') ? $this->Html->link($projectVersion->project->name, ['controller' => 'Projects', 'action' => 'view', $projectVersion->project->id]) : '' ?></td>
                    <td><?= h($projectVersion->name) ?></td>
                    <td><?= h($projectVersion->status) ?></td>
                    <td><?= h($projectVersion->published_at) ?></td>
                    <td><?= h($projectVersion->created_at) ?></td>
                    <td><?= h($projectVersion->updated_at) ?></td>
                    <td class="actions">
                        <?= $this->Html->link(__('View'), ['action' => 'view', $projectVersion->id]) ?>
                        <?= $this->Html->link(__('Edit'), ['action' => 'edit', $projectVersion->id]) ?>
                        <?= $this->Form->postLink(
                            __('Delete'),
                            ['action' => 'delete', $projectVersion->id],
                            [
                                'method' => 'delete',
                                'confirm' => __('Are you sure you want to delete # {0}?', $projectVersion->id),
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