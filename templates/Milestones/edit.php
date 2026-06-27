<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Milestone $milestone
 * @var string[]|\Cake\Collection\CollectionInterface $projects
 * @var string[]|\Cake\Collection\CollectionInterface $projectVersions
 * @var string[]|\Cake\Collection\CollectionInterface $activities
 * @var string[]|\Cake\Collection\CollectionInterface $linkedProgramMilestones
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Form->postLink(
                __('Delete'),
                ['action' => 'delete', $milestone->id],
                ['confirm' => __('Are you sure you want to delete # {0}?', $milestone->id), 'class' => 'side-nav-item']
            ) ?>
            <?= $this->Html->link(__('List Milestones'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="milestones form content">
            <?= $this->Form->create($milestone) ?>
            <fieldset>
                <legend><?= __('Edit Milestone') ?></legend>
                <?php
                    echo $this->Form->control('project_id', ['options' => $projects]);
                    echo $this->Form->control('project_version_id', ['options' => $projectVersions]);
                    echo $this->Form->control('stable_key');
                    echo $this->Form->control('name');
                    echo $this->Form->control('type');
                    echo $this->Form->control('visibility');
                    echo $this->Form->control('fixed_date', ['empty' => true]);
                    echo $this->Form->control('activity_id', ['options' => $activities, 'empty' => true]);
                    echo $this->Form->control('linked_program_milestone_id', ['options' => $linkedProgramMilestones, 'empty' => true]);
                    echo $this->Form->control('created_at');
                    echo $this->Form->control('updated_at');
                ?>
            </fieldset>
            <?= $this->Form->button(__('Submit')) ?>
            <?= $this->Form->end() ?>
        </div>
    </div>
</div>
