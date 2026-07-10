<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\ProjectVersion> $projectVersions
 */
?>
<div class="project-versions index content">
    <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:16px; margin-bottom:18px;">
        <div>
            <h3 style="margin-bottom:4px;"><?= __('Project Versions') ?></h3>
            <p style="margin:0; color:#667085;"><?= __('Read-only list of published and draft versions.') ?></p>
        </div>
        <?= $this->Html->link(__('Projects'), ['controller' => 'Projects', 'action' => 'index'], ['class' => 'button']) ?>
    </div>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th><?= __('Project') ?></th>
                    <th><?= $this->Paginator->sort('name') ?></th>
                    <th><?= $this->Paginator->sort('status') ?></th>
                    <th><?= $this->Paginator->sort('published_at') ?></th>
                    <th><?= __('Activities') ?></th>
                    <th><?= __('Milestones') ?></th>
                    <th class="actions"><?= __('Actions') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($projectVersions as $projectVersion): ?>
                <tr>
                    <td><?= $projectVersion->project ? $this->Html->link($projectVersion->project->name, ['controller' => 'Projects', 'action' => 'view', $projectVersion->project->id]) : __('-') ?></td>
                    <td><?= h($projectVersion->name) ?></td>
                    <td><?= h($projectVersion->status) ?></td>
                    <td><?= $projectVersion->published_at ? h($projectVersion->published_at->format('d/m/Y H:i')) : __('-') ?></td>
                    <td><?= h((string)count($projectVersion->activities ?? [])) ?></td>
                    <td><?= h((string)count($projectVersion->milestones ?? [])) ?></td>
                    <td class="actions">
                        <?= $this->Html->link(__('View'), ['action' => 'view', $projectVersion->id]) ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="paginator">
        <ul class="pagination">
            <?= $this->Paginator->first('<< ' . __('first')) ?>
            <?= $this->Paginator->prev('< ' . __('previous')) ?>
            <?= $this->Paginator->numbers() ?>
            <?= $this->Paginator->next(__('next') . ' >') ?>
            <?= $this->Paginator->last(__('last') . ' >>') ?>
        </ul>
        <p><?= $this->Paginator->counter(__('Page {{page}} of {{pages}}, showing {{current}} record(s) out of {{count}} total')) ?></p>
    </div>
</div>
