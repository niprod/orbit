<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\PublicationReport> $publicationReports
 */
?>
<div class="publicationReports index content">
    <?= $this->Html->link(__('New Publication Report'), ['action' => 'add'], ['class' => 'button float-right']) ?>
    <h3><?= __('Publication Reports') ?></h3>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th><?= $this->Paginator->sort('id') ?></th>
                    <th><?= $this->Paginator->sort('root_project_id') ?></th>
                    <th><?= $this->Paginator->sort('project_id') ?></th>
                    <th><?= $this->Paginator->sort('project_version_id') ?></th>
                    <th><?= $this->Paginator->sort('title') ?></th>
                    <th><?= $this->Paginator->sort('created_at') ?></th>
                    <th><?= $this->Paginator->sort('updated_at') ?></th>
                    <th class="actions"><?= __('Actions') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($publicationReports as $publicationReport): ?>
                <tr>
                    <td><?= $this->Number->format($publicationReport->id) ?></td>
                    <td><?= $publicationReport->hasValue('root_project') ? $this->Html->link($publicationReport->root_project->name, ['controller' => 'Projects', 'action' => 'view', $publicationReport->root_project->id]) : '' ?></td>
                    <td><?= $publicationReport->hasValue('project') ? $this->Html->link($publicationReport->project->name, ['controller' => 'Projects', 'action' => 'view', $publicationReport->project->id]) : '' ?></td>
                    <td><?= $publicationReport->hasValue('project_version') ? $this->Html->link($publicationReport->project_version->name, ['controller' => 'ProjectVersions', 'action' => 'view', $publicationReport->project_version->id]) : '' ?></td>
                    <td><?= h($publicationReport->title) ?></td>
                    <td><?= h($publicationReport->created_at) ?></td>
                    <td><?= h($publicationReport->updated_at) ?></td>
                    <td class="actions">
                        <?= $this->Html->link(__('View'), ['action' => 'view', $publicationReport->id]) ?>
                        <?= $this->Html->link(__('Edit'), ['action' => 'edit', $publicationReport->id]) ?>
                        <?= $this->Form->postLink(
                            __('Delete'),
                            ['action' => 'delete', $publicationReport->id],
                            [
                                'method' => 'delete',
                                'confirm' => __('Are you sure you want to delete # {0}?', $publicationReport->id),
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