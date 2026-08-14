<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\ProjectExcelExporter;
use Cake\I18n\Date;
use Cake\Http\Response;
use Cake\ORM\Query\SelectQuery;

/**
 * ProjectVersions Controller
 *
 * @property \App\Model\Table\ProjectVersionsTable $ProjectVersions
 */
class ProjectVersionsController extends AppController
{
    public function export(?string $id = null): Response
    {
        $projectVersion = $this->ProjectVersions->get($id, contain: [
            'Projects' => ['Departments', 'Services', 'Teams'],
            'Activities' => function (SelectQuery $query): SelectQuery {
                return $query->contain(['Roles', 'ActivityRoleLoads'])->orderBy(['Activities.sort_order' => 'ASC', 'Activities.id' => 'ASC']);
            },
            'Milestones' => function (SelectQuery $query): SelectQuery {
                return $query->contain(['Activities'])->orderBy(['Milestones.id' => 'ASC']);
            },
        ]);
        if ($response = $this->projectAccessDeniedResponse($projectVersion->project)) {
            return $response;
        }

        $yearsBefore = min(10, max(1, (int)$this->request->getQuery('grid_years_before', 1)));
        $yearsAfter = min(10, max(2, (int)$this->request->getQuery('grid_years_after', 2)));
        $months = $this->buildGridMonths(new \DateTimeImmutable('first day of this month'), $yearsBefore, $yearsAfter);
        $activityLoadTotals = [];
        foreach ($projectVersion->activities ?? [] as $activity) {
            foreach ($activity->activity_role_loads ?? [] as $load) {
                $activityLoadTotals[(int)$activity->id][$load->month_key] =
                    ($activityLoadTotals[(int)$activity->id][$load->month_key] ?? 0.0) + (float)$load->load_value;
            }
        }
        $activityRows = $this->buildActivityRows($projectVersion->activities ?? [], $activityLoadTotals, $months);
        $totalLoadByMonth = $this->emptyMonthTotals($months);
        foreach ($activityRows as $row) {
            if (!$row['is_leaf']) {
                continue;
            }
            foreach ($months as $month) {
                $totalLoadByMonth[$month['key']] += (float)($row['month_totals'][$month['key']] ?? 0.0);
            }
        }
        $possibleByMonth = $this->emptyMonthTotals($months);
        foreach ($this->projectCapacityByRoleMonth($projectVersion->project, $months) as $roleMonthTotals) {
            foreach ($months as $month) {
                $possibleByMonth[$month['key']] += (float)($roleMonthTotals[$month['key']] ?? 0.0);
            }
        }
        $remainingByMonth = $this->emptyMonthTotals($months);
        foreach ($months as $month) {
            $monthKey = $month['key'];
            $totalLoadByMonth[$monthKey] = round($totalLoadByMonth[$monthKey], 2);
            $possibleByMonth[$monthKey] = round($possibleByMonth[$monthKey], 2);
            $remainingByMonth[$monthKey] = round($possibleByMonth[$monthKey] - $totalLoadByMonth[$monthKey], 2);
        }
        $contents = (new ProjectExcelExporter())->export(
            $projectVersion,
            $activityRows,
            $months,
            $totalLoadByMonth,
            $remainingByMonth,
            $possibleByMonth,
        );
        $filename = $this->exportFilename((string)$projectVersion->project->code, (string)$projectVersion->name);

        return $this->response
            ->withType('xlsx')
            ->withHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->withStringBody($contents);
    }

    /**
     * Index method
     *
     * @return \Cake\Http\Response|null|void Renders view
     */
    public function index()
    {
        $query = $this->accessibleProjectsQuery($this->ProjectVersions->find()->matching('Projects', function (SelectQuery $query): SelectQuery {
            return $this->accessibleProjectsQuery($query);
        }))
            ->contain(['Projects', 'Activities', 'Milestones'])
            ->orderBy(['ProjectVersions.created_at' => 'DESC', 'ProjectVersions.id' => 'DESC']);
        $projectVersions = $this->paginate($query);

        $this->set(compact('projectVersions'));
    }

