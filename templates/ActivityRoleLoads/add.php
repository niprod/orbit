<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\ActivityRoleLoad $activityRoleLoad
 * @var \Cake\Collection\CollectionInterface|string[] $activities
 * @var \Cake\Collection\CollectionInterface|string[] $roles
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Html->link(__('List Activity Role Loads'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="activityRoleLoads form content">
            <?= $this->Form->create($activityRoleLoad) ?>
            <fieldset>
                <legend><?= __('Add Activity Role Load') ?></legend>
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
