<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\ActivityRoleLoad $activityRoleLoad
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Html->link(__('Edit Activity Role Load'), ['action' => 'edit', $activityRoleLoad->id], ['class' => 'side-nav-item']) ?>
            <?= $this->Form->postLink(__('Delete Activity Role Load'), ['action' => 'delete', $activityRoleLoad->id], ['confirm' => __('Are you sure you want to delete # {0}?', $activityRoleLoad->id), 'class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('List Activity Role Loads'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('New Activity Role Load'), ['action' => 'add'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="activityRoleLoads view content">
            <h3><?= h($activityRoleLoad->id) ?></h3>
            <table>
                <tr>
                    <th><?= __('Activity') ?></th>
                    <td><?= $activityRoleLoad->hasValue('activity') ? $this->Html->link($activityRoleLoad->activity->name, ['controller' => 'Activities', 'action' => 'view', $activityRoleLoad->activity->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Role') ?></th>
                    <td><?= $activityRoleLoad->hasValue('role') ? $this->Html->link($activityRoleLoad->role->name, ['controller' => 'Roles', 'action' => 'view', $activityRoleLoad->role->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Month Key') ?></th>
                    <td><?= h($activityRoleLoad->month_key) ?></td>
                </tr>
                <tr>
                    <th><?= __('Id') ?></th>
                    <td><?= $this->Number->format($activityRoleLoad->id) ?></td>
                </tr>
                <tr>
                    <th><?= __('Load Value') ?></th>
                    <td><?= $this->Number->format($activityRoleLoad->load_value) ?></td>
                </tr>
                <tr>
                    <th><?= __('Created At') ?></th>
                    <td><?= h($activityRoleLoad->created_at) ?></td>
                </tr>
                <tr>
                    <th><?= __('Updated At') ?></th>
                    <td><?= h($activityRoleLoad->updated_at) ?></td>
                </tr>
            </table>
        </div>
    </div>
</div>