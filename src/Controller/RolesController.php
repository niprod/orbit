<?php
declare(strict_types=1);

namespace App\Controller;

/**
 * Roles Controller
 *
 * @property \App\Model\Table\RolesTable $Roles
 */
class RolesController extends AppController
{
    /**
     * Index method
     *
     * @return \Cake\Http\Response|null|void Renders view
     */
    public function index()
    {
        $query = $this->Roles->find()
            ->contain(['Departments']);
        $roles = $this->paginate($query);

        $this->set(compact('roles'));
    }

    /**
     * View method
     *
     * @param string|null $id Role id.
     * @return \Cake\Http\Response|null|void Renders view
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function view(?string $id = null)
    {
        $role = $this->Roles->get($id, contain: ['Departments', 'ActivityRoleLoads', 'EmployeeRoleAssignments']);
        $this->set(compact('role'));
    }

    /**
     * Add method
     *
     * @return \Cake\Http\Response|null|void Redirects on successful add, renders view otherwise.
     */
    public function add()
    {
        $role = $this->Roles->newEmptyEntity();
        if ($this->request->is('post')) {
            $role = $this->Roles->patchEntity($role, $this->request->getData());
            if (!$this->canManageDepartmentRoles((int)$role->department_id)) {
                $this->Flash->error(__('Vous ne pouvez pas créer un rôle dans ce département.'));

                return $this->redirectAfterRoleChange();
            } elseif ($this->Roles->save($role)) {
                $this->Flash->success(__('Le rôle a été enregistré.'));

                return $this->redirectAfterRoleChange();
            }
            $this->Flash->error(__('Le rôle n’a pas pu être enregistré. Vérifiez le formulaire.'));
        }
        $departments = $this->manageableRoleDepartmentOptions();
        $this->set(compact('role', 'departments'));
    }

    /**
     * Edit method
     *
     * @param string|null $id Role id.
     * @return \Cake\Http\Response|null|void Redirects on successful edit, renders view otherwise.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function edit(?string $id = null)
    {
        $role = $this->Roles->get($id, contain: []);
        if (!$this->canManageDepartmentRoles((int)$role->department_id)) {
            $this->Flash->error(__('Vous ne pouvez pas modifier ce rôle.'));

            return $this->redirectAfterRoleChange();
        }
        if ($this->request->is(['patch', 'post', 'put'])) {
            $role = $this->Roles->patchEntity($role, $this->request->getData());
            if (!$this->canManageDepartmentRoles((int)$role->department_id)) {
                $this->Flash->error(__('Vous ne pouvez pas déplacer ce rôle dans ce département.'));

                return $this->redirectAfterRoleChange();
            } elseif ($this->Roles->save($role)) {
                $this->Flash->success(__('Le rôle a été enregistré.'));

                return $this->redirectAfterRoleChange();
            }
            $this->Flash->error(__('Le rôle n’a pas pu être enregistré. Vérifiez le formulaire.'));
        }
        $departments = $this->manageableRoleDepartmentOptions();
        $this->set(compact('role', 'departments'));
    }

    /**
     * Delete method
     *
     * @param string|null $id Role id.
     * @return \Cake\Http\Response|null Redirects to index.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function delete(?string $id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $role = $this->Roles->get($id);
        if (!$this->canManageDepartmentRoles((int)$role->department_id)) {
            $this->Flash->error(__('Vous ne pouvez pas supprimer ce rôle.'));
        } elseif ($this->Roles->delete($role)) {
            $this->Flash->success(__('Le rôle a été supprimé.'));
        } else {
            $this->Flash->error(__('Le rôle n’a pas pu être supprimé. Il est peut-être utilisé par des charges ou des ressources.'));
        }

        return $this->redirectAfterRoleChange();
    }

    private function redirectAfterRoleChange()
    {
        $returnUrl = (string)$this->request->getData('return_url', '');
        if ($returnUrl !== '') {
            return $this->redirect($returnUrl);
        }

        return $this->redirect(['action' => 'index']);
    }

    private function manageableRoleDepartmentOptions(): array
    {
        $options = [];
        $departments = $this->Roles->Departments->find()
            ->orderBy(['Departments.name' => 'ASC'])
            ->all();

        foreach ($departments as $department) {
            if ($this->canManageDepartmentRoles((int)$department->id)) {
                $options[(int)$department->id] = $department->name;
            }
        }

        return $options;
    }
}
