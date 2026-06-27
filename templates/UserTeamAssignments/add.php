<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\UserTeamAssignment $userTeamAssignment
 * @var \Cake\Collection\CollectionInterface|string[] $users
 * @var \Cake\Collection\CollectionInterface|string[] $teams
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Html->link(__('List User Team Assignments'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="userTeamAssignments form content">
            <?= $this->Form->create($userTeamAssignment) ?>
            <fieldset>
                <legend><?= __('Add User Team Assignment') ?></legend>
                <?php
                    echo $this->Form->control('user_id', ['options' => $users]);
                    echo $this->Form->control('team_id', ['options' => $teams]);
                    echo $this->Form->control('start_month');
                    echo $this->Form->control('end_month');
                    echo $this->Form->control('occupation_percent');
                    echo $this->Form->control('created_at');
                    echo $this->Form->control('updated_at');
                ?>
            </fieldset>
            <?= $this->Form->button(__('Submit')) ?>
            <?= $this->Form->end() ?>
        </div>
    </div>
</div>
