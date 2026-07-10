<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\ORM\Query\SelectQuery;

/**
 * ActivityMilestoneDependencies Controller
 *
 * @property \App\Model\Table\ActivityMilestoneDependenciesTable $ActivityMilestoneDependencies
 */
class ActivityMilestoneDependenciesController extends AppController
{
    /**
     * Index method
     *
     * @return \Cake\Http\Response|null|void Renders view
     */
    public function index()
    {
        $query = $this->ActivityMilestoneDependencies->find()
            ->matching('Activities', function (SelectQuery $query): SelectQuery {
                return $query->matching('Projects', function (SelectQuery $query): SelectQuery {
                    return $this->accessibleProjectsQuery($query);
                });
            })
            ->contain(['Activities' => ['Projects', 'ProjectVersions' => ['Projects']], 'SourceProjects']);
        $activityMilestoneDependencies = $this->paginate($query);

        $this->set(compact('activityMilestoneDependencies'));
    }

    /**
     * View method
     *
     * @param string|null $id Activity Milestone Dependency id.
     * @return \Cake\Http\Response|null|void Renders view
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function view(?string $id = null)
    {
        $activityMilestoneDependency = $this->ActivityMilestoneDependencies->get($id, contain: ['Activities' => ['Projects', 'ProjectVersions' => ['Projects']], 'SourceProjects']);
        if ($response = $this->projectAccessDeniedResponse($activityMilestoneDependency->activity->project ?? $activityMilestoneDependency->activity->project_version->project)) {
            return $response;
        }
        $this->set(compact('activityMilestoneDependency'));
    }

    /**
     * Add method
     *
     * @return \Cake\Http\Response|null|void Redirects on successful add, renders view otherwise.
     */
    public function add()
    {
        $activityMilestoneDependency = $this->ActivityMilestoneDependencies->newEmptyEntity();
        if ($this->request->is('post')) {
            $activityMilestoneDependency = $this->ActivityMilestoneDependencies->patchEntity($activityMilestoneDependency, $this->request->getData());
            if (isset($activityMilestoneDependency->activity_id)) {
                $activity = $this->ActivityMilestoneDependencies->Activities->get((int)$activityMilestoneDependency->activity_id, contain: ['Projects', 'ProjectVersions' => ['Projects']]);
                if ($response = $this->projectManageDeniedResponse($activity->project ?? $activity->project_version->project)) {
                    return $response;
                }
            }
            if ($this->ActivityMilestoneDependencies->save($activityMilestoneDependency)) {
                $this->Flash->success(__('The activity milestone dependency has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The activity milestone dependency could not be saved. Please, try again.'));
        }
        $activities = $this->ActivityMilestoneDependencies->Activities->find('list', limit: 200)->all();
        $sourceProjects = $this->ActivityMilestoneDependencies->SourceProjects->find('list', limit: 200)->all();
        $this->set(compact('activityMilestoneDependency', 'activities', 'sourceProjects'));
    }

    /**
     * Edit method
     *
     * @param string|null $id Activity Milestone Dependency id.
     * @return \Cake\Http\Response|null|void Redirects on successful edit, renders view otherwise.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function edit(?string $id = null)
    {
        $activityMilestoneDependency = $this->ActivityMilestoneDependencies->get($id, contain: ['Activities' => ['Projects', 'ProjectVersions' => ['Projects']]]);
        if ($response = $this->projectManageDeniedResponse($activityMilestoneDependency->activity->project ?? $activityMilestoneDependency->activity->project_version->project)) {
            return $response;
        }
        if ($this->request->is(['patch', 'post', 'put'])) {
            $activityMilestoneDependency = $this->ActivityMilestoneDependencies->patchEntity($activityMilestoneDependency, $this->request->getData());
            if (isset($activityMilestoneDependency->activity_id)) {
                $activity = $this->ActivityMilestoneDependencies->Activities->get((int)$activityMilestoneDependency->activity_id, contain: ['Projects', 'ProjectVersions' => ['Projects']]);
                if ($response = $this->projectManageDeniedResponse($activity->project ?? $activity->project_version->project)) {
                    return $response;
                }
            }
            if ($this->ActivityMilestoneDependencies->save($activityMilestoneDependency)) {
                $this->Flash->success(__('The activity milestone dependency has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The activity milestone dependency could not be saved. Please, try again.'));
        }
        $activities = $this->ActivityMilestoneDependencies->Activities->find('list', limit: 200)->all();
        $sourceProjects = $this->ActivityMilestoneDependencies->SourceProjects->find('list', limit: 200)->all();
        $this->set(compact('activityMilestoneDependency', 'activities', 'sourceProjects'));
    }

    /**
     * Delete method
     *
     * @param string|null $id Activity Milestone Dependency id.
     * @return \Cake\Http\Response|null Redirects to index.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function delete(?string $id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $activityMilestoneDependency = $this->ActivityMilestoneDependencies->get($id, contain: ['Activities' => ['Projects', 'ProjectVersions' => ['Projects']]]);
        if ($response = $this->projectManageDeniedResponse($activityMilestoneDependency->activity->project ?? $activityMilestoneDependency->activity->project_version->project)) {
            return $response;
        }
        if ($this->ActivityMilestoneDependencies->delete($activityMilestoneDependency)) {
            $this->Flash->success(__('The activity milestone dependency has been deleted.'));
        } else {
            $this->Flash->error(__('The activity milestone dependency could not be deleted. Please, try again.'));
        }

        return $this->redirect(['action' => 'index']);
    }
}
