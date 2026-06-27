<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\PublicationReportItem> $publicationReportItems
 */
?>
<div class="publicationReportItems index content">
    <?= $this->Html->link(__('New Publication Report Item'), ['action' => 'add'], ['class' => 'button float-right']) ?>
    <h3><?= __('Publication Report Items') ?></h3>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th><?= $this->Paginator->sort('id') ?></th>
                    <th><?= $this->Paginator->sort('publication_report_id') ?></th>
                    <th><?= $this->Paginator->sort('type') ?></th>
                    <th><?= $this->Paginator->sort('severity') ?></th>
                    <th><?= $this->Paginator->sort('related_project_id') ?></th>
                    <th><?= $this->Paginator->sort('related_activity_id') ?></th>
                    <th><?= $this->Paginator->sort('related_milestone_stable_key') ?></th>
                    <th><?= $this->Paginator->sort('created_at') ?></th>
                    <th class="actions"><?= __('Actions') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($publicationReportItems as $publicationReportItem): ?>
                <tr>
                    <td><?= $this->Number->format($publicationReportItem->id) ?></td>
                    <td><?= $publicationReportItem->hasValue('publication_report') ? $this->Html->link($publicationReportItem->publication_report->title, ['controller' => 'PublicationReports', 'action' => 'view', $publicationReportItem->publication_report->id]) : '' ?></td>
                    <td><?= h($publicationReportItem->type) ?></td>
                    <td><?= h($publicationReportItem->severity) ?></td>
                    <td><?= $publicationReportItem->related_project_id === null ? '' : $this->Number->format($publicationReportItem->related_project_id) ?></td>
                    <td><?= $publicationReportItem->related_activity_id === null ? '' : $this->Number->format($publicationReportItem->related_activity_id) ?></td>
                    <td><?= h($publicationReportItem->related_milestone_stable_key) ?></td>
                    <td><?= h($publicationReportItem->created_at) ?></td>
                    <td class="actions">
                        <?= $this->Html->link(__('View'), ['action' => 'view', $publicationReportItem->id]) ?>
                        <?= $this->Html->link(__('Edit'), ['action' => 'edit', $publicationReportItem->id]) ?>
                        <?= $this->Form->postLink(
                            __('Delete'),
                            ['action' => 'delete', $publicationReportItem->id],
                            [
                                'method' => 'delete',
                                'confirm' => __('Are you sure you want to delete # {0}?', $publicationReportItem->id),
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