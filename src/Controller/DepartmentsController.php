<?php
declare(strict_types=1);

namespace App\Controller;

/**
 * Departments Controller
 *
 * @property \App\Model\Table\DepartmentsTable $Departments
 */
class DepartmentsController extends AppController
{
    /**
     * Index method
     *
     * @return \Cake\Http\Response|null|void Renders view
     */
    public function index()
    {
        $query = $this->Departments->find()
            ->contain(['ResponsibleUsers']);
        $departments = $this->paginate($query);
        $departmentIds = [];
        foreach ($departments as $department) {
            $departmentIds[] = (int)$department->id;
        }

        $serviceCounts = [];
        $teamCounts = [];
        $projectCounts = [];
        $roleCounts = [];
        if ($departmentIds !== []) {
            $servicesQuery = $this->Departments->Services->find();
            $serviceRows = $servicesQuery
                ->select([
                    'department_id',
                    'service_count' => $servicesQuery->func()->count('*'),
                ])
                ->where(['department_id IN' => $departmentIds])
                ->groupBy(['department_id'])
                ->all();
            foreach ($serviceRows as $row) {
                $serviceCounts[(int)$row->department_id] = (int)$row->service_count;
            }

            $teamsQuery = $this->Departments->Teams->find();
            $teamRows = $teamsQuery
                ->select([
                    'department_id',
                    'team_count' => $teamsQuery->func()->count('*'),
                ])
                ->where(['department_id IN' => $departmentIds])
                ->groupBy(['department_id'])
                ->all();
            foreach ($teamRows as $row) {
                $teamCounts[(int)$row->department_id] = (int)$row->team_count;
            }

            $projectsQuery = $this->Departments->Projects->find();
            $projectRows = $projectsQuery
                ->select([
                    'department_id',
                    'project_count' => $projectsQuery->func()->count('*'),
                ])
                ->where(['department_id IN' => $departmentIds])
                ->groupBy(['department_id'])
                ->all();
            foreach ($projectRows as $row) {
                $projectCounts[(int)$row->department_id] = (int)$row->project_count;
            }

            $rolesQuery = $this->Departments->Roles->find();
            $roleRows = $rolesQuery
                ->select([
                    'department_id',
                    'role_count' => $rolesQuery->func()->count('*'),
                ])
                ->where(['department_id IN' => $departmentIds])
                ->groupBy(['department_id'])
                ->all();
            foreach ($roleRows as $row) {
                $roleCounts[(int)$row->department_id] = (int)$row->role_count;
            }
        }

        $this->set(compact('departments', 'serviceCounts', 'teamCounts', 'projectCounts', 'roleCounts'));
    }

    /**
     * View method
     *
     * @param string|null $id Department id.
     * @return \Cake\Http\Response|null|void Renders view
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function view(?string $id = null)
    {
        $department = $this->Departments->get($id, contain: ['ResponsibleUsers', 'Projects', 'Roles', 'Services', 'Teams', 'UserPermissions']);
        $responsibleUsers = $this->Departments->ResponsibleUsers->find('list', limit: 200)->all();
        $this->set(compact('department', 'responsibleUsers'));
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
        $department = $this->Departments->newEmptyEntity();
        if ($this->request->is('post')) {
            $department = $this->Departments->patchEntity($department, $this->request->getData());
            if ($this->Departments->save($department)) {
                $this->Flash->success(__('The department has been saved.'));

                if ($returnUrl = (string)$this->request->getData('return_url')) {
                    return $this->redirect($returnUrl);
                }

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The department could not be saved. Please, try again.'));
        }
        $responsibleUsers = $this->Departments->ResponsibleUsers->find('list', limit: 200)->all();
        $this->set(compact('department', 'responsibleUsers'));
    }

    /**
     * Edit method
     *
     * @param string|null $id Department id.
     * @return \Cake\Http\Response|null|void Redirects on successful edit, renders view otherwise.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function edit(?string $id = null)
    {
        if ($response = $this->requireAdminAccess()) {
            return $response;
        }
        $department = $this->Departments->get($id, contain: []);
        if ($this->request->is(['patch', 'post', 'put'])) {
            $department = $this->Departments->patchEntity($department, $this->request->getData());
            if ($this->Departments->save($department)) {
                $this->Flash->success(__('The department has been saved.'));

                if ($returnUrl = (string)$this->request->getData('return_url')) {
                    return $this->redirect($returnUrl);
                }

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The department could not be saved. Please, try again.'));
        }
        $responsibleUsers = $this->Departments->ResponsibleUsers->find('list', limit: 200)->all();
        $this->set(compact('department', 'responsibleUsers'));
    }

    /**
     * Delete method
     *
     * @param string|null $id Department id.
     * @return \Cake\Http\Response|null Redirects to index.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function delete(?string $id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        if ($response = $this->requireAdminAccess()) {
            return $response;
        }
        $department = $this->Departments->get($id);
        if ($this->Departments->delete($department)) {
            $this->Flash->success(__('The department has been deleted.'));
        } else {
            $this->Flash->error(__('The department could not be deleted. Please, try again.'));
        }

        if ($returnUrl = (string)$this->request->getData('return_url')) {
            return $this->redirect($returnUrl);
        }

        return $this->redirect(['action' => 'index']);
    }
}
