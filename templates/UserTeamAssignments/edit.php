<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\UserTeamAssignment $userTeamAssignment
 * @var string[]|\Cake\Collection\CollectionInterface $users
 * @var string[]|\Cake\Collection\CollectionInterface $teams
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Form->postLink(
                __('Delete'),
                ['action' => 'delete', $userTeamAssignment->id],
                ['confirm' => __('Are you sure you want to delete # {0}?', $userTeamAssignment->id), 'class' => 'side-nav-item']
            ) ?>
            <?= $this->Html->link(__('List User Team Assignments'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="userTeamAssignments form content">
            <?= $this->Form->create($userTeamAssignment) ?>
            <fieldset>
                <legend><?= __('Edit User Team Assignment') ?></legend>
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
