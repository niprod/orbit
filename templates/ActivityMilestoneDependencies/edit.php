<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\ActivityMilestoneDependency $activityMilestoneDependency
 * @var string[]|\Cake\Collection\CollectionInterface $activities
 * @var string[]|\Cake\Collection\CollectionInterface $sourceProjects
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Form->postLink(
                __('Delete'),
                ['action' => 'delete', $activityMilestoneDependency->id],
                ['confirm' => __('Are you sure you want to delete # {0}?', $activityMilestoneDependency->id), 'class' => 'side-nav-item']
            ) ?>
            <?= $this->Html->link(__('List Activity Milestone Dependencies'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="activityMilestoneDependencies form content">
            <?= $this->Form->create($activityMilestoneDependency) ?>
            <fieldset>
                <legend><?= __('Edit Activity Milestone Dependency') ?></legend>
                <?php
                    echo $this->Form->control('activity_id', ['options' => $activities]);
                    echo $this->Form->control('source_project_id', ['options' => $sourceProjects]);
                    echo $this->Form->control('milestone_stable_key');
                    echo $this->Form->control('created_at');
                    echo $this->Form->control('updated_at');
                ?>
            </fieldset>
            <?= $this->Form->button(__('Submit')) ?>
            <?= $this->Form->end() ?>
        </div>
    </div>
</div>
