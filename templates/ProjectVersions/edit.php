<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\ProjectVersion $projectVersion
 * @var string[]|\Cake\Collection\CollectionInterface $projects
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Form->postLink(
                __('Delete'),
                ['action' => 'delete', $projectVersion->id],
                ['confirm' => __('Are you sure you want to delete # {0}?', $projectVersion->id), 'class' => 'side-nav-item']
            ) ?>
            <?= $this->Html->link(__('List Project Versions'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="projectVersions form content">
            <?= $this->Form->create($projectVersion) ?>
            <fieldset>
                <legend><?= __('Edit Project Version') ?></legend>
                <?php
                    echo $this->Form->control('project_id', ['options' => $projects]);
                    echo $this->Form->control('name');
                    echo $this->Form->control('status');
                    echo $this->Form->control('published_at', ['empty' => true]);
                    echo $this->Form->control('created_at');
                    echo $this->Form->control('updated_at');
                ?>
            </fieldset>
            <?= $this->Form->button(__('Submit')) ?>
            <?= $this->Form->end() ?>
        </div>
    </div>
</div>
