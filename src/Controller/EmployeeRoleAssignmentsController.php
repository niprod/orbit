<?php
declare(strict_types=1);

namespace App\Controller;

/**
 * EmployeeRoleAssignments Controller
 *
 * @property \App\Model\Table\EmployeeRoleAssignmentsTable $EmployeeRoleAssignments
 */
class EmployeeRoleAssignmentsController extends AppController
{
    /**
     * Index method
     *
     * @return \Cake\Http\Response|null|void Renders view
     */
    public function index()
    {
        $query = $this->EmployeeRoleAssignments->find()
            ->contain(['EmployeeTeamAssignments', 'Roles']);
        $employeeRoleAssignments = $this->paginate($query);

        $this->set(compact('employeeRoleAssignments'));
    }

    /**
     * View method
     *
     * @param string|null $id Employee Role Assignment id.
     * @return \Cake\Http\Response|null|void Renders view
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function view(?string $id = null)
    {
        $employeeRoleAssignment = $this->EmployeeRoleAssignments->get($id, [
            'contain' => ['EmployeeTeamAssignments', 'Roles'],
        ]);
        $this->set(compact('employeeRoleAssignment'));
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
        $employeeRoleAssignment = $this->EmployeeRoleAssignments->newEmptyEntity();
        if ($this->request->is('post')) {
            $employeeRoleAssignment = $this->EmployeeRoleAssignments->patchEntity($employeeRoleAssignment, $this->request->getData());
            if ($this->EmployeeRoleAssignments->save($employeeRoleAssignment)) {
                $this->Flash->success(__('The employee role assignment has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The employee role assignment could not be saved. Please, try again.'));
        }
        if (!$this->request->is('post')) {
            foreach (['employee_team_assignment_id', 'start_month', 'end_month', 'allocation_percent'] as $field) {
                $value = $this->request->getQuery($field);
                if ($value !== null) {
                    $employeeRoleAssignment->set($field, $value);
                }
            }
        }
        $employeeTeamAssignments = $this->EmployeeRoleAssignments->EmployeeTeamAssignments->find('list', [
            'limit' => 200,
        ])->all();
        $roles = $this->EmployeeRoleAssignments->Roles->find('list', [
            'limit' => 200,
        ])->all();
        $this->set(compact('employeeRoleAssignment', 'employeeTeamAssignments', 'roles'));
    }

    /**
     * Edit method
     *
     * @param string|null $id Employee Role Assignment id.
     * @return \Cake\Http\Response|null|void Redirects on successful edit, renders view otherwise.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function edit(?string $id = null)
    {
        if ($response = $this->requireAdminAccess()) {
            return $response;
        }
        $employeeRoleAssignment = $this->EmployeeRoleAssignments->get($id, [
            'contain' => [],
        ]);
        if ($this->request->is(['patch', 'post', 'put'])) {
            $employeeRoleAssignment = $this->EmployeeRoleAssignments->patchEntity($employeeRoleAssignment, $this->request->getData());
            if ($this->EmployeeRoleAssignments->save($employeeRoleAssignment)) {
                $this->Flash->success(__('The employee role assignment has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The employee role assignment could not be saved. Please, try again.'));
        }
        $employeeTeamAssignments = $this->EmployeeRoleAssignments->EmployeeTeamAssignments->find('list', [
            'limit' => 200,
        ])->all();
        $roles = $this->EmployeeRoleAssignments->Roles->find('list', [
            'limit' => 200,
        ])->all();
        $this->set(compact('employeeRoleAssignment', 'employeeTeamAssignments', 'roles'));
    }

    /**
     * Delete method
     *
     * @param string|null $id Employee Role Assignment id.
     * @return \Cake\Http\Response|null Redirects to index.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function delete(?string $id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        if ($response = $this->requireAdminAccess()) {
            return $response;
        }
        $employeeRoleAssignment = $this->EmployeeRoleAssignments->get($id);
        if ($this->EmployeeRoleAssignments->delete($employeeRoleAssignment)) {
            $this->Flash->success(__('The employee role assignment has been deleted.'));
        } else {
            $this->Flash->error(__('The employee role assignment could not be deleted. Please, try again.'));
        }

        return $this->redirect(['action' => 'index']);
    }
}
