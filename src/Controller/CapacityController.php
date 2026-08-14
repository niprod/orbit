<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Datasource\EntityInterface;
use Cake\Http\Response;
use Cake\I18n\FrozenTime;
use DateTimeImmutable;

class CapacityController extends AppController
{
    public function index(): ?Response
    {
        $teamBuckets = [];
        $monthBounds = [];
        $scope = $this->capacityScope();

        $employeeTeamAssignments = $this->fetchTable('EmployeeTeamAssignments')->find()
            ->contain(['Teams' => ['Departments', 'Services'], 'EmployeeRoleAssignments' => ['Roles']])
            ->orderBy(['EmployeeTeamAssignments.start_month' => 'ASC', 'EmployeeTeamAssignments.id' => 'ASC'])
            ->all();

        foreach ($employeeTeamAssignments as $assignment) {
            if (!$this->teamMatchesScope($assignment->team ?? null, $scope)) {
                continue;
            }

            $this->registerMonthBound($monthBounds, $assignment->start_month);
            $this->registerMonthBound($monthBounds, $assignment->end_month);

            foreach ($assignment->employee_role_assignments ?? [] as $roleAssignment) {
                $this->registerMonthBound($monthBounds, $roleAssignment->start_month);
                $this->registerMonthBound($monthBounds, $roleAssignment->end_month);
            }
        }

        $activityRoleLoads = $this->fetchTable('ActivityRoleLoads')->find()
            ->contain(['Roles', 'Activities' => ['ProjectVersions', 'Projects' => ['Teams' => ['Departments', 'Services'], 'Departments', 'Services']]])
            ->orderBy(['ActivityRoleLoads.month_key' => 'ASC', 'ActivityRoleLoads.id' => 'ASC'])
            ->all();

        foreach ($activityRoleLoads as $load) {
            $project = $load->activity?->project;
            if (!$this->projectMatchesScope($project, $scope)) {
                continue;
            }
            if ($project?->status === 'cancelled' || $load->activity?->project_version?->status !== 'published') {
                continue;
            }

            $this->registerMonthBound($monthBounds, $load->month_key);
        }

        if ($monthBounds === []) {
            $months = [FrozenTime::now()->format('Y-m')];
        } else {
            sort($monthBounds);
            $months = $this->monthsBetween($monthBounds[0], $monthBounds[count($monthBounds) - 1]);
        }

        foreach ($employeeTeamAssignments as $assignment) {
            if (!$this->teamMatchesScope($assignment->team ?? null, $scope)) {
                continue;
            }

            $teamId = (int)$assignment->team_id;
            $teamLabel = $assignment->team ? $assignment->team->name : __('No team');

            foreach ($months as $month) {
                if (!$this->monthWithinRange($month, $assignment->start_month, $assignment->end_month)) {
                    continue;
                }

                foreach ($assignment->employee_role_assignments ?? [] as $roleAssignment) {
                    if (!$this->monthWithinRange($month, $roleAssignment->start_month, $roleAssignment->end_month)) {
                        continue;
                    }

                    $roleId = (int)$roleAssignment->role_id;
                    $teamBuckets[$teamId]['label'] = $teamLabel;
                    $teamBuckets[$teamId]['roles'][$roleId]['label'] = $roleAssignment->role ? $roleAssignment->role->name : __('Role');
                    $teamBuckets[$teamId]['roles'][$roleId]['months'][$month]['capacity'] =
                        ($teamBuckets[$teamId]['roles'][$roleId]['months'][$month]['capacity'] ?? 0.0)
                        + (float)$roleAssignment->allocation_percent;
                }
            }
        }

        foreach ($activityRoleLoads as $load) {
            $project = $load->activity?->project;
            if (!$this->projectMatchesScope($project, $scope)) {
                continue;
            }
            if ($project?->status === 'cancelled' || $load->activity?->project_version?->status !== 'published') {
                continue;
            }
            if ($project !== null && !$this->canViewProject($project)) {
                continue;
            }

            $teamId = 0;
            $teamLabel = __('No team');
            if ($project !== null && !empty($project->team_id)) {
                $teamId = (int)$project->team_id;
                $teamLabel = $project->team ? $project->team->name : __('No team');
            }

            $roleId = (int)$load->role_id;
            $month = (string)$load->month_key;
            $teamBuckets[$teamId]['label'] = $teamLabel;
            $teamBuckets[$teamId]['roles'][$roleId]['label'] = $load->role ? $load->role->name : __('Role');
            $teamBuckets[$teamId]['roles'][$roleId]['months'][$month]['load'] =
                ($teamBuckets[$teamId]['roles'][$roleId]['months'][$month]['load'] ?? 0.0)
                + (float)$load->load_value;
            $teamBuckets[$teamId]['roles'][$roleId]['months'][$month]['details'][] = [
                'load_id' => (int)$load->id,
                'load_value' => (float)$load->load_value,
                'project_id' => $project !== null ? (int)$project->id : null,
                'project_name' => $project !== null ? (string)$project->name : __('No project'),
                'project_version_id' => $load->activity?->project_version_id !== null ? (int)$load->activity->project_version_id : null,
                'project_version_name' => $load->activity?->project_version?->name !== null ? (string)$load->activity->project_version->name : __('Version'),
                'activity_id' => $load->activity?->id !== null ? (int)$load->activity->id : null,
                'activity_name' => $load->activity?->name !== null ? (string)$load->activity->name : __('Activity'),
            ];
        }

        ksort($teamBuckets);
        foreach ($teamBuckets as &$teamBucket) {
            ksort($teamBucket['roles']);
            foreach ($teamBucket['roles'] as &$roleBucket) {
                foreach ($months as $month) {
                    $capacity = (float)($roleBucket['months'][$month]['capacity'] ?? 0);
                    $load = (float)($roleBucket['months'][$month]['load'] ?? 0);
                    $roleBucket['months'][$month]['capacity'] = round($capacity, 2);
                    $roleBucket['months'][$month]['load'] = round($load, 2);
                    $roleBucket['months'][$month]['status'] = $this->capacityStatus($load, $capacity);
                    $roleBucket['months'][$month]['details'] = $roleBucket['months'][$month]['details'] ?? [];
                }
            }
        }
        unset($teamBucket, $roleBucket);

        $this->set(compact('teamBuckets', 'months', 'scope'));

        return null;
    }

