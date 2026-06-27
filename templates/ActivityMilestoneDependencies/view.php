<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\ActivityMilestoneDependency $activityMilestoneDependency
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Html->link(__('Edit Activity Milestone Dependency'), ['action' => 'edit', $activityMilestoneDependency->id], ['class' => 'side-nav-item']) ?>
            <?= $this->Form->postLink(__('Delete Activity Milestone Dependency'), ['action' => 'delete', $activityMilestoneDependency->id], ['confirm' => __('Are you sure you want to delete # {0}?', $activityMilestoneDependency->id), 'class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('List Activity Milestone Dependencies'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('New Activity Milestone Dependency'), ['action' => 'add'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="activityMilestoneDependencies view content">
            <h3><?= h($activityMilestoneDependency->milestone_stable_key) ?></h3>
            <table>
                <tr>
                    <th><?= __('Activity') ?></th>
                    <td><?= $activityMilestoneDependency->hasValue('activity') ? $this->Html->link($activityMilestoneDependency->activity->name, ['controller' => 'Activities', 'action' => 'view', $activityMilestoneDependency->activity->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Source Project') ?></th>
                    <td><?= $activityMilestoneDependency->hasValue('source_project') ? $this->Html->link($activityMilestoneDependency->source_project->name, ['controller' => 'Projects', 'action' => 'view', $activityMilestoneDependency->source_project->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Milestone Stable Key') ?></th>
                    <td><?= h($activityMilestoneDependency->milestone_stable_key) ?></td>
                </tr>
                <tr>
                    <th><?= __('Id') ?></th>
                    <td><?= $this->Number->format($activityMilestoneDependency->id) ?></td>
                </tr>
                <tr>
                    <th><?= __('Created At') ?></th>
                    <td><?= h($activityMilestoneDependency->created_at) ?></td>
                </tr>
                <tr>
                    <th><?= __('Updated At') ?></th>
                    <td><?= h($activityMilestoneDependency->updated_at) ?></td>
                </tr>
            </table>
        </div>
    </div>
</div>