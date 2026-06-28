<?php
declare(strict_types=1);

namespace App\Controller;

/**
 * UserPermissions Controller
 *
 * @property \App\Model\Table\UserPermissionsTable $UserPermissions
 */
class UserPermissionsController extends AppController
{
    /**
     * Index method
     *
     * @return \Cake\Http\Response|null|void Renders view
     */
    public function index()
    {
        $query = $this->UserPermissions->find()
            ->contain(['Users', 'Departments', 'Services']);
        $userPermissions = $this->paginate($query);
        $users = $this->fetchTable('Users')->find()
            ->orderBy(['Users.last_name' => 'ASC', 'Users.first_name' => 'ASC'])
            ->limit(12)
            ->all();
        $departments = $this->fetchTable('Departments')->find()
            ->orderBy(['Departments.name' => 'ASC'])
            ->limit(12)
            ->all();
        $services = $this->fetchTable('Services')->find()
            ->contain(['Departments'])
            ->orderBy(['Services.name' => 'ASC'])
            ->limit(12)
            ->all();

        $this->set(compact('userPermissions', 'users', 'departments', 'services'));
    }

    /**
     * View method
     *
     * @param string|null $id User Permission id.
     * @return \Cake\Http\Response|null|void Renders view
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function view(?string $id = null)
    {
        $userPermission = $this->UserPermissions->get($id, contain: ['Users', 'Departments', 'Services']);
        $this->set(compact('userPermission'));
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
        $userPermission = $this->UserPermissions->newEmptyEntity();
        if ($this->request->is('post')) {
            $userPermission = $this->UserPermissions->patchEntity($userPermission, $this->request->getData());
            if ($this->UserPermissions->save($userPermission)) {
                $this->Flash->success(__('The user permission has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The user permission could not be saved. Please, try again.'));
        }
        $users = $this->UserPermissions->Users->find('list', limit: 200)->all();
        $departments = $this->UserPermissions->Departments->find('list', limit: 200)->all();
        $services = $this->UserPermissions->Services->find('list', limit: 200)->all();
        $this->set(compact('userPermission', 'users', 'departments', 'services'));
    }

    /**
     * Edit method
     *
     * @param string|null $id User Permission id.
     * @return \Cake\Http\Response|null|void Redirects on successful edit, renders view otherwise.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function edit(?string $id = null)
    {
        if ($response = $this->requireAdminAccess()) {
            return $response;
        }
        $userPermission = $this->UserPermissions->get($id, contain: []);
        if ($this->request->is(['patch', 'post', 'put'])) {
            $userPermission = $this->UserPermissions->patchEntity($userPermission, $this->request->getData());
            if ($this->UserPermissions->save($userPermission)) {
                $this->Flash->success(__('The user permission has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The user permission could not be saved. Please, try again.'));
        }
        $users = $this->UserPermissions->Users->find('list', limit: 200)->all();
        $departments = $this->UserPermissions->Departments->find('list', limit: 200)->all();
        $services = $this->UserPermissions->Services->find('list', limit: 200)->all();
        $this->set(compact('userPermission', 'users', 'departments', 'services'));
    }

    /**
     * Delete method
     *
     * @param string|null $id User Permission id.
     * @return \Cake\Http\Response|null Redirects to index.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function delete(?string $id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        if ($response = $this->requireAdminAccess()) {
            return $response;
        }
        $userPermission = $this->UserPermissions->get($id);
        if ($this->UserPermissions->delete($userPermission)) {
            $this->Flash->success(__('The user permission has been deleted.'));
        } else {
            $this->Flash->error(__('The user permission could not be deleted. Please, try again.'));
        }

        return $this->redirect(['action' => 'index']);
    }
}
