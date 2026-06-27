<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\PublicationReportItem $publicationReportItem
 * @var \Cake\Collection\CollectionInterface|string[] $publicationReports
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Html->link(__('List Publication Report Items'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="publicationReportItems form content">
            <?= $this->Form->create($publicationReportItem) ?>
            <fieldset>
                <legend><?= __('Add Publication Report Item') ?></legend>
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
