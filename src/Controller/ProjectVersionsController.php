<?php
declare(strict_types=1);

namespace App\Controller;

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
                return $query->contain(['ParentActivities', 'ActivityRoleLoads', 'ActivityMilestoneDependencies'])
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
        foreach ($projectVersion->activities ?? [] as $activity) {
            $activityOptions[$activity->id] = $activity->name;
        }
        foreach ($projectVersion->milestones ?? [] as $milestone) {
            $milestoneOptions[$milestone->id] = $milestone->name;
        }

        $this->set(compact('projectVersion', 'activityOptions', 'milestoneOptions', 'canManageProject'));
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
