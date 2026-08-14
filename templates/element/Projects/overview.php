<?php
/**
 * @var \App\View\AppView $this
 * @var string $pageTitle
 * @var string $pageDescription
 * @var array<int, array{key:string,shortLabel:string,year:string}> $months
 * @var array<string, array{months:array<int, array{key:string,shortLabel:string,year:string}>}> $monthGroups
 * @var array<int, array{project:\App\Model\Entity\Project,depth:int,month_totals:array<string,float>,total:float}> $overviewProjectRows
 */
$formatNumber = static fn(float $value): string => rtrim(rtrim(number_format($value, 2, ',', ' '), '0'), ',');
?>
<div class="projects index content orbit-project-overview">
    <div class="orbit-page-header orbit-project-planning-header">
        <div class="orbit-page-title"><h1><?= h($pageTitle) ?></h1><p><?= h($pageDescription) ?></p></div>
    </div>
    <div class="orbit-grid-shell">
        <table class="orbit-grid orbit-project-grid orbit-project-overview-grid">
            <thead>
                <tr>
                    <th class="orbit-sticky-col orbit-project-task-col orbit-year-sticky-spacer"></th>
                    <th class="orbit-project-total-col orbit-project-sticky-5 orbit-year-sticky-spacer"></th>
                    <?php foreach ($monthGroups as $year => $group): ?>
                        <th class="orbit-year-col" colspan="<?= h((string)count($group['months'])) ?>"><?= h($year) ?></th>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <th class="orbit-sticky-col orbit-project-task-col"><?= h(__('Projet')) ?></th>
                    <th class="orbit-project-total-col orbit-project-sticky-5"><?= h(__('CHA.')) ?></th>
                    <?php foreach ($months as $month): ?><th class="orbit-month-col orbit-month-header-cell"><?= h($month['shortLabel']) ?></th><?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php if ($overviewProjectRows === []): ?>
                    <tr><td class="orbit-sticky-col orbit-project-task-col" colspan="<?= h((string)(2 + count($months))) ?>"><?= h(__('Aucun projet visible dans ce périmètre.')) ?></td></tr>
                <?php endif; ?>
                <?php foreach ($overviewProjectRows as $row): ?>
                    <?php $project = $row['project']; ?>
                    <tr class="orbit-project-overview-row<?= in_array($project->status, ['archived', 'cancelled'], true)
                        ? ' orbit-project-overview-row--archived'
                        : '' ?>">
                        <td class="orbit-sticky-col orbit-project-task-col orbit-project-task-cell" style="--activity-level: <?= h((string)$row['depth']) ?>">
                            <a href="<?= h($this->Url->build(['action' => 'view', $project->id])) ?>" class="orbit-project-task-name"><?= h($project->name) ?></a>
                            <?= $project->status === 'archived' ? ' ' . h(__('(Archivé)')) : ($project->status === 'cancelled' ? ' ' . h(__('(Annulé)')) : '') ?>
                        </td>
                        <td class="orbit-project-total-col orbit-project-sticky-5"><?= h($formatNumber($row['total'])) ?></td>
                        <?php foreach ($months as $month): ?>
                            <?php $value = $row['month_totals'][$month['key']] ?? 0.0; ?>
                            <td class="orbit-month-col<?= $value > 0 ? ' orbit-project-overview-load' : '' ?>"><?= h($formatNumber($value)) ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
