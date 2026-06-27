<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Milestone $milestone
 * @var \Cake\Collection\CollectionInterface|string[] $projects
 * @var \Cake\Collection\CollectionInterface|string[] $projectVersions
 * @var \Cake\Collection\CollectionInterface|string[] $activities
 * @var \Cake\Collection\CollectionInterface|string[] $linkedProgramMilestones
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Html->link(__('List Milestones'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="milestones form content">
            <?= $this->Form->create($milestone) ?>
            <fieldset>
                <legend><?= __('Add Milestone') ?></legend>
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
