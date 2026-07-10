<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\PublicationReportItem $publicationReportItem
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Html->link(__('Edit Publication Report Item'), ['action' => 'edit', $publicationReportItem->id], ['class' => 'side-nav-item']) ?>
            <?= $this->Form->postLink(__('Delete Publication Report Item'), ['action' => 'delete', $publicationReportItem->id], ['confirm' => __('Are you sure you want to delete # {0}?', $publicationReportItem->id), 'class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('List Publication Report Items'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('New Publication Report Item'), ['action' => 'add'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="publicationReportItems view content">
            <h3><?= h($publicationReportItem->type) ?></h3>
            <table>
                <tr>
                    <th><?= __('Publication Report') ?></th>
                    <td><?= $publicationReportItem->hasValue('publication_report') ? $this->Html->link($publicationReportItem->publication_report->title, ['controller' => 'PublicationReports', 'action' => 'view', $publicationReportItem->publication_report->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Type') ?></th>
                    <td><?= h($publicationReportItem->type) ?></td>
                </tr>
                <tr>
                    <th><?= __('Severity') ?></th>
                    <td><?= h($publicationReportItem->severity) ?></td>
                </tr>
                <tr>
                    <th><?= __('Related Milestone Stable Key') ?></th>
                    <td><?= h($publicationReportItem->related_milestone_stable_key) ?></td>
                </tr>
                <tr>
                    <th><?= __('Id') ?></th>
                    <td><?= $this->Number->format($publicationReportItem->id) ?></td>
                </tr>
                <tr>
                    <th><?= __('Related Project Id') ?></th>
                    <td><?= $publicationReportItem->related_project_id === null ? '' : $this->Number->format($publicationReportItem->related_project_id) ?></td>
                </tr>
                <tr>
                    <th><?= __('Related Activity Id') ?></th>
                    <td><?= $publicationReportItem->related_activity_id === null ? '' : $this->Number->format($publicationReportItem->related_activity_id) ?></td>
                </tr>
                <tr>
                    <th><?= __('Created At') ?></th>
                    <td><?= h($publicationReportItem->created_at) ?></td>
                </tr>
            </table>
            <div class="text">
                <strong><?= __('Message') ?></strong>
                <blockquote>
                    <?= $this->Text->autoParagraph(h($publicationReportItem->message)); ?>
                </blockquote>
            </div>
        </div>
    </div>
</div>