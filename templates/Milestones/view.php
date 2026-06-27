<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Milestone $milestone
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Html->link(__('Edit Milestone'), ['action' => 'edit', $milestone->id], ['class' => 'side-nav-item']) ?>
            <?= $this->Form->postLink(__('Delete Milestone'), ['action' => 'delete', $milestone->id], ['confirm' => __('Are you sure you want to delete # {0}?', $milestone->id), 'class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('List Milestones'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('New Milestone'), ['action' => 'add'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="milestones view content">
            <h3><?= h($milestone->name) ?></h3>
            <table>
                <tr>
                    <th><?= __('Project') ?></th>
                    <td><?= $milestone->hasValue('project') ? $this->Html->link($milestone->project->name, ['controller' => 'Projects', 'action' => 'view', $milestone->project->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Project Version') ?></th>
                    <td><?= $milestone->hasValue('project_version') ? $this->Html->link($milestone->project_version->name, ['controller' => 'ProjectVersions', 'action' => 'view', $milestone->project_version->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Stable Key') ?></th>
                    <td><?= h($milestone->stable_key) ?></td>
                </tr>
                <tr>
                    <th><?= __('Name') ?></th>
                    <td><?= h($milestone->name) ?></td>
                </tr>
                <tr>
                    <th><?= __('Type') ?></th>
                    <td><?= h($milestone->type) ?></td>
                </tr>
                <tr>
                    <th><?= __('Visibility') ?></th>
                    <td><?= h($milestone->visibility) ?></td>
                </tr>
                <tr>
                    <th><?= __('Activity') ?></th>
                    <td><?= $milestone->hasValue('activity') ? $this->Html->link($milestone->activity->name, ['controller' => 'Activities', 'action' => 'view', $milestone->activity->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Linked Program Milestone') ?></th>
                    <td><?= $milestone->hasValue('linked_program_milestone') ? $this->Html->link($milestone->linked_program_milestone->name, ['controller' => 'Milestones', 'action' => 'view', $milestone->linked_program_milestone->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Id') ?></th>
                    <td><?= $this->Number->format($milestone->id) ?></td>
                </tr>
                <tr>
                    <th><?= __('Fixed Date') ?></th>
                    <td><?= h($milestone->fixed_date) ?></td>
                </tr>
                <tr>
                    <th><?= __('Created At') ?></th>
                    <td><?= h($milestone->created_at) ?></td>
                </tr>
                <tr>
                    <th><?= __('Updated At') ?></th>
                    <td><?= h($milestone->updated_at) ?></td>
                </tr>
            </table>
        </div>
    </div>
</div>