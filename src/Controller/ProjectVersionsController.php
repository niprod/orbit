<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\I18n\Date;
use Cake\ORM\Query\SelectQuery;

/**
 * ProjectVersions Controller
 *
 * @property \App\Model\Table\ProjectVersionsTable $ProjectVersions
 */
class ProjectVersionsController extends AppController
{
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
                return $query->contain(['ParentActivities', 'ChildActivities', 'ActivityRoleLoads' => ['Roles'], 'ActivityMilestoneDependencies'])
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
        $leafActivities = [];
        $monthKeys = [];
        $loadsByCell = [];
        $outOfPeriodLoads = [];
        foreach ($projectVersion->activities ?? [] as $activity) {
            $activityOptions[$activity->id] = $activity->name;
            if (($activity->child_activities ?? []) === []) {
                $leafActivities[] = $activity;
                foreach ($this->activityMonthKeys($activity->start_date, $activity->end_date) as $monthKey) {
                    $monthKeys[$monthKey] = $monthKey;
                }
            }
            foreach ($activity->activity_role_loads ?? [] as $load) {
                $loadsByCell[$activity->id][$load->role_id][$load->month_key] = $load;
                $monthKeys[$load->month_key] = $load->month_key;
                if (!$this->activityCoversMonth($activity->start_date, $activity->end_date, $load->month_key)) {
                    $outOfPeriodLoads[] = $load;
                }
            }
        }
        foreach ($projectVersion->milestones ?? [] as $milestone) {
            $milestoneOptions[$milestone->id] = $milestone->name;
        }
        if ($monthKeys === []) {
            $monthKeys[(new \DateTimeImmutable('first day of this month'))->format('Y-m')] = (new \DateTimeImmutable('first day of this month'))->format('Y-m');
        }
        ksort($monthKeys);
        $monthKeys = array_values($monthKeys);

        $rolesQuery = $this->fetchTable('Roles')->find('list')->orderBy(['Roles.name' => 'ASC']);
        if ($projectVersion->project?->department_id !== null) {
            $rolesQuery->where(['Roles.department_id' => $projectVersion->project->department_id]);
        }
        $roleOptions = $rolesQuery->all()->toArray();

        $this->set(compact(
            'projectVersion',
            'activityOptions',
            'milestoneOptions',
            'canManageProject',
            'leafActivities',
            'monthKeys',
            'roleOptions',
            'loadsByCell',
            'outOfPeriodLoads'
        ));
    }

    /**
     * @return array<int, string>
     */
    private function activityMonthKeys(Date|\DateTimeInterface|null $startDate, Date|\DateTimeInterface|null $endDate): array
    {
        if ($startDate === null || $endDate === null) {
            return [];
        }

        $start = new \DateTimeImmutable($startDate->format('Y-m-01'));
        $end = new \DateTimeImmutable($endDate->format('Y-m-01'));
        if ($start > $end) {
            return [];
        }

        $months = [];
        for ($cursor = $start; $cursor <= $end; $cursor = $cursor->modify('+1 month')) {
            $months[] = $cursor->format('Y-m');
        }

        return $months;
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
