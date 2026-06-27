<?php
declare(strict_types=1);

namespace App\Controller;

/**
 * UserRoleAssignments Controller
 *
 * @property \App\Model\Table\UserRoleAssignmentsTable $UserRoleAssignments
 */
class UserRoleAssignmentsController extends AppController
{
    /**
     * Index method
     *
     * @return \Cake\Http\Response|null|void Renders view
     */
    public function index()
    {
        $query = $this->UserRoleAssignments->find()
            ->contain(['UserTeamAssignments', 'Roles']);
        $userRoleAssignments = $this->paginate($query);

        $this->set(compact('userRoleAssignments'));
    }

    /**
     * View method
     *
     * @param string|null $id User Role Assignment id.
     * @return \Cake\Http\Response|null|void Renders view
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function view(?string $id = null)
    {
        $userRoleAssignment = $this->UserRoleAssignments->get($id, contain: ['UserTeamAssignments', 'Roles']);
        $this->set(compact('userRoleAssignment'));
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
        $userRoleAssignment = $this->UserRoleAssignments->newEmptyEntity();
        if ($this->request->is('post')) {
            $userRoleAssignment = $this->UserRoleAssignments->patchEntity($userRoleAssignment, $this->request->getData());
            if ($this->UserRoleAssignments->save($userRoleAssignment)) {
                $this->Flash->success(__('The user role assignment has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The user role assignment could not be saved. Please, try again.'));
        }
        $userTeamAssignments = $this->UserRoleAssignments->UserTeamAssignments->find('list', limit: 200)->all();
        $roles = $this->UserRoleAssignments->Roles->find('list', limit: 200)->all();
        $this->set(compact('userRoleAssignment', 'userTeamAssignments', 'roles'));
    }

    /**
     * Edit method
     *
     * @param string|null $id User Role Assignment id.
     * @return \Cake\Http\Response|null|void Redirects on successful edit, renders view otherwise.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function edit(?string $id = null)
    {
        if ($response = $this->requireAdminAccess()) {
            return $response;
        }
        $userRoleAssignment = $this->UserRoleAssignments->get($id, contain: []);
        if ($this->request->is(['patch', 'post', 'put'])) {
            $userRoleAssignment = $this->UserRoleAssignments->patchEntity($userRoleAssignment, $this->request->getData());
            if ($this->UserRoleAssignments->save($userRoleAssignment)) {
                $this->Flash->success(__('The user role assignment has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The user role assignment could not be saved. Please, try again.'));
        }
        $userTeamAssignments = $this->UserRoleAssignments->UserTeamAssignments->find('list', limit: 200)->all();
        $roles = $this->UserRoleAssignments->Roles->find('list', limit: 200)->all();
        $this->set(compact('userRoleAssignment', 'userTeamAssignments', 'roles'));
    }

    /**
     * Delete method
     *
     * @param string|null $id User Role Assignment id.
     * @return \Cake\Http\Response|null Redirects to index.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function delete(?string $id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        if ($response = $this->requireAdminAccess()) {
            return $response;
        }
        $userRoleAssignment = $this->UserRoleAssignments->get($id);
        if ($this->UserRoleAssignments->delete($userRoleAssignment)) {
            $this->Flash->success(__('The user role assignment has been deleted.'));
        } else {
            $this->Flash->error(__('The user role assignment could not be deleted. Please, try again.'));
        }

        return $this->redirect(['action' => 'index']);
    }
}