    /**
     * @return array{department_id:int|null, service_id:int|null, label:string}
     */
    private function capacityScope(): array
    {
        $departmentId = $this->positiveQueryInt('department_id');
        $serviceId = $this->positiveQueryInt('service_id');
        $label = __('Tous les départements et services');

        if ($serviceId !== null) {
            $service = $this->fetchTable('Services')->find()
                ->contain(['Departments'])
                ->where(['Services.id' => $serviceId])
                ->first();

            if ($service !== null) {
                $departmentId = $service->department_id !== null ? (int)$service->department_id : $departmentId;
                $label = $service->hasValue('department')
                    ? __('Service {0} - Département {1}', $service->name, $service->department->name)
                    : __('Service {0}', $service->name);
            } else {
                $serviceId = 0;
                $departmentId = null;
                $label = __('Service introuvable');
            }
        } elseif ($departmentId !== null) {
            $department = $this->fetchTable('Departments')->find()
                ->where(['Departments.id' => $departmentId])
                ->first();

            if ($department !== null) {
                $label = __('Département {0}', $department->name);
            } else {
                $departmentId = 0;
                $label = __('Département introuvable');
            }
        }

        return [
            'department_id' => $departmentId,
            'service_id' => $serviceId,
            'label' => (string)$label,
        ];
    }

    private function positiveQueryInt(string $name): ?int
    {
        $value = $this->request->getQuery($name);
        if ($value === null || $value === '' || !is_numeric($value)) {
            return null;
        }

        $intValue = (int)$value;

        return $intValue > 0 ? $intValue : null;
    }

    /**
     * @param array{department_id:int|null, service_id:int|null, label:string} $scope
     */
    private function teamMatchesScope(?EntityInterface $team, array $scope): bool
    {
        if ($scope['service_id'] === null && $scope['department_id'] === null) {
            return true;
        }
        if ($team === null) {
            return false;
        }
        if ($scope['service_id'] !== null) {
            return (int)$team->get('service_id') === $scope['service_id'];
        }
        if ($scope['department_id'] !== null) {
            if ((int)$team->get('department_id') === $scope['department_id']) {
                return true;
            }

            $service = $team->get('service');

            return $service !== null && (int)$service->get('department_id') === $scope['department_id'];
        }

        return true;
    }

    /**
     * @param array{department_id:int|null, service_id:int|null, label:string} $scope
     */
    private function projectMatchesScope(?EntityInterface $project, array $scope): bool
    {
        if ($scope['service_id'] === null && $scope['department_id'] === null) {
            return true;
        }
        if ($project === null) {
            return false;
        }
        if ($scope['service_id'] !== null) {
            if ((int)$project->get('service_id') === $scope['service_id']) {
                return true;
            }
            $team = $project->get('team');

            return $team !== null && (int)$team->get('service_id') === $scope['service_id'];
        }
        if ($scope['department_id'] !== null) {
            if ((int)$project->get('department_id') === $scope['department_id']) {
                return true;
            }
            $service = $project->get('service');
            if ($service !== null && (int)$service->get('department_id') === $scope['department_id']) {
                return true;
            }
            $team = $project->get('team');
            if ($team !== null && (int)$team->get('department_id') === $scope['department_id']) {
                return true;
            }
            $teamService = $team?->get('service');

            return $teamService !== null && (int)$teamService->get('department_id') === $scope['department_id'];
        }

        return true;
    }

    private function registerMonthBound(array &$months, mixed $month): void
    {
        if ($month === null || $month === '') {
            return;
        }

        $months[] = (string)$month;
    }

    /**
     * @return array<int, string>
     */
    private function monthsBetween(string $startMonth, string $endMonth): array
    {
        $months = [];
        $current = DateTimeImmutable::createFromFormat('Y-m-d', $startMonth . '-01');
        $end = DateTimeImmutable::createFromFormat('Y-m-d', $endMonth . '-01');

        if ($current === false || $end === false) {
            return [$startMonth];
        }

        while ($current <= $end) {
            $months[] = $current->format('Y-m');
            $current = $current->modify('first day of next month');
        }

        return $months;
    }

    private function monthWithinRange(string $month, ?string $startMonth, ?string $endMonth): bool
    {
        if ($startMonth !== null && $startMonth !== '' && $month < $startMonth) {
            return false;
        }

        if ($endMonth !== null && $endMonth !== '' && $month > $endMonth) {
            return false;
        }

        return true;
    }

    private function capacityStatus(float $load, float $capacity): string
    {
        $delta = round($load - $capacity, 2);

        if ($delta > 0.01) {
            return 'over';
        }

        if (abs($delta) <= 0.01) {
            return 'equal';
        }

        return 'under';
    }
}