    /**
     * View method
     *
     * @param string|null $id Project Version id.
     * @return \Cake\Http\Response|null|void Renders view
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function view(?string $id = null)
    {
        $projectVersion = $this->ProjectVersions->get($id, contain: [
            'Projects' => ['ParentProjects', 'Departments', 'Services', 'Teams'],
            'Activities' => function (SelectQuery $query): SelectQuery {
                return $query->contain(['ParentActivities', 'ChildActivities', 'Roles', 'ActivityRoleLoads' => ['Roles'], 'ActivityMilestoneDependencies'])
                    ->orderBy(['Activities.sort_order' => 'ASC', 'Activities.id' => 'ASC']);
            },
            'Milestones' => function (SelectQuery $query): SelectQuery {
                return $query->contain(['Activities', 'LinkedProgramMilestones'])
                    ->orderBy(['Milestones.id' => 'ASC']);
            },
            'PublicationReports' => function (SelectQuery $query): SelectQuery {
                return $query->contain(['PublicationReportItems'])
                    ->orderBy(['PublicationReports.created_at' => 'DESC', 'PublicationReports.id' => 'DESC']);
            },
        ]);
        if ($response = $this->projectAccessDeniedResponse($projectVersion->project)) {
            return $response;
        }
        $canManageProject = $this->canManageProject($projectVersion->project);
        $activityOptions = [];
        $milestoneOptions = [];
        $loadsByCell = [];
        $activityLoadTotals = [];
        $outOfPeriodLoads = [];
        foreach ($projectVersion->activities ?? [] as $activity) {
            $activityOptions[$activity->id] = $activity->name;
            foreach ($activity->activity_role_loads ?? [] as $load) {
                $loadsByCell[$activity->id][$load->month_key] = $load;
                $activityLoadTotals[$activity->id][$load->month_key] =
                    ($activityLoadTotals[$activity->id][$load->month_key] ?? 0.0) + (float)$load->load_value;
                if (!$this->activityCoversMonth($activity->start_date, $activity->end_date, $load->month_key)) {
                    $outOfPeriodLoads[] = $load;
                }
            }
        }
        foreach ($projectVersion->milestones ?? [] as $milestone) {
            $milestoneOptions[$milestone->id] = $milestone->name;
        }
        $currentMonth = new \DateTimeImmutable('first day of this month');
        $gridYearsBefore = max(1, (int)$this->request->getQuery('grid_years_before', 1));
        $gridYearsAfter = max(2, (int)$this->request->getQuery('grid_years_after', 2));
        $months = $this->buildGridMonths($currentMonth, $gridYearsBefore, $gridYearsAfter);
        $currentMonthKey = $currentMonth->format('Y-m');
        $monthGroups = [];
        foreach ($months as $month) {
            $monthGroups[$month['year']]['months'][] = $month;
        }

        $rolesQuery = $this->fetchTable('Roles')->find('list')->orderBy(['Roles.name' => 'ASC']);
        $roleDepartmentId = $this->projectRoleDepartmentId($projectVersion->project);
        if ($roleDepartmentId !== null) {
            $rolesQuery->where(['Roles.department_id' => $roleDepartmentId]);
        }
        $roleOptions = $rolesQuery->all()->toArray();
        $projectRibbonVersions = $this->ProjectVersions->find()
            ->where(['project_id' => $projectVersion->project_id])
            ->orderBy(['created_at' => 'DESC', 'id' => 'DESC'])
            ->all()
            ->toList();
        $projectVersionSourceOptions = [];
        foreach ($projectRibbonVersions as $ribbonVersion) {
            $projectVersionSourceOptions[(int)$ribbonVersion->id] = sprintf(
                '%s - %s',
                (string)$ribbonVersion->status,
                (string)$ribbonVersion->name
            );
        }
        $parentProjects = $this->fetchTable('Projects')->find('list', limit: 200)
            ->where(['Projects.id !=' => $projectVersion->project_id])
            ->orderBy(['Projects.name' => 'ASC'])
            ->all();
        $departments = $this->fetchTable('Departments')->find('list', limit: 200)->all();
        $services = $this->fetchTable('Services')->find('list', limit: 200)->all();
        $teams = $this->fetchTable('Teams')->find('list', limit: 200)->all();
        $activityRows = $this->buildActivityRows($projectVersion->activities ?? [], $activityLoadTotals, $months);
        $totalLoadByMonth = $this->emptyMonthTotals($months);
        foreach ($activityRows as $row) {
            if (!$row['is_leaf']) {
                continue;
            }
            foreach ($months as $month) {
                $totalLoadByMonth[$month['key']] += (float)($row['month_totals'][$month['key']] ?? 0);
            }
        }
        $capacityByRoleMonth = $this->projectCapacityByRoleMonth($projectVersion->project, $months);
        $possibleByMonth = $this->emptyMonthTotals($months);
        foreach ($capacityByRoleMonth as $roleMonthTotals) {
            foreach ($months as $month) {
                $possibleByMonth[$month['key']] += (float)($roleMonthTotals[$month['key']] ?? 0);
            }
        }
        $remainingByMonth = $this->emptyMonthTotals($months);
        foreach ($months as $month) {
            $remainingByMonth[$month['key']] = round($possibleByMonth[$month['key']] - $totalLoadByMonth[$month['key']], 2);
            $possibleByMonth[$month['key']] = round($possibleByMonth[$month['key']], 2);
            $totalLoadByMonth[$month['key']] = round($totalLoadByMonth[$month['key']], 2);
        }
        $activity = $this->ProjectVersions->Activities->newEmptyEntity();
        $milestone = $this->ProjectVersions->Milestones->newEmptyEntity();

        $this->set(compact(
            'projectVersion',
            'activityOptions',
            'milestoneOptions',
            'canManageProject',
            'months',
            'monthGroups',
            'currentMonthKey',
            'gridYearsBefore',
            'gridYearsAfter',
            'roleOptions',
            'projectRibbonVersions',
            'projectVersionSourceOptions',
            'parentProjects',
            'departments',
            'services',
            'teams',
            'loadsByCell',
            'activityRows',
            'totalLoadByMonth',
            'possibleByMonth',
            'remainingByMonth',
            'capacityByRoleMonth',
            'activity',
            'milestone',
            'outOfPeriodLoads'
        ));
    }

    /**
     * @return array<int, array{key:string,label:string,shortLabel:string,year:string}>
     */
    private function buildGridMonths(\DateTimeImmutable $currentMonth, int $yearsBefore, int $yearsAfter): array
    {
        $start = $currentMonth->modify(sprintf('-%d years', $yearsBefore))->modify('first day of January');
        $end = $currentMonth->modify(sprintf('+%d years', $yearsAfter))->modify('last day of December');
        $monthLabels = [
            1 => 'janv',
            2 => 'févr',
            3 => 'mars',
            4 => 'avr',
            5 => 'mai',
            6 => 'juin',
            7 => 'juil',
            8 => 'août',
            9 => 'sept',
            10 => 'oct',
            11 => 'nov',
            12 => 'déc',
        ];
        $months = [];

        for ($cursor = $start; $cursor <= $end; $cursor = $cursor->modify('+1 month')) {
            $monthNumber = (int)$cursor->format('n');
            $year = $cursor->format('Y');
            $shortLabel = $monthLabels[$monthNumber] ?? $cursor->format('m');
            $months[] = [
                'key' => $cursor->format('Y-m'),
                'label' => $shortLabel . ' ' . $year,
                'shortLabel' => $shortLabel,
                'year' => $year,
            ];
        }

        return $months;
    }

