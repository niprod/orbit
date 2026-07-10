<?php
/**
 * @var \App\View\AppView $this
 * @var array<int, array{label:string, roles:array<int, array{label:string, months:array<string, array{capacity:float, load:float, status:string, details:array<int, array<string, mixed>>}>}>}> $teamBuckets
 * @var array<int, string> $months
 * @var array{department_id:int|null, service_id:int|null, label:string} $scope
 */
?>
<div class="capacity index content">
    <div class="orbit-page-header">
        <div class="orbit-page-title">
            <h3><?= __('Capacité') ?></h3>
            <p><?= __('Charge mensuelle par rôle comparée à la capacité disponible, regroupée par équipe.') ?></p>
        </div>
        <div class="capacity-scope">
            <span><?= __('Périmètre') ?></span>
            <strong><?= h($scope['label']) ?></strong>
            <?php if ($scope['department_id'] !== null || $scope['service_id'] !== null): ?>
                <?= $this->Html->link(__('Voir tout'), ['action' => 'index'], ['class' => 'button button-outline']) ?>
            <?php endif; ?>
        </div>
    </div>

    <div style="display:flex; gap:12px; margin-bottom:12px; flex-wrap:wrap; color:#667085;">
        <span><strong style="color:#12b76a;">■</strong> <?= __('Charge egale a la capacite') ?></span>
        <span><strong style="color:#f04438;">■</strong> <?= __('Charge superieure a la capacite') ?></span>
        <span><strong style="color:#1570ef;">■</strong> <?= __('Charge inferieure a la capacite') ?></span>
    </div>

    <?php if ($teamBuckets === []): ?>
        <p><?= __('Aucune donnee de capacite pour ce perimetre.') ?></p>
    <?php else: ?>
        <?php foreach ($teamBuckets as $teamBucket): ?>
            <section style="margin-bottom:24px;">
                <h4><?= h($teamBucket['label']) ?></h4>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th><?= __('Role') ?></th>
                                <?php foreach ($months as $month): ?>
                                    <th><?= h($month) ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($teamBucket['roles'] as $roleBucket): ?>
                                <tr>
                                    <td><?= h($roleBucket['label']) ?></td>
                                    <?php foreach ($months as $month): ?>
                                        <?php
                                        $cell = $roleBucket['months'][$month] ?? ['capacity' => 0.0, 'load' => 0.0, 'status' => 'under'];
                                        $class = match ($cell['status']) {
                                            'over' => 'capacity-cell capacity-over',
                                            'equal' => 'capacity-cell capacity-equal',
                                            default => 'capacity-cell capacity-under',
                                        };
                                        ?>
                                        <td class="<?= h($class) ?>">
                                            <?php if ($cell['capacity'] == 0.0 && $cell['load'] == 0.0): ?>
                                                -
                                            <?php else: ?>
                                                <div class="capacity-values">
                                                    <strong><?= h(number_format($cell['load'], 2, ',', ' ')) ?></strong>
                                                    <span><?= __('cap. {0}', number_format($cell['capacity'], 2, ',', ' ')) ?></span>
                                                </div>
                                                <?php if (($cell['details'] ?? []) !== []): ?>
                                                    <details class="capacity-details">
                                                        <summary><?= __n('1 cause', '{0} causes', count($cell['details']), count($cell['details'])) ?></summary>
                                                        <ul>
                                                            <?php foreach ($cell['details'] as $detail): ?>
                                                                <li>
                                                                    <div class="capacity-detail-load">
                                                                        <?= h(number_format((float)$detail['load_value'], 2, ',', ' ')) ?>
                                                                    </div>
                                                                    <div>
                                                                        <?php if ($detail['project_id'] !== null): ?>
                                                                            <?= $this->Html->link($detail['project_name'], ['controller' => 'Projects', 'action' => 'view', $detail['project_id']]) ?>
                                                                        <?php else: ?>
                                                                            <?= h($detail['project_name']) ?>
                                                                        <?php endif; ?>
                                                                        <?php if ($detail['project_version_id'] !== null): ?>
                                                                            <span>·</span>
                                                                            <?= $this->Html->link($detail['project_version_name'], ['controller' => 'ProjectVersions', 'action' => 'view', $detail['project_version_id']]) ?>
                                                                        <?php endif; ?>
                                                                        <?php if ($detail['activity_id'] !== null): ?>
                                                                            <span>·</span>
                                                                            <?= $this->Html->link($detail['activity_name'], ['controller' => 'Activities', 'action' => 'view', $detail['activity_id']]) ?>
                                                                        <?php endif; ?>
                                                                        <?= $this->Html->link(__('Charge'), ['controller' => 'ActivityRoleLoads', 'action' => 'view', $detail['load_id']], ['class' => 'capacity-load-link']) ?>
                                                                    </div>
                                                                </li>
                                                            <?php endforeach; ?>
                                                        </ul>
                                                    </details>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<style>
    .capacity-cell {
        min-width: 170px;
        text-align: left;
        vertical-align: top;
    }
    .capacity-scope {
        display: flex;
        align-items: flex-end;
        gap: 8px;
        flex-wrap: wrap;
        justify-content: flex-end;
        color: #667085;
    }
    .capacity-scope strong {
        color: #101828;
    }
    .capacity-values {
        text-align: center;
    }
    .capacity-values strong {
        display: block;
        font-size: 1rem;
        line-height: 1.2;
    }
    .capacity-values span {
        font-size: 0.85rem;
        color: #475467;
        margin-top: 2px;
    }
    .capacity-over {
        background: #ffe4e8;
    }
    .capacity-equal {
        background: #dcfce7;
    }
    .capacity-under {
        background: #dbeafe;
    }
    .capacity-details {
        margin-top: 8px;
        padding-top: 8px;
        border-top: 1px solid rgba(16, 24, 40, 0.12);
        color: #344054;
    }
    .capacity-details summary {
        cursor: pointer;
        font-size: 0.82rem;
        font-weight: 600;
    }
    .capacity-details ul {
        list-style: none;
        padding: 0;
        margin: 8px 0 0;
        display: grid;
        gap: 8px;
    }
    .capacity-details li {
        display: grid;
        grid-template-columns: 42px minmax(0, 1fr);
        gap: 8px;
        font-size: 0.78rem;
        line-height: 1.35;
    }
    .capacity-detail-load {
        font-weight: 700;
        color: #101828;
    }
    .capacity-load-link {
        display: inline-block;
        margin-left: 6px;
        font-weight: 600;
    }
</style>
