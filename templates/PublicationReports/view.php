<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\PublicationReport $publicationReport
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Html->link(__('Edit Publication Report'), ['action' => 'edit', $publicationReport->id], ['class' => 'side-nav-item']) ?>
            <?= $this->Form->postLink(__('Delete Publication Report'), ['action' => 'delete', $publicationReport->id], ['confirm' => __('Are you sure you want to delete # {0}?', $publicationReport->id), 'class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('List Publication Reports'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('New Publication Report'), ['action' => 'add'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="publicationReports view content">
            <h3><?= h($publicationReport->title) ?></h3>
            <table>
                <tr>
                    <th><?= __('Root Project') ?></th>
                    <td><?= $publicationReport->hasValue('root_project') ? $this->Html->link($publicationReport->root_project->name, ['controller' => 'Projects', 'action' => 'view', $publicationReport->root_project->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Project') ?></th>
                    <td><?= $publicationReport->hasValue('project') ? $this->Html->link($publicationReport->project->name, ['controller' => 'Projects', 'action' => 'view', $publicationReport->project->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Project Version') ?></th>
                    <td><?= $publicationReport->hasValue('project_version') ? $this->Html->link($publicationReport->project_version->name, ['controller' => 'ProjectVersions', 'action' => 'view', $publicationReport->project_version->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Title') ?></th>
                    <td><?= h($publicationReport->title) ?></td>
                </tr>
                <tr>
                    <th><?= __('Id') ?></th>
                    <td><?= $this->Number->format($publicationReport->id) ?></td>
                </tr>
                <tr>
                    <th><?= __('Created At') ?></th>
                    <td><?= h($publicationReport->created_at) ?></td>
                </tr>
                <tr>
                    <th><?= __('Updated At') ?></th>
                    <td><?= h($publicationReport->updated_at) ?></td>
                </tr>
            </table>
            <div class="text">
                <strong><?= __('Summary') ?></strong>
                <blockquote>
                    <?= $this->Text->autoParagraph(h($publicationReport->summary)); ?>
                </blockquote>
            </div>
            <div class="text">
                <strong><?= __('Comment') ?></strong>
                <blockquote>
                    <?= $this->Text->autoParagraph(h($publicationReport->comment)); ?>
                </blockquote>
            </div>
            <div class="related">
                <h4><?= __('Related Publication Report Items') ?></h4>
                <?php if (!empty($publicationReport->publication_report_items)) : ?>
                <div class="table-responsive">
                    <table>
                        <tr>
                            <th><?= __('Id') ?></th>
                            <th><?= __('Type') ?></th>
                            <th><?= __('Severity') ?></th>
                            <th><?= __('Message') ?></th>
                            <th><?= __('Related Project Id') ?></th>
                            <th><?= __('Related Activity Id') ?></th>
                            <th><?= __('Related Milestone Stable Key') ?></th>
                            <th><?= __('Created At') ?></th>
                            <th class="actions"><?= __('Actions') ?></th>
                        </tr>
                        <?php foreach ($publicationReport->publication_report_items as $publicationReportItem) : ?>
                        <tr>
                            <td><?= h($publicationReportItem->id) ?></td>
                            <td><?= h($publicationReportItem->type) ?></td>
                            <td><?= h($publicationReportItem->severity) ?></td>
                            <td><?= h($publicationReportItem->message) ?></td>
                            <td><?= h($publicationReportItem->related_project_id) ?></td>
                            <td><?= h($publicationReportItem->related_activity_id) ?></td>
                            <td><?= h($publicationReportItem->related_milestone_stable_key) ?></td>
                            <td><?= h($publicationReportItem->created_at) ?></td>
                            <td class="actions">
                                <?= $this->Html->link(__('View'), ['controller' => 'PublicationReportItems', 'action' => 'view', $publicationReportItem->id]) ?>
                                <?= $this->Html->link(__('Edit'), ['controller' => 'PublicationReportItems', 'action' => 'edit', $publicationReportItem->id]) ?>
                                <?= $this->Form->postLink(
                                    __('Delete'),
                                    ['controller' => 'PublicationReportItems', 'action' => 'delete', $publicationReportItem->id],
                                    [
                                        'method' => 'delete',
                                        'confirm' => __('Are you sure you want to delete # {0}?', $publicationReportItem->id),
                                    ]
                                ) ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>