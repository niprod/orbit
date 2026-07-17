<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\ORM\Query\SelectQuery;

/**
 * Activities Controller
 *
 * @property \App\Model\Table\ActivitiesTable $Activities
 */
class ActivitiesController extends AppController
{
    /**
     * Index method
     *
     * @return \Cake\Http\Response|null|void Renders view
     */
    public function index()
    {
        $query = $this->accessibleProjectsQuery($this->Activities->find()->matching('Projects', function (SelectQuery $query): SelectQuery {
            return $this->accessibleProjectsQuery($query);
        }))
            ->contain(['ProjectVersions', 'Projects', 'ParentActivities', 'Roles']);
        $activities = $this->paginate($query);

        $this->set(compact('activities'));
    }

    /**
     * View method
     *
     * @param string|null $id Activity id.
     * @return \Cake\Http\Response|null|void Renders view
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function view(?string $id = null)
    {
        $activity = $this->Activities->get($id, contain: ['ProjectVersions' => ['Projects'], 'Projects', 'ParentActivities', 'Roles', 'ActivityMilestoneDependencies', 'ActivityRoleLoads', 'Milestones']);
        if ($response = $this->projectAccessDeniedResponse($activity->project_version->project ?? $activity->project)) {
            return $response;
        }
        $this->set(compact('activity'));
    }

    /**
     * Add method
     *
     * @return \Cake\Http\Response|null|void Redirects on successful add, renders view otherwise.
     */
    public function add()
    {
        $activity = $this->Activities->newEmptyEntity();
        $redirectVersionId = (int)($this->request->getData('project_version_id') ?? 0);
        if ($this->request->is('post')) {
            $activity = $this->Activities->patchEntity($activity, $this->request->getData());
            if ($redirectVersionId > 0) {
                $version = $this->Activities->ProjectVersions->get($redirectVersionId, contain: ['Projects']);
                if ($response = $this->projectManageDeniedResponse($version->project)) {
                    return $response;
                }
            }
            $saved = false;
            try {
                $this->Activities->getConnection()->transactional(function () use ($activity, &$saved): void {
                    if ($activity->parent_activity_id !== null) {
                        $parent = $this->Activities->get((int)$activity->parent_activity_id, contain: ['ActivityRoleLoads']);
                        if ($parent->role_id !== null || ($parent->activity_role_loads ?? []) !== []) {
                            $this->Activities->ActivityRoleLoads->deleteAll(['activity_id' => $parent->id]);
                            $parent->role_id = null;
                            if (!$this->Activities->save($parent)) {
                                throw new \RuntimeException('Unable to clear the parent activity assignments.');
                            }
                        }
                    }

                    if (!$this->Activities->save($activity)) {
                        throw new \RuntimeException('Unable to save the child activity.');
                    }
                    $saved = true;
                });
            } catch (\RuntimeException) {
                $saved = false;
            }

            if ($saved) {
                $this->Flash->success(__('The activity has been saved.'));

                if ($redirectVersionId > 0) {
                    return $this->redirect(['controller' => 'ProjectVersions', 'action' => 'view', $redirectVersionId]);
                }

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The activity could not be saved. Please, try again.'));
        }
        $projectVersions = $this->Activities->ProjectVersions->find('list', limit: 200)->all();
        $projects = $this->Activities->Projects->find('list', limit: 200)->all();
        $parentActivities = $this->Activities->ParentActivities->find('list', limit: 200)->all();
        $roles = $this->Activities->Roles->find('list', limit: 200)->orderBy(['Roles.name' => 'ASC'])->all();
        $this->set(compact('activity', 'projectVersions', 'projects', 'parentActivities', 'roles'));
    }

    /**
     * Edit method
     *
     * @param string|null $id Activity id.
     * @return \Cake\Http\Response|null|void Redirects on successful edit, renders view otherwise.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function edit(?string $id = null)
    {
        $activity = $this->Activities->get($id, contain: ['ProjectVersions' => ['Projects']]);
        if ($response = $this->projectManageDeniedResponse($activity->project_version->project)) {
            return $response;
        }
        $redirectVersionId = (int)($this->request->getData('project_version_id') ?? $activity->project_version_id);
        if ($this->request->is(['patch', 'post', 'put'])) {
            $activity = $this->Activities->patchEntity($activity, $this->request->getData());
            if ($redirectVersionId > 0) {
                $version = $this->Activities->ProjectVersions->get($redirectVersionId, contain: ['Projects']);
                if ($response = $this->projectManageDeniedResponse($version->project)) {
                    return $response;
                }
            }
            if ($this->Activities->save($activity)) {
                $this->Flash->success(__('The activity has been saved.'));

                if ($redirectVersionId > 0) {
                    return $this->redirect(['controller' => 'ProjectVersions', 'action' => 'view', $redirectVersionId]);
                }

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The activity could not be saved. Please, try again.'));
        }
        $projectVersions = $this->Activities->ProjectVersions->find('list', limit: 200)->all();
        $projects = $this->Activities->Projects->find('list', limit: 200)->all();
        $parentActivities = $this->Activities->ParentActivities->find('list', limit: 200)->all();
        $roles = $this->Activities->Roles->find('list', limit: 200)->orderBy(['Roles.name' => 'ASC'])->all();
        $this->set(compact('activity', 'projectVersions', 'projects', 'parentActivities', 'roles'));
    }

    /**
     * Delete method
     *
     * @param string|null $id Activity id.
     * @return \Cake\Http\Response|null Redirects to index.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function delete(?string $id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $activity = $this->Activities->get($id, contain: ['ProjectVersions' => ['Projects']]);
        $redirectVersionId = (int)($this->request->getData('project_version_id') ?? $activity->project_version_id);
        if ($response = $this->projectManageDeniedResponse($activity->project_version->project)) {
            return $response;
        }
        if ($this->Activities->delete($activity)) {
            $this->Flash->success(__('The activity has been deleted.'));
        } else {
            $this->Flash->error(__('The activity could not be deleted. Please, try again.'));
        }

        if ($redirectVersionId > 0) {
            return $this->redirect(['controller' => 'ProjectVersions', 'action' => 'view', $redirectVersionId]);
        }

        return $this->redirect(['action' => 'index']);
    }
}
