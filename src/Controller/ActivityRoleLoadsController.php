<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\ORM\Query\SelectQuery;

/**
 * ActivityRoleLoads Controller
 *
 * @property \App\Model\Table\ActivityRoleLoadsTable $ActivityRoleLoads
 */
class ActivityRoleLoadsController extends AppController
{
    /**
     * Index method
     *
     * @return \Cake\Http\Response|null|void Renders view
     */
    public function index()
    {
        $query = $this->ActivityRoleLoads->find()
            ->matching('Activities', function (SelectQuery $query): SelectQuery {
                return $query->matching('Projects', function (SelectQuery $query): SelectQuery {
                    return $this->accessibleProjectsQuery($query);
                });
            })
            ->contain(['Activities' => ['Projects', 'ProjectVersions' => ['Projects']], 'Roles']);
        $activityRoleLoads = $this->paginate($query);

        $this->set(compact('activityRoleLoads'));
    }

    /**
     * View method
     *
     * @param string|null $id Activity Role Load id.
     * @return \Cake\Http\Response|null|void Renders view
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function view(?string $id = null)
    {
        $activityRoleLoad = $this->ActivityRoleLoads->get($id, contain: ['Activities' => ['Projects', 'ProjectVersions' => ['Projects']], 'Roles']);
        if ($response = $this->projectAccessDeniedResponse($activityRoleLoad->activity->project ?? $activityRoleLoad->activity->project_version->project)) {
            return $response;
        }
        $this->set(compact('activityRoleLoad'));
    }

    /**
     * Add method
     *
     * @return \Cake\Http\Response|null|void Redirects on successful add, renders view otherwise.
     */
    public function add()
    {
        $activityRoleLoad = $this->ActivityRoleLoads->newEmptyEntity();
        if ($this->request->is('post')) {
            $activityRoleLoad = $this->ActivityRoleLoads->patchEntity($activityRoleLoad, $this->request->getData());
            if (isset($activityRoleLoad->activity_id)) {
                $activity = $this->ActivityRoleLoads->Activities->get((int)$activityRoleLoad->activity_id, contain: ['Projects', 'ProjectVersions' => ['Projects']]);
                if ($response = $this->projectManageDeniedResponse($activity->project ?? $activity->project_version->project)) {
                    return $response;
                }
            }
            if ($this->ActivityRoleLoads->save($activityRoleLoad)) {
                $this->Flash->success(__('The activity role load has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The activity role load could not be saved. Please, try again.'));
        }
        $activities = $this->ActivityRoleLoads->Activities->find('list', limit: 200)->all();
        $roles = $this->ActivityRoleLoads->Roles->find('list', limit: 200)->all();
        $this->set(compact('activityRoleLoad', 'activities', 'roles'));
    }

    /**
     * Edit method
     *
     * @param string|null $id Activity Role Load id.
     * @return \Cake\Http\Response|null|void Redirects on successful edit, renders view otherwise.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function edit(?string $id = null)
    {
        $activityRoleLoad = $this->ActivityRoleLoads->get($id, contain: ['Activities' => ['Projects', 'ProjectVersions' => ['Projects']]]);
        if ($response = $this->projectManageDeniedResponse($activityRoleLoad->activity->project ?? $activityRoleLoad->activity->project_version->project)) {
            return $response;
        }
        if ($this->request->is(['patch', 'post', 'put'])) {
            $activityRoleLoad = $this->ActivityRoleLoads->patchEntity($activityRoleLoad, $this->request->getData());
            if (isset($activityRoleLoad->activity_id)) {
                $activity = $this->ActivityRoleLoads->Activities->get((int)$activityRoleLoad->activity_id, contain: ['Projects', 'ProjectVersions' => ['Projects']]);
                if ($response = $this->projectManageDeniedResponse($activity->project ?? $activity->project_version->project)) {
                    return $response;
                }
            }
            if ($this->ActivityRoleLoads->save($activityRoleLoad)) {
                $this->Flash->success(__('The activity role load has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The activity role load could not be saved. Please, try again.'));
        }
        $activities = $this->ActivityRoleLoads->Activities->find('list', limit: 200)->all();
        $roles = $this->ActivityRoleLoads->Roles->find('list', limit: 200)->all();
        $this->set(compact('activityRoleLoad', 'activities', 'roles'));
    }

    /**
     * Delete method
     *
     * @param string|null $id Activity Role Load id.
     * @return \Cake\Http\Response|null Redirects to index.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function delete(?string $id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $activityRoleLoad = $this->ActivityRoleLoads->get($id, contain: ['Activities' => ['Projects', 'ProjectVersions' => ['Projects']]]);
        if ($response = $this->projectManageDeniedResponse($activityRoleLoad->activity->project ?? $activityRoleLoad->activity->project_version->project)) {
            return $response;
        }
        if ($this->ActivityRoleLoads->delete($activityRoleLoad)) {
            $this->Flash->success(__('The activity role load has been deleted.'));
        } else {
            $this->Flash->error(__('The activity role load could not be deleted. Please, try again.'));
        }

        return $this->redirect(['action' => 'index']);
    }
}