    private function exportFilename(string $projectCode, string $versionName): string
    {
        $name = trim($projectCode . '-' . $versionName);
        $name = preg_replace('/[^A-Za-z0-9_-]+/', '-', $name) ?? 'projet';

        return trim($name, '-') . '.xlsx';
    }

    /**
     * @param array<int, array{key:string}> $months
     * @return array<string, float>
     */
    private function emptyMonthTotals(array $months): array
    {
        $totals = [];
        foreach ($months as $month) {
            $totals[$month['key']] = 0.0;
        }

        return $totals;
    }

    /**
     * @param iterable<\App\Model\Entity\Activity> $activities
     * @param array<int, array<string, float>> $activityLoadTotals
     * @param array<int, array{key:string}> $months
     * @return array<int, array<string, mixed>>
     */
    private function buildActivityRows(iterable $activities, array $activityLoadTotals, array $months): array
    {
        $activityList = is_array($activities) ? $activities : iterator_to_array($activities);
        $childrenByParent = [];
        foreach ($activityList as $activity) {
            $parentKey = $activity->parent_activity_id === null ? 'root' : (string)$activity->parent_activity_id;
            $childrenByParent[$parentKey][] = $activity;
        }

        foreach ($childrenByParent as &$children) {
            usort($children, static function ($left, $right): int {
                return [(int)$left->sort_order, (int)$left->id] <=> [(int)$right->sort_order, (int)$right->id];
            });
        }
        unset($children);

        $buildTotals = function ($activity) use (&$buildTotals, $childrenByParent, $activityLoadTotals, $months): array {
            $totals = $this->emptyMonthTotals($months);
            $children = $childrenByParent[(string)$activity->id] ?? [];
            if ($children === []) {
                foreach ($months as $month) {
                    $totals[$month['key']] = (float)($activityLoadTotals[(int)$activity->id][$month['key']] ?? 0.0);
                }

                return $totals;
            }

            foreach ($children as $child) {
                $childTotals = $buildTotals($child);
                foreach ($months as $month) {
                    $totals[$month['key']] += (float)$childTotals[$month['key']];
                }
            }

            return $totals;
        };

        $rows = [];
        $appendRows = function ($parentKey, int $level) use (&$appendRows, &$rows, $childrenByParent, $buildTotals, $months): void {
            foreach ($childrenByParent[$parentKey] ?? [] as $activity) {
                $children = $childrenByParent[(string)$activity->id] ?? [];
                $monthTotals = $buildTotals($activity);
                $total = 0.0;
                foreach ($months as $month) {
                    $total += (float)$monthTotals[$month['key']];
                }
                $rows[] = [
                    'activity' => $activity,
                    'level' => $level,
                    'is_leaf' => $children === [],
                    'month_totals' => $monthTotals,
                    'total' => round($total, 2),
                ];
                $appendRows((string)$activity->id, $level + 1);
            }
        };
        $appendRows('root', 0);

        return $rows;
    }

