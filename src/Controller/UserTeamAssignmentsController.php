<?php
declare(strict_types=1);

namespace App\Controller;

/**
 * UserTeamAssignments Controller
 *
 * @property \App\Model\Table\UserTeamAssignmentsTable $UserTeamAssignments
 */
class UserTeamAssignmentsController extends AppController
{
    /**
     * Index method
     *
     * @return \Cake\Http\Response|null|void Renders view
     */
    public function index()
    {
        $query = $this->UserTeamAssignments->find()
            ->contain(['Users', 'Teams']);
        $userTeamAssignments = $this->paginate($query);

        $this->set(compact('userTeamAssignments'));
    }

    /**
     * View method
     *
     * @param string|null $id User Team Assignment id.
     * @return \Cake\Http\Response|null|void Renders view
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function view(?string $id = null)
    {
        $userTeamAssignment = $this->UserTeamAssignments->get($id, contain: ['Users', 'Teams', 'UserRoleAssignments']);
        $this->set(compact('userTeamAssignment'));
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
        $userTeamAssignment = $this->UserTeamAssignments->newEmptyEntity();
        if ($this->request->is('post')) {
            $userTeamAssignment = $this->UserTeamAssignments->patchEntity($userTeamAssignment, $this->request->getData());
            if ($this->UserTeamAssignments->save($userTeamAssignment)) {
                $this->Flash->success(__('The user team assignment has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The user team assignment could not be saved. Please, try again.'));
        }
        $users = $this->UserTeamAssignments->Users->find('list', limit: 200)->all();
        $teams = $this->UserTeamAssignments->Teams->find('list', limit: 200)->all();
        $this->set(compact('userTeamAssignment', 'users', 'teams'));
    }

    /**
     * Edit method
     *
     * @param string|null $id User Team Assignment id.
     * @return \Cake\Http\Response|null|void Redirects on successful edit, renders view otherwise.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function edit(?string $id = null)
    {
        if ($response = $this->requireAdminAccess()) {
            return $response;
        }
        $userTeamAssignment = $this->UserTeamAssignments->get($id, contain: []);
        if ($this->request->is(['patch', 'post', 'put'])) {
            $userTeamAssignment = $this->UserTeamAssignments->patchEntity($userTeamAssignment, $this->request->getData());
            if ($this->UserTeamAssignments->save($userTeamAssignment)) {
                $this->Flash->success(__('The user team assignment has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The user team assignment could not be saved. Please, try again.'));
        }
        $users = $this->UserTeamAssignments->Users->find('list', limit: 200)->all();
        $teams = $this->UserTeamAssignments->Teams->find('list', limit: 200)->all();
        $this->set(compact('userTeamAssignment', 'users', 'teams'));
    }

    /**
     * Delete method
     *
     * @param string|null $id User Team Assignment id.
     * @return \Cake\Http\Response|null Redirects to index.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function delete(?string $id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        if ($response = $this->requireAdminAccess()) {
            return $response;
        }
        $userTeamAssignment = $this->UserTeamAssignments->get($id);
        if ($this->UserTeamAssignments->delete($userTeamAssignment)) {
            $this->Flash->success(__('The user team assignment has been deleted.'));
        } else {
            $this->Flash->error(__('The user team assignment could not be deleted. Please, try again.'));
        }

        return $this->redirect(['action' => 'index']);
    }
}
