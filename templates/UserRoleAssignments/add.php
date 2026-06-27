<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\UserRoleAssignment $userRoleAssignment
 * @var \Cake\Collection\CollectionInterface|string[] $userTeamAssignments
 * @var \Cake\Collection\CollectionInterface|string[] $roles
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Html->link(__('List User Role Assignments'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="userRoleAssignments form content">
            <?= $this->Form->create($userRoleAssignment) ?>
            <fieldset>
                <legend><?= __('Add User Role Assignment') ?></legend>
                <?php
                    echo $this->Form->control('user_team_assignment_id', ['options' => $userTeamAssignments]);
                    echo $this->Form->control('role_id', ['options' => $roles]);
                    echo $this->Form->control('start_month');
                    echo $this->Form->control('end_month');
                    echo $this->Form->control('allocation_percent');
                    echo $this->Form->control('created_at');
                    echo $this->Form->control('updated_at');
                ?>
            </fieldset>
            <?= $this->Form->button(__('Submit')) ?>
            <?= $this->Form->end() ?>
        </div>
    </div>
</div>
