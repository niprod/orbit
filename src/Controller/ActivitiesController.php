<?php
declare(strict_types=1);

namespace App\Controller;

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
        $query = $this->Activities->find()
            ->contain(['ProjectVersions', 'Projects', 'ParentActivities']);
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
        $activity = $this->Activities->get($id, contain: ['ProjectVersions', 'Projects', 'ParentActivities', 'ActivityMilestoneDependencies', 'ActivityRoleLoads', 'Milestones']);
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
        $this->set(compact('activity', 'projectVersions', 'projects', 'parentActivities'));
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
        $activity = $this->Activities->get($id, contain: []);
        $redirectVersionId = (int)($this->request->getData('project_version_id') ?? $activity->project_version_id);
        if ($this->request->is(['patch', 'post', 'put'])) {
            $activity = $this->Activities->patchEntity($activity, $this->request->getData());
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
        $this->set(compact('activity', 'projectVersions', 'projects', 'parentActivities'));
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
        $activity = $this->Activities->get($id);
        if ($this->Activities->delete($activity)) {
            $this->Flash->success(__('The activity has been deleted.'));
        } else {
            $this->Flash->error(__('The activity could not be deleted. Please, try again.'));
        }

        return $this->redirect(['action' => 'index']);
    }
}
