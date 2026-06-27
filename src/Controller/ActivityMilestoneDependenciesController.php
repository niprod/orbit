<?php
declare(strict_types=1);

namespace App\Controller;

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
            ->contain(['Activities', 'SourceProjects']);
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
        $activityMilestoneDependency = $this->ActivityMilestoneDependencies->get($id, contain: ['Activities', 'SourceProjects']);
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
        $activityMilestoneDependency = $this->ActivityMilestoneDependencies->get($id, contain: []);
        if ($this->request->is(['patch', 'post', 'put'])) {
            $activityMilestoneDependency = $this->ActivityMilestoneDependencies->patchEntity($activityMilestoneDependency, $this->request->getData());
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
        $activityMilestoneDependency = $this->ActivityMilestoneDependencies->get($id);
        if ($this->ActivityMilestoneDependencies->delete($activityMilestoneDependency)) {
            $this->Flash->success(__('The activity milestone dependency has been deleted.'));
        } else {
            $this->Flash->error(__('The activity milestone dependency could not be deleted. Please, try again.'));
        }

        return $this->redirect(['action' => 'index']);
    }
}
