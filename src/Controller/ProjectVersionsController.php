<?php
declare(strict_types=1);

namespace App\Controller;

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
        $query = $this->ProjectVersions->find()
            ->contain(['Projects']);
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
        $projectVersion = $this->ProjectVersions->get($id, contain: ['Projects', 'Activities', 'Milestones', 'PublicationReports']);
        $this->set(compact('projectVersion'));
    }

    /**
     * Add method
     *
     * @return \Cake\Http\Response|null|void Redirects on successful add, renders view otherwise.
     */
    public function add()
    {
        $projectVersion = $this->ProjectVersions->newEmptyEntity();
        if ($this->request->is('post')) {
            $projectVersion = $this->ProjectVersions->patchEntity($projectVersion, $this->request->getData());
            if ($this->ProjectVersions->save($projectVersion)) {
                $this->Flash->success(__('The project version has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The project version could not be saved. Please, try again.'));
        }
        $projects = $this->ProjectVersions->Projects->find('list', limit: 200)->all();
        $this->set(compact('projectVersion', 'projects'));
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
        $projectVersion = $this->ProjectVersions->get($id, contain: []);
        if ($this->request->is(['patch', 'post', 'put'])) {
            $projectVersion = $this->ProjectVersions->patchEntity($projectVersion, $this->request->getData());
            if ($this->ProjectVersions->save($projectVersion)) {
                $this->Flash->success(__('The project version has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The project version could not be saved. Please, try again.'));
        }
        $projects = $this->ProjectVersions->Projects->find('list', limit: 200)->all();
        $this->set(compact('projectVersion', 'projects'));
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
        $projectVersion = $this->ProjectVersions->get($id);
        if ($this->ProjectVersions->delete($projectVersion)) {
            $this->Flash->success(__('The project version has been deleted.'));
        } else {
            $this->Flash->error(__('The project version could not be deleted. Please, try again.'));
        }

        return $this->redirect(['action' => 'index']);
    }
}
