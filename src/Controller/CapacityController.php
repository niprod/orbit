<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Http\Response;
use Cake\I18n\FrozenTime;
use DateTimeImmutable;

class CapacityController extends AppController
{
    public function index(): ?Response
    {
        $teamBuckets = [];
        $monthBounds = [];

        $employeeTeamAssignments = $this->fetchTable('EmployeeTeamAssignments')->find()
            ->contain(['Teams', 'EmployeeRoleAssignments' => ['Roles']])
            ->orderBy(['EmployeeTeamAssignments.start_month' => 'ASC', 'EmployeeTeamAssignments.id' => 'ASC'])
            ->all();

        foreach ($employeeTeamAssignments as $assignment) {
            $this->registerMonthBound($monthBounds, $assignment->start_month);
            $this->registerMonthBound($monthBounds, $assignment->end_month);

            foreach ($assignment->employee_role_assignments ?? [] as $roleAssignment) {
                $this->registerMonthBound($monthBounds, $roleAssignment->start_month);
                $this->registerMonthBound($monthBounds, $roleAssignment->end_month);
            }
        }

        $activityRoleLoads = $this->fetchTable('ActivityRoleLoads')->find()
            ->contain(['Roles', 'Activities' => ['Projects' => ['Teams', 'Departments', 'Services']]])
            ->orderBy(['ActivityRoleLoads.month_key' => 'ASC', 'ActivityRoleLoads.id' => 'ASC'])
            ->all();

        foreach ($activityRoleLoads as $load) {
            $this->registerMonthBound($monthBounds, $load->month_key);
        }

        if ($monthBounds === []) {
            $months = [FrozenTime::now()->format('Y-m')];
        } else {
            sort($monthBounds);
            $months = $this->monthsBetween($monthBounds[0], $monthBounds[count($monthBounds) - 1]);
        }

        foreach ($employeeTeamAssignments as $assignment) {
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
                        + ((float)$assignment->occupation_percent * (float)$roleAssignment->allocation_percent / 100.0);
                }
            }
        }

        foreach ($activityRoleLoads as $load) {
            $project = $load->activity?->project;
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
                }
            }
        }
        unset($teamBucket, $roleBucket);

        $this->set(compact('teamBuckets', 'months'));

        return null;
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
