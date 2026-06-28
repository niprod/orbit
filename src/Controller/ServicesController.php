<?php
declare(strict_types=1);

namespace App\Controller;

/**
 * Services Controller
 *
 * @property \App\Model\Table\ServicesTable $Services
 */
class ServicesController extends AppController
{
    /**
     * Index method
     *
     * @return \Cake\Http\Response|null|void Renders view
     */
    public function index()
    {
        $query = $this->Services->find()
            ->contain(['Departments', 'ResponsibleUsers']);
        $services = $this->paginate($query);
        $serviceIds = [];
        foreach ($services as $service) {
            $serviceIds[] = (int)$service->id;
        }

        $teamCounts = [];
        $projectCounts = [];
        if ($serviceIds !== []) {
            $teamsQuery = $this->Services->Teams->find();
            $teamRows = $teamsQuery
                ->select([
                    'service_id',
                    'team_count' => $teamsQuery->func()->count('*'),
                ])
                ->where(['service_id IN' => $serviceIds])
                ->groupBy(['service_id'])
                ->all();
            foreach ($teamRows as $row) {
                $teamCounts[(int)$row->service_id] = (int)$row->team_count;
            }

            $projectsQuery = $this->Services->Projects->find();
            $projectRows = $projectsQuery
                ->select([
                    'service_id',
                    'project_count' => $projectsQuery->func()->count('*'),
                ])
                ->where(['service_id IN' => $serviceIds])
                ->groupBy(['service_id'])
                ->all();
            foreach ($projectRows as $row) {
                $projectCounts[(int)$row->service_id] = (int)$row->project_count;
            }
        }

        $this->set(compact('services', 'teamCounts', 'projectCounts'));
    }

    /**
     * View method
     *
     * @param string|null $id Service id.
     * @return \Cake\Http\Response|null|void Renders view
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function view(?string $id = null)
    {
        $service = $this->Services->get($id, contain: ['Departments', 'ResponsibleUsers', 'Projects', 'Teams', 'UserPermissions']);
        $this->set(compact('service'));
    }

    /**
     * Add method
     *
     * @return \Cake\Http\Response|null|void Redirects on successful add, renders view otherwise.
     */
    public function add()
    {
        if ($response = $this->requireAdminAccess()) {
            return $response;
        }
        $service = $this->Services->newEmptyEntity();
        if ($this->request->is('post')) {
            $service = $this->Services->patchEntity($service, $this->request->getData());
            if ($this->Services->save($service)) {
                $this->Flash->success(__('The service has been saved.'));

                if ($returnUrl = (string)$this->request->getData('return_url')) {
                    return $this->redirect($returnUrl);
                }

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The service could not be saved. Please, try again.'));
        }
        $departments = $this->Services->Departments->find('list', limit: 200)->all();
        $responsibleUsers = $this->Services->ResponsibleUsers->find('list', limit: 200)->all();
        $this->set(compact('service', 'departments', 'responsibleUsers'));
    }

    /**
     * Edit method
     *
     * @param string|null $id Service id.
     * @return \Cake\Http\Response|null|void Redirects on successful edit, renders view otherwise.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function edit(?string $id = null)
    {
        if ($response = $this->requireAdminAccess()) {
            return $response;
        }
        $service = $this->Services->get($id, contain: []);
        if ($this->request->is(['patch', 'post', 'put'])) {
            $service = $this->Services->patchEntity($service, $this->request->getData());
            if ($this->Services->save($service)) {
                $this->Flash->success(__('The service has been saved.'));

                if ($returnUrl = (string)$this->request->getData('return_url')) {
                    return $this->redirect($returnUrl);
                }

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The service could not be saved. Please, try again.'));
        }
        $departments = $this->Services->Departments->find('list', limit: 200)->all();
        $responsibleUsers = $this->Services->ResponsibleUsers->find('list', limit: 200)->all();
        $this->set(compact('service', 'departments', 'responsibleUsers'));
    }

    /**
     * Delete method
     *
     * @param string|null $id Service id.
     * @return \Cake\Http\Response|null Redirects to index.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function delete(?string $id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        if ($response = $this->requireAdminAccess()) {
            return $response;
        }
        $service = $this->Services->get($id);
        if ($this->Services->delete($service)) {
            $this->Flash->success(__('The service has been deleted.'));
        } else {
            $this->Flash->error(__('The service could not be deleted. Please, try again.'));
        }

        if ($returnUrl = (string)$this->request->getData('return_url')) {
            return $this->redirect($returnUrl);
        }

        return $this->redirect(['action' => 'index']);
    }
}
