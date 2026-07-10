<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\UserTeamAssignment $userTeamAssignment
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Html->link(__('Edit User Team Assignment'), ['action' => 'edit', $userTeamAssignment->id], ['class' => 'side-nav-item']) ?>
            <?= $this->Form->postLink(__('Delete User Team Assignment'), ['action' => 'delete', $userTeamAssignment->id], ['confirm' => __('Are you sure you want to delete # {0}?', $userTeamAssignment->id), 'class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('List User Team Assignments'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('New User Team Assignment'), ['action' => 'add'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="userTeamAssignments view content">
            <h3><?= h($userTeamAssignment->id) ?></h3>
            <table>
                <tr>
                    <th><?= __('User') ?></th>
                    <td><?= $userTeamAssignment->hasValue('user') ? $this->Html->link($userTeamAssignment->user->first_name, ['controller' => 'Users', 'action' => 'view', $userTeamAssignment->user->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Team') ?></th>
                    <td><?= $userTeamAssignment->hasValue('team') ? $this->Html->link($userTeamAssignment->team->name, ['controller' => 'Teams', 'action' => 'view', $userTeamAssignment->team->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Start Month') ?></th>
                    <td><?= h($userTeamAssignment->start_month) ?></td>
                </tr>
                <tr>
                    <th><?= __('End Month') ?></th>
                    <td><?= h($userTeamAssignment->end_month) ?></td>
                </tr>
                <tr>
                    <th><?= __('Id') ?></th>
                    <td><?= $this->Number->format($userTeamAssignment->id) ?></td>
                </tr>
                <tr>
                    <th><?= __('Occupation Percent') ?></th>
                    <td><?= $this->Number->format($userTeamAssignment->occupation_percent) ?></td>
                </tr>
                <tr>
                    <th><?= __('Created At') ?></th>
                    <td><?= h($userTeamAssignment->created_at) ?></td>
                </tr>
                <tr>
                    <th><?= __('Updated At') ?></th>
                    <td><?= h($userTeamAssignment->updated_at) ?></td>
                </tr>
            </table>
            <div class="related">
                <h4><?= __('Related User Role Assignments') ?></h4>
                <?php if (!empty($userTeamAssignment->user_role_assignments)) : ?>
                <div class="table-responsive">
                    <table>
                        <tr>
                            <th><?= __('Id') ?></th>
                            <th><?= __('Role Id') ?></th>
                            <th><?= __('Start Month') ?></th>
                            <th><?= __('End Month') ?></th>
                            <th><?= __('Allocation Percent') ?></th>
                            <th><?= __('Created At') ?></th>
                            <th><?= __('Updated At') ?></th>
                            <th class="actions"><?= __('Actions') ?></th>
                        </tr>
                        <?php foreach ($userTeamAssignment->user_role_assignments as $userRoleAssignment) : ?>
                        <tr>
                            <td><?= h($userRoleAssignment->id) ?></td>
                            <td><?= h($userRoleAssignment->role_id) ?></td>
                            <td><?= h($userRoleAssignment->start_month) ?></td>
                            <td><?= h($userRoleAssignment->end_month) ?></td>
                            <td><?= h($userRoleAssignment->allocation_percent) ?></td>
                            <td><?= h($userRoleAssignment->created_at) ?></td>
                            <td><?= h($userRoleAssignment->updated_at) ?></td>
                            <td class="actions">
                                <?= $this->Html->link(__('View'), ['controller' => 'UserRoleAssignments', 'action' => 'view', $userRoleAssignment->id]) ?>
                                <?= $this->Html->link(__('Edit'), ['controller' => 'UserRoleAssignments', 'action' => 'edit', $userRoleAssignment->id]) ?>
                                <?= $this->Form->postLink(
                                    __('Delete'),
                                    ['controller' => 'UserRoleAssignments', 'action' => 'delete', $userRoleAssignment->id],
                                    [
                                        'method' => 'delete',
                                        'confirm' => __('Are you sure you want to delete # {0}?', $userRoleAssignment->id),
                                    ]
                                ) ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>