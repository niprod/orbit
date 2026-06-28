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
        $usersTable = $this->fetchTable('Users');
        $departmentsTable = $this->fetchTable('Departments');
        $servicesTable = $this->fetchTable('Services');

        $users = $usersTable->find()
            ->contain([
                'UserPermissions' => ['Departments', 'Services'],
            ])
            ->orderBy(['Users.last_name' => 'ASC', 'Users.first_name' => 'ASC'])
            ->limit(12)
            ->all()
            ->toList();
        $departments = $departmentsTable->find()
            ->orderBy(['Departments.name' => 'ASC'])
            ->limit(12)
            ->all()
            ->toList();
        $services = $servicesTable->find()
            ->contain(['Departments'])
            ->orderBy(['Services.name' => 'ASC'])
            ->limit(12)
            ->all()
            ->toList();
        $userOptions = $usersTable->find('list', limit: 200)->all();
        $departmentOptions = $departmentsTable->find('list', limit: 200)->all();
        $serviceOptions = $servicesTable->find('list', limit: 200)->all();
        $newUser = $usersTable->newEmptyEntity();
        $newDepartment = $departmentsTable->newEmptyEntity();
        $newService = $servicesTable->newEmptyEntity();
        $roleOptions = [
            'viewer_only' => __('Viewer Only'),
            'manager' => __('Manager'),
            'admin' => __('Admin'),
        ];
        $scopeOptions = [
            'service' => __('Service'),
            'department' => __('Département'),
            'society' => __('Société'),
        ];
        $visibilityOptions = [
            'own_and_below' => __('Son niveau et niveaux inférieurs'),
            'include_parent' => __('Inclure le niveau supérieur'),
            'global' => __('Générale'),
        ];
        $deleteImpacts = $this->buildAdministrationDeleteImpacts($users, $departments, $services);

        $this->set(compact(
            'users',
            'departments',
            'services',
            'userOptions',
            'departmentOptions',
            'serviceOptions',
            'newUser',
            'newDepartment',
            'newService',
            'roleOptions',
            'scopeOptions',
            'visibilityOptions',
            'deleteImpacts'
        ));
    }

    public function saveUser(?string $id = null)
    {
        $this->request->allowMethod(['post', 'patch', 'put']);
        if ($response = $this->requireAdminAccess()) {
            return $response;
        }

        $usersTable = $this->fetchTable('Users');
        $user = $id !== null
            ? $usersTable->get($id, contain: ['UserPermissions'])
            : $usersTable->newEmptyEntity();
        $data = $this->request->getData();
        $user = $usersTable->patchEntity($user, $data, [
            'fields' => ['first_name', 'last_name', 'email'],
        ]);
        $permissionData = (array)($data['user_permission'] ?? []);
        $permissionData['user_id'] = $user->id;

        $connection = $usersTable->getConnection();
        $saved = $connection->transactional(function () use ($usersTable, $user, $permissionData): bool {
            $savedUser = $usersTable->save($user);
            if (!$savedUser) {
                return false;
            }

            $permissionData['user_id'] = $savedUser->id;
            $permission = $this->UserPermissions->find()
                ->where(['user_id' => $savedUser->id])
                ->first() ?? $this->UserPermissions->newEmptyEntity();
            $permission = $this->UserPermissions->patchEntity($permission, $permissionData, [
                'fields' => ['user_id', 'role', 'scope_level', 'department_id', 'service_id', 'manager_visibility'],
            ]);

            return (bool)$this->UserPermissions->save($permission);
        });

        if ($saved) {
            $this->Flash->success(__('L’utilisateur et ses droits ont été enregistrés.'));
        } else {
            $this->Flash->error(__('L’utilisateur ou ses droits n’ont pas pu être enregistrés. Vérifiez le formulaire.'));
        }

        if ($returnUrl = (string)$this->request->getData('return_url')) {
            return $this->redirect($returnUrl);
        }

        return $this->redirect(['action' => 'index']);
    }

    private function buildAdministrationDeleteImpacts(iterable $users, iterable $departments, iterable $services): array
    {
        $teamsTable = $this->fetchTable('Teams');
        $projectsTable = $this->fetchTable('Projects');
        $employeeTeamAssignmentsTable = $this->fetchTable('EmployeeTeamAssignments');
        $servicesTable = $this->fetchTable('Services');
        $userPermissionsTable = $this->fetchTable('UserPermissions');

        $impacts = [
            'users' => [],
            'departments' => [],
            'services' => [],
        ];

        foreach ($departments as $department) {
            $departmentId = (int)$department->id;
            $serviceIds = $servicesTable->find()->select(['id'])->where(['department_id' => $departmentId])->all()->extract('id')->toList();
            $teamConditions = ['OR' => [['department_id' => $departmentId]]];
            if ($serviceIds !== []) {
                $teamConditions['OR'][] = ['service_id IN' => $serviceIds];
            }
            $teamIds = $teamsTable->find()->select(['id'])->where($teamConditions)->all()->extract('id')->toList();
            $projectConditions = ['OR' => [['department_id' => $departmentId]]];
            if ($serviceIds !== []) {
                $projectConditions['OR'][] = ['service_id IN' => $serviceIds];
            }
            if ($teamIds !== []) {
                $projectConditions['OR'][] = ['team_id IN' => $teamIds];
            }

            $resourceCount = 0;
            if ($teamIds !== []) {
                $resourceCount = (int)$employeeTeamAssignmentsTable->find()
                    ->select(['employee_id'])
                    ->distinct(['employee_id'])
                    ->where(['team_id IN' => $teamIds])
                    ->count();
            }

            $impacts['departments'][$departmentId] = [
                'services' => count($serviceIds),
                'teams' => count($teamIds),
                'resources' => $resourceCount,
                'projects' => (int)$projectsTable->find()->where($projectConditions)->count(),
            ];
        }

        foreach ($services as $service) {
            $serviceId = (int)$service->id;
            $teamIds = $teamsTable->find()->select(['id'])->where(['service_id' => $serviceId])->all()->extract('id')->toList();
            $projectConditions = ['OR' => [['service_id' => $serviceId]]];
            if ($teamIds !== []) {
                $projectConditions['OR'][] = ['team_id IN' => $teamIds];
            }

            $resourceCount = 0;
            if ($teamIds !== []) {
                $resourceCount = (int)$employeeTeamAssignmentsTable->find()
                    ->select(['employee_id'])
                    ->distinct(['employee_id'])
                    ->where(['team_id IN' => $teamIds])
                    ->count();
            }

            $impacts['services'][$serviceId] = [
                'teams' => count($teamIds),
                'resources' => $resourceCount,
                'projects' => (int)$projectsTable->find()->where($projectConditions)->count(),
            ];
        }

        foreach ($users as $user) {
            $userId = (int)$user->id;
            $managedServices = $servicesTable->find('list')
                ->where(['responsible_user_id' => $userId])
                ->all()
                ->toArray();
            $permission = $user->user_permission ?? $userPermissionsTable->find()
                ->contain(['Departments', 'Services'])
                ->where(['user_id' => $userId])
                ->first();

            $impacts['users'][$userId] = [
                'managedServices' => array_values($managedServices),
                'permissionScope' => $permission !== null ? (string)$permission->scope_level : null,
                'permissionDepartment' => $permission?->department->name ?? null,
                'permissionService' => $permission?->service->name ?? null,
            ];
        }

        return $impacts;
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

                if ($returnUrl = (string)$this->request->getData('return_url')) {
                    return $this->redirect($returnUrl);
                }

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

                if ($returnUrl = (string)$this->request->getData('return_url')) {
                    return $this->redirect($returnUrl);
                }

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

        if ($returnUrl = (string)$this->request->getData('return_url')) {
            return $this->redirect($returnUrl);
        }

        return $this->redirect(['action' => 'index']);
    }
}
