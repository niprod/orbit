<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\PublicationReport $publicationReport
 * @var string[]|\Cake\Collection\CollectionInterface $rootProjects
 * @var string[]|\Cake\Collection\CollectionInterface $projects
 * @var string[]|\Cake\Collection\CollectionInterface $projectVersions
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Form->postLink(
                __('Delete'),
                ['action' => 'delete', $publicationReport->id],
                ['confirm' => __('Are you sure you want to delete # {0}?', $publicationReport->id), 'class' => 'side-nav-item']
            ) ?>
            <?= $this->Html->link(__('List Publication Reports'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="publicationReports form content">
            <?= $this->Form->create($publicationReport) ?>
            <fieldset>
                <legend><?= __('Edit Publication Report') ?></legend>
                <?php
                    echo $this->Form->control('root_project_id', ['options' => $rootProjects]);
                    echo $this->Form->control('project_id', ['options' => $projects]);
                    echo $this->Form->control('project_version_id', ['options' => $projectVersions]);
                    echo $this->Form->control('title');
                    echo $this->Form->control('summary');
                    echo $this->Form->control('comment');
                    echo $this->Form->control('created_at');
                    echo $this->Form->control('updated_at');
                ?>
            </fieldset>
            <?= $this->Form->button(__('Submit')) ?>
            <?= $this->Form->end() ?>
        </div>
    </div>
</div>
