<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\ActivityRoleLoad $activityRoleLoad
 * @var string[]|\Cake\Collection\CollectionInterface $activities
 * @var string[]|\Cake\Collection\CollectionInterface $roles
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Form->postLink(
                __('Delete'),
                ['action' => 'delete', $activityRoleLoad->id],
                ['confirm' => __('Are you sure you want to delete # {0}?', $activityRoleLoad->id), 'class' => 'side-nav-item']
            ) ?>
            <?= $this->Html->link(__('List Activity Role Loads'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="activityRoleLoads form content">
            <?= $this->Form->create($activityRoleLoad) ?>
            <fieldset>
                <legend><?= __('Edit Activity Role Load') ?></legend>
                <?php
                    echo $this->Form->control('activity_id', ['options' => $activities]);
                    echo $this->Form->control('role_id', ['options' => $roles]);
                    echo $this->Form->control('month_key');
                    echo $this->Form->control('load_value');
                    echo $this->Form->control('created_at');
                    echo $this->Form->control('updated_at');
                ?>
            </fieldset>
            <?= $this->Form->button(__('Submit')) ?>
            <?= $this->Form->end() ?>
        </div>
    </div>
</div>