    private function projectRoleDepartmentId($project): ?int
    {
        if ($project === null) {
            return null;
        }
        if ($project->department_id !== null) {
            return (int)$project->department_id;
        }
        if ($project->service_id !== null) {
            $service = $this->fetchTable('Services')->find()
                ->select(['id', 'department_id'])
                ->where(['Services.id' => (int)$project->service_id])
                ->first();

            return $service?->department_id !== null ? (int)$service->department_id : null;
        }
        if ($project->team_id !== null) {
            $team = $this->fetchTable('Teams')->find()
                ->contain(['Services'])
                ->where(['Teams.id' => (int)$project->team_id])
                ->first();
            if ($team?->service?->department_id !== null) {
                return (int)$team->service->department_id;
            }

            return $team?->department_id !== null ? (int)$team->department_id : null;
        }

        return null;
    }

    /**
     * @param array<int, array{key:string}> $months
     * @return array<int, array<string, float>>
     */
    private function projectCapacityByRoleMonth($project, array $months): array
    {
        $capacity = [];
        $assignments = $this->fetchTable('EmployeeTeamAssignments')->find()
            ->contain(['Teams' => ['Services'], 'EmployeeRoleAssignments'])
            ->all();

        foreach ($assignments as $assignment) {
            if (!$this->assignmentMatchesProjectScope($assignment, $project)) {
                continue;
            }
            foreach ($assignment->employee_role_assignments ?? [] as $roleAssignment) {
                $roleId = (int)$roleAssignment->role_id;
                if (!isset($capacity[$roleId])) {
                    $capacity[$roleId] = $this->emptyMonthTotals($months);
                }
                foreach ($months as $month) {
                    if (
                        $this->monthWithinRange($month['key'], (string)$assignment->start_month, $assignment->end_month)
                        && $this->monthWithinRange($month['key'], (string)$roleAssignment->start_month, $roleAssignment->end_month)
                    ) {
                        $capacity[$roleId][$month['key']] += round((float)$roleAssignment->allocation_percent / 100, 2);
                    }
                }
            }
        }

        return $capacity;
    }

    private function assignmentMatchesProjectScope($assignment, $project): bool
    {
        if ($project === null || $assignment->team === null) {
            return false;
        }
        if ($project->team_id !== null) {
            return (int)$assignment->team_id === (int)$project->team_id;
        }
        if ($project->service_id !== null) {
            return (int)($assignment->team->service_id ?? 0) === (int)$project->service_id;
        }
        if ($project->department_id !== null) {
            return (int)($assignment->team->department_id ?? 0) === (int)$project->department_id
                || (int)($assignment->team->service->department_id ?? 0) === (int)$project->department_id;
        }

        return true;
    }

    private function monthWithinRange(string $month, ?string $startMonth, ?string $endMonth): bool
    {
        if ($startMonth !== null && $startMonth !== '' && $month < $startMonth) {
            return false;
        }

        return $endMonth === null || $endMonth === '' || $month <= $endMonth;
    }

    private function activityCoversMonth(Date|\DateTimeInterface|null $startDate, Date|\DateTimeInterface|null $endDate, string $monthKey): bool
    {
        if ($startDate === null || $endDate === null) {
            return true;
        }
        if (!preg_match('/^\d{4}-\d{2}$/', $monthKey)) {
            return false;
        }

        $month = new \DateTimeImmutable($monthKey . '-01');
        $start = new \DateTimeImmutable($startDate->format('Y-m-01'));
        $end = new \DateTimeImmutable($endDate->format('Y-m-01'));

        return $month >= $start && $month <= $end;
    }

    /**
     * Add method
     *
     * @return \Cake\Http\Response|null|void Redirects on successful add, renders view otherwise.
     */
    public function add()
    {
        $this->Flash->error(__('Project versions are managed from the project cockpit.'));

        return $this->redirect(['controller' => 'Projects', 'action' => 'index']);
    }

    /**
     * Edit method
     *
     * @param string|null $id Project Version id.
     * @return \Cake\Http\Response|null|void Redirects on successful edit, renders view otherwise.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function edit(?string $id = null)
    {
        $this->Flash->error(__('Project versions are managed from the project cockpit.'));

        return $this->redirect(['controller' => 'Projects', 'action' => 'index']);
    }

    /**
     * Delete method
     *
     * @param string|null $id Project Version id.
     * @return \Cake\Http\Response|null Redirects to index.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function delete(?string $id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $this->Flash->error(__('Project versions are managed from the project cockpit.'));

        return $this->redirect(['controller' => 'Projects', 'action' => 'index']);
    }
}
