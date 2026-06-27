<?php
declare(strict_types=1);

namespace App\Controller;

/**
 * EmployeeTeamAssignments Controller
 *
 * @property \App\Model\Table\EmployeeTeamAssignmentsTable $EmployeeTeamAssignments
 */
class EmployeeTeamAssignmentsController extends AppController
{
    /**
     * Index method
     *
     * @return \Cake\Http\Response|null|void Renders view
     */
    public function index()
    {
        $query = $this->EmployeeTeamAssignments->find()
            ->contain(['Employees', 'Teams']);
        $employeeTeamAssignments = $this->paginate($query);

        $this->set(compact('employeeTeamAssignments'));
    }

    /**
     * View method
     *
     * @param string|null $id Employee Team Assignment id.
     * @return \Cake\Http\Response|null|void Renders view
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function view(?string $id = null)
    {
        $employeeTeamAssignment = $this->EmployeeTeamAssignments->get($id, [
            'contain' => ['Employees', 'Teams', 'EmployeeRoleAssignments'],
        ]);
        $this->set(compact('employeeTeamAssignment'));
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
        $employeeTeamAssignment = $this->EmployeeTeamAssignments->newEmptyEntity();
        if ($this->request->is('post')) {
            $data = $this->request->getData();
            $now = date('Y-m-d H:i:s');
            $data += [
                'created_at' => $now,
                'updated_at' => $now,
            ];
            $employeeTeamAssignment = $this->EmployeeTeamAssignments->patchEntity($employeeTeamAssignment, $data);
            if ($this->EmployeeTeamAssignments->save($employeeTeamAssignment)) {
                $this->Flash->success(__('L’affectation à l’équipe a été ajoutée.'));

                return $this->redirect(['controller' => 'Employees', 'action' => 'index']);
            }
            $this->Flash->error(__('L’affectation à l’équipe n’a pas pu être enregistrée. Vérifiez les champs puis réessayez.'));
        }
        if (!$this->request->is('post')) {
            foreach (['employee_id', 'start_month', 'end_month', 'occupation_percent'] as $field) {
                $value = $this->request->getQuery($field);
                if ($value !== null) {
                    $employeeTeamAssignment->set($field, $value);
                }
            }
        }
        $selectedEmployee = null;
        $selectedEmployeeId = $employeeTeamAssignment->employee_id;
        if ($selectedEmployeeId !== null && $selectedEmployeeId !== '') {
            $selectedEmployee = $this->EmployeeTeamAssignments->Employees->find()
                ->where(['Employees.id' => $selectedEmployeeId])
                ->first();
        }

        $employees = $this->EmployeeTeamAssignments->Employees->find('list')
            ->limit(200)
            ->all();
        $teams = $this->EmployeeTeamAssignments->Teams->find('list')
            ->limit(200)
            ->all();
        $this->set(compact('employeeTeamAssignment', 'employees', 'teams', 'selectedEmployee'));
    }

    /**
     * Edit method
     *
     * @param string|null $id Employee Team Assignment id.
     * @return \Cake\Http\Response|null|void Redirects on successful edit, renders view otherwise.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function edit(?string $id = null)
    {
        if ($response = $this->requireAdminAccess()) {
            return $response;
        }
        $employeeTeamAssignment = $this->EmployeeTeamAssignments->get($id, [
            'contain' => [],
        ]);
        if ($this->request->is(['patch', 'post', 'put'])) {
            $employeeTeamAssignment = $this->EmployeeTeamAssignments->patchEntity($employeeTeamAssignment, $this->request->getData());
            if ($this->EmployeeTeamAssignments->save($employeeTeamAssignment)) {
                $this->Flash->success(__('The employee team assignment has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The employee team assignment could not be saved. Please, try again.'));
        }
        $employees = $this->EmployeeTeamAssignments->Employees->find('list', [
            'limit' => 200,
        ])->all();
        $teams = $this->EmployeeTeamAssignments->Teams->find('list', [
            'limit' => 200,
        ])->all();
        $this->set(compact('employeeTeamAssignment', 'employees', 'teams'));
    }

    /**
     * Delete method
     *
     * @param string|null $id Employee Team Assignment id.
     * @return \Cake\Http\Response|null Redirects to index.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function delete(?string $id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        if ($response = $this->requireAdminAccess()) {
            return $response;
        }
        $employeeTeamAssignment = $this->EmployeeTeamAssignments->get($id);
        if ($this->EmployeeTeamAssignments->delete($employeeTeamAssignment)) {
            $this->Flash->success(__('The employee team assignment has been deleted.'));
        } else {
            $this->Flash->error(__('The employee team assignment could not be deleted. Please, try again.'));
        }

        return $this->redirect(['action' => 'index']);
    }
}
