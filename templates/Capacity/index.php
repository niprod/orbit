<?php
/**
 * @var \App\View\AppView $this
 * @var array<int, array{label:string, roles:array<int, array{label:string, months:array<string, array{capacity:float, load:float, status:string}>}>}> $teamBuckets
 * @var array<int, string> $months
 */
?>
<div class="capacity index content">
    <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:16px; margin-bottom:18px;">
        <div>
            <h3 style="margin-bottom:4px;"><?= __('Capacity') ?></h3>
            <p style="margin:0; color:#667085;"><?= __('Monthly role load versus role capacity, grouped by team.') ?></p>
        </div>
    </div>

    <div style="display:flex; gap:12px; margin-bottom:12px; flex-wrap:wrap; color:#667085;">
        <span><strong style="color:#12b76a;">■</strong> <?= __('Load equals capacity') ?></span>
        <span><strong style="color:#f04438;">■</strong> <?= __('Load exceeds capacity') ?></span>
        <span><strong style="color:#1570ef;">■</strong> <?= __('Load below capacity') ?></span>
    </div>

    <?php if ($teamBuckets === []): ?>
        <p><?= __('No capacity data yet.') ?></p>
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
                                                <strong><?= h(number_format($cell['load'], 2, ',', ' ')) ?></strong>
                                                <div><?= h(number_format($cell['capacity'], 2, ',', ' ')) ?></div>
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
        min-width: 90px;
        text-align: center;
        vertical-align: middle;
    }
    .capacity-cell strong {
        display: block;
        font-size: 1rem;
        line-height: 1.2;
    }
    .capacity-cell div {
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
</style>
