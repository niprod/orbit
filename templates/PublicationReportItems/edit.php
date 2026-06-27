<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\PublicationReportItem $publicationReportItem
 * @var string[]|\Cake\Collection\CollectionInterface $publicationReports
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Form->postLink(
                __('Delete'),
                ['action' => 'delete', $publicationReportItem->id],
                ['confirm' => __('Are you sure you want to delete # {0}?', $publicationReportItem->id), 'class' => 'side-nav-item']
            ) ?>
            <?= $this->Html->link(__('List Publication Report Items'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="publicationReportItems form content">
            <?= $this->Form->create($publicationReportItem) ?>
            <fieldset>
                <legend><?= __('Edit Publication Report Item') ?></legend>
                <?php
                    echo $this->Form->control('publication_report_id', ['options' => $publicationReports]);
                    echo $this->Form->control('type');
                    echo $this->Form->control('severity');
                    echo $this->Form->control('message');
                    echo $this->Form->control('related_project_id');
                    echo $this->Form->control('related_activity_id');
                    echo $this->Form->control('related_milestone_stable_key');
                    echo $this->Form->control('created_at');
                ?>
            </fieldset>
            <?= $this->Form->button(__('Submit')) ?>
            <?= $this->Form->end() ?>
        </div>
    </div>
</div>
