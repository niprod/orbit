<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Datasource\Exception\RecordNotFoundException;

/**
 * Employees Controller
 *
 * @property \App\Model\Table\EmployeesTable $Employees
 */
class EmployeesController extends AppController
{
    /**
     * Index method
     *
     * @return \Cake\Http\Response|null|void Renders view
     */
    public function index()
    {
        $query = $this->Employees->find()
            ->contain([
                'EmployeeTeamAssignments' => [
                    'Teams',
                    'EmployeeRoleAssignments' => ['Roles'],
                ],
            ])
            ->orderBy(['Employees.last_name' => 'ASC', 'Employees.first_name' => 'ASC']);
        $employees = $this->paginate($query);

        $months = [];
        for ($month = 1; $month <= 12; $month++) {
            $months[] = [
                'key' => sprintf('2026-%02d', $month),
                'label' => sprintf('%d-26', $month),
            ];
        }
        $employeeDiagnostics = $this->buildEmployeeDiagnostics($employees, $months);
        $employee = $this->Employees->newEmptyEntity();
        $team = $this->fetchTable('Teams')->newEmptyEntity();
        $role = $this->fetchTable('Roles')->newEmptyEntity();
        $teamOptions = $this->teamOptions();
        $roleOptions = $this->roleOptions();
        $roleDepartments = $this->manageableRoleDepartmentOptions();
        $manageableRoleHierarchy = $this->manageableRoleHierarchy();
        $manageableTeamHierarchy = $this->manageableTeamHierarchy();
        $canManageDepartment = $this->canManageAnyDepartment();

        $this->set(compact(
            'employees',
            'months',
            'employeeDiagnostics',
            'employee',
            'team',
            'role',
            'teamOptions',
            'roleOptions',
            'roleDepartments',
            'manageableRoleHierarchy',
            'manageableTeamHierarchy',
            'canManageDepartment'
        ));
    }

    /**
     * Update an employee role allocation from the spreadsheet grid.
     *
     * @param string|null $id Employee role assignment id.
     * @return \Cake\Http\Response
     */
    public function updateRoleAllocation(?string $id = null)
    {
        $this->request->allowMethod(['patch', 'post', 'put']);
        $this->autoRender = false;

        if (!$this->canFillResourceGrid()) {
            return $this->jsonResponse([
                'success' => false,
                'message' => __('Vous ne pouvez pas modifier ce tableau.'),
            ], 403);
        }

        $data = $this->request->getData();
        $allocation = $data['allocation_percent'] ?? null;
        $month = (string)($data['month'] ?? '');
        $employeeId = isset($data['employee_id']) ? (int)$data['employee_id'] : null;
        $teamAssignmentId = isset($data['employee_team_assignment_id']) ? (int)$data['employee_team_assignment_id'] : null;

        if ($allocation === null || $allocation === '' || !is_numeric((string)$allocation)) {
            return $this->jsonResponse([
                'success' => false,
                'message' => __('Saisissez une occupation rôle numérique.'),
            ], 422);
        }

        $allocation = (float)$allocation;
        if ($allocation < 0 || $allocation > 100) {
            return $this->jsonResponse([
                'success' => false,
                'message' => __('L’occupation rôle doit être comprise entre 0 et 100 %.'),
            ], 422);
        }

        if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
            return $this->jsonResponse([
                'success' => false,
                'message' => __('The month must use the YYYY-MM format.'),
            ], 422);
        }

        $roleAssignments = $this->fetchTable('EmployeeRoleAssignments');

        try {
            $roleAssignment = $roleAssignments->get($id, contain: ['EmployeeTeamAssignments']);
        } catch (RecordNotFoundException $exception) {
            return $this->jsonResponse([
                'success' => false,
                'message' => __('Role assignment not found.'),
            ], 404);
        }

        $teamAssignment = $roleAssignment->employee_team_assignment;
        if (
            $teamAssignment === null
            || (int)$roleAssignment->employee_team_assignment_id !== $teamAssignmentId
            || (int)$teamAssignment->employee_id !== $employeeId
        ) {
            return $this->jsonResponse([
                'success' => false,
                'message' => __('The edited cell does not match this role assignment.'),
            ], 409);
        }

        if (!$this->monthIsActive($teamAssignment, $month) || !$this->monthIsActive($roleAssignment, $month)) {
            return $this->jsonResponse([
                'success' => false,
                'message' => __('This assignment is not active for the selected month.'),
            ], 422);
        }

        $splitResult = $this->saveRoleOccupationForMonth($roleAssignment, $allocation, $month);
        if ($splitResult === null) {
            return $this->jsonResponse([
                'success' => false,
                'message' => __('L’occupation rôle n’a pas pu être enregistrée.'),
                'errors' => $roleAssignment->getErrors(),
            ], 422);
        }

        $roleAssignment = $splitResult['current'];
        $capacityPercent = (float)$roleAssignment->allocation_percent;
        $employee = $this->Employees->get($employeeId, contain: [
            'EmployeeTeamAssignments' => [
                'EmployeeRoleAssignments',
            ],
        ]);
        $diagnostics = $this->buildEmployeeDiagnostics([$employee], [
            ['key' => $month, 'label' => $month],
        ]);

        return $this->jsonResponse([
            'success' => true,
            'message' => __('Occupation rôle enregistrée.'),
            'allocation_percent' => (float)$roleAssignment->allocation_percent,
            'capacity_percent' => $capacityPercent,
            'role_assignment_id' => (int)$roleAssignment->id,
            'segments' => $splitResult['segments'],
            'diagnostics' => $diagnostics,
        ]);
    }

    /**
     * Update an employee team occupation from the spreadsheet grid.
     *
     * @param string|null $id Employee team assignment id.
     * @return \Cake\Http\Response
     */
    public function updateTeamOccupation(?string $id = null)
    {
        $this->request->allowMethod(['patch', 'post', 'put']);
        $this->autoRender = false;

        if (!$this->canFillResourceGrid()) {
            return $this->jsonResponse([
                'success' => false,
                'message' => __('Vous ne pouvez pas modifier ce tableau.'),
            ], 403);
        }

        $data = $this->request->getData();
        $occupation = $data['occupation_percent'] ?? null;
        $month = (string)($data['month'] ?? '');
        $employeeId = isset($data['employee_id']) ? (int)$data['employee_id'] : null;
        $teamAssignmentId = isset($data['employee_team_assignment_id']) ? (int)$data['employee_team_assignment_id'] : null;

        if ($occupation === null || $occupation === '' || !is_numeric((string)$occupation)) {
            return $this->jsonResponse([
                'success' => false,
                'message' => __('Saisissez une occupation numérique.'),
            ], 422);
        }

        $occupation = (float)$occupation;
        if ($occupation < 0 || $occupation > 100) {
            return $this->jsonResponse([
                'success' => false,
                'message' => __('L’occupation doit être comprise entre 0 et 100 %.'),
            ], 422);
        }

        if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
            return $this->jsonResponse([
                'success' => false,
                'message' => __('Le mois doit utiliser le format YYYY-MM.'),
            ], 422);
        }

        if ((int)$id !== $teamAssignmentId) {
            return $this->jsonResponse([
                'success' => false,
                'message' => __('La cellule modifiée ne correspond pas à cette affectation équipe.'),
            ], 409);
        }

        $teamAssignments = $this->fetchTable('EmployeeTeamAssignments');

        try {
            $teamAssignment = $teamAssignments->get($id, contain: ['EmployeeRoleAssignments']);
        } catch (RecordNotFoundException $exception) {
            return $this->jsonResponse([
                'success' => false,
                'message' => __('Affectation équipe introuvable.'),
            ], 404);
        }

        if ((int)$teamAssignment->employee_id !== $employeeId) {
            return $this->jsonResponse([
                'success' => false,
                'message' => __('La cellule modifiée ne correspond pas à ce salarié.'),
            ], 409);
        }

        if (!$this->monthIsActive($teamAssignment, $month)) {
            return $this->jsonResponse([
                'success' => false,
                'message' => __('Cette affectation équipe n’est pas active sur le mois sélectionné.'),
            ], 422);
        }

        $teamAssignment = $teamAssignments->patchEntity($teamAssignment, [
            'occupation_percent' => $occupation,
        ], [
            'fields' => ['occupation_percent'],
        ]);

        if (!$teamAssignments->save($teamAssignment)) {
            return $this->jsonResponse([
                'success' => false,
                'message' => __('L’occupation n’a pas pu être enregistrée.'),
                'errors' => $teamAssignment->getErrors(),
            ], 422);
        }

        $employee = $this->Employees->get($employeeId, contain: [
            'EmployeeTeamAssignments' => [
                'EmployeeRoleAssignments',
            ],
        ]);
        $diagnostics = $this->buildEmployeeDiagnostics([$employee], [
            ['key' => $month, 'label' => $month],
        ]);

        return $this->jsonResponse([
            'success' => true,
            'message' => __('Occupation enregistrée.'),
            'occupation_percent' => (float)$teamAssignment->occupation_percent,
            'diagnostics' => $diagnostics,
        ]);
    }

    /**
     * Delete one employee role assignment from the spreadsheet grid.
     *
     * @param string|null $id Employee role assignment id.
     * @return \Cake\Http\Response
     */
    public function deleteRoleAssignment(?string $id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $this->autoRender = false;

        if (!$this->canAdminister()) {
            return $this->jsonResponse([
                'success' => false,
                'message' => __('Cette action est réservée aux administrateurs.'),
            ], 403);
        }

        $data = $this->request->getData();
        $employeeId = isset($data['employee_id']) ? (int)$data['employee_id'] : null;
        $teamAssignmentId = isset($data['employee_team_assignment_id']) ? (int)$data['employee_team_assignment_id'] : null;
        $roleAssignmentId = isset($data['role_assignment_id']) ? (int)$data['role_assignment_id'] : null;

        if ((int)$id !== $roleAssignmentId) {
            return $this->jsonResponse([
                'success' => false,
                'message' => __('La ligne demandée ne correspond pas au rôle salarié.'),
            ], 409);
        }

        $roleAssignments = $this->fetchTable('EmployeeRoleAssignments');
        try {
            $roleAssignment = $roleAssignments->get($id, contain: ['EmployeeTeamAssignments']);
        } catch (RecordNotFoundException $exception) {
            return $this->jsonResponse([
                'success' => false,
                'message' => __('Rôle salarié introuvable.'),
            ], 404);
        }

        $teamAssignment = $roleAssignment->employee_team_assignment;
        if (
            $teamAssignment === null
            || (int)$roleAssignment->employee_team_assignment_id !== $teamAssignmentId
            || (int)$teamAssignment->employee_id !== $employeeId
        ) {
            return $this->jsonResponse([
                'success' => false,
                'message' => __('La ligne demandée ne correspond pas à ce salarié et cette équipe.'),
            ], 409);
        }

        if (!$roleAssignments->delete($roleAssignment)) {
            return $this->jsonResponse([
                'success' => false,
                'message' => __('Le rôle salarié n’a pas pu être supprimé.'),
            ], 422);
        }

        return $this->jsonResponse([
            'success' => true,
            'message' => __('Le rôle salarié a été supprimé. La grille va être recalculée.'),
            'reload' => true,
        ]);
    }

    /**
     * Delete one employee team assignment and its role assignments from the grid.
     *
     * @param string|null $id Employee team assignment id.
     * @return \Cake\Http\Response
     */
    public function deleteTeamAssignment(?string $id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $this->autoRender = false;

        if (!$this->canAdminister()) {
            return $this->jsonResponse([
                'success' => false,
                'message' => __('Cette action est réservée aux administrateurs.'),
            ], 403);
        }

        $data = $this->request->getData();
        $employeeId = isset($data['employee_id']) ? (int)$data['employee_id'] : null;
        $teamAssignmentId = isset($data['employee_team_assignment_id']) ? (int)$data['employee_team_assignment_id'] : null;

        if ((int)$id !== $teamAssignmentId) {
            return $this->jsonResponse([
                'success' => false,
                'message' => __('La ligne demandée ne correspond pas à cette affectation équipe.'),
            ], 409);
        }

        $teamAssignments = $this->fetchTable('EmployeeTeamAssignments');
        try {
            $teamAssignment = $teamAssignments->get($id, contain: ['EmployeeRoleAssignments']);
        } catch (RecordNotFoundException $exception) {
            return $this->jsonResponse([
                'success' => false,
                'message' => __('Affectation équipe introuvable.'),
            ], 404);
        }

        if ((int)$teamAssignment->employee_id !== $employeeId) {
            return $this->jsonResponse([
                'success' => false,
                'message' => __('La ligne demandée ne correspond pas à ce salarié.'),
            ], 409);
        }

        $connection = $teamAssignments->getConnection();
        $deleted = $connection->transactional(function () use ($teamAssignments, $teamAssignment): bool {
            $roleAssignments = $this->fetchTable('EmployeeRoleAssignments');
            $roleAssignments->deleteAll(['employee_team_assignment_id' => $teamAssignment->id]);

            return (bool)$teamAssignments->delete($teamAssignment);
        });

        if (!$deleted) {
            return $this->jsonResponse([
                'success' => false,
                'message' => __('L’affectation équipe n’a pas pu être supprimée.'),
            ], 422);
        }

        return $this->jsonResponse([
            'success' => true,
            'message' => __('L’affectation équipe et ses rôles liés ont été supprimés. La grille va être recalculée.'),
            'reload' => true,
        ]);
    }

    /**
     * View method
     *
     * @param string|null $id Employee id.
     * @return \Cake\Http\Response|null|void Renders view
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function view(?string $id = null)
    {
        $employee = $this->Employees->get($id, [
            'contain' => ['EmployeeTeamAssignments'],
        ]);
        $this->set(compact('employee'));
    }

    /**
     * Add method
     *
     * @return \Cake\Http\Response|null|void Redirects on successful add, renders view otherwise.
     */
    public function add()
    {
        if ($response = $this->requireDepartmentManagerAccess()) {
            return $response;
        }
        $employee = $this->Employees->newEmptyEntity();
        if ($this->request->is('post')) {
            $data = $this->request->getData();
            if (($data['email'] ?? '') === '') {
                $data['email'] = null;
            }

            if ($this->saveEmployeeWithOptionalAssignment($employee, $data)) {
                $this->Flash->success(__('La ressource a été enregistrée.'));

                $returnUrl = (string)$this->request->getData('return_url', '');
                if ($returnUrl !== '') {
                    return $this->redirect($returnUrl);
                }

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('La ressource n’a pas pu être enregistrée. Vérifiez le formulaire.'));
        }
        $this->set(compact('employee'));
    }

    /**
     * Edit method
     *
     * @param string|null $id Employee id.
     * @return \Cake\Http\Response|null|void Redirects on successful edit, renders view otherwise.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function edit(?string $id = null)
    {
        if ($response = $this->requireDepartmentManagerAccess()) {
            return $response;
        }
        $employee = $this->Employees->get($id, [
            'contain' => [],
        ]);
        if ($this->request->is(['patch', 'post', 'put'])) {
            $data = $this->request->getData();
            if (($data['email'] ?? '') === '') {
                $data['email'] = null;
            }
            $employee = $this->Employees->patchEntity($employee, $data);
            if ($this->Employees->save($employee)) {
                $this->Flash->success(__('The employee has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The employee could not be saved. Please, try again.'));
        }
        $this->set(compact('employee'));
    }

    /**
     * Delete method
     *
     * @param string|null $id Employee id.
     * @return \Cake\Http\Response|null Redirects to index.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function delete(?string $id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        if ($response = $this->requireDepartmentManagerAccess()) {
            return $response;
        }
        $employee = $this->Employees->get($id);
        if ($this->Employees->delete($employee)) {
            $this->Flash->success(__('The employee has been deleted.'));
        } else {
            $this->Flash->error(__('The employee could not be deleted. Please, try again.'));
        }

        return $this->redirect(['action' => 'index']);
    }

    private function monthIsActive(object $item, string $monthKey): bool
    {
        $start = (string)($item->start_month ?? '');
        $end = (string)($item->end_month ?? '');

        if ($start !== '' && $monthKey < $start) {
            return false;
        }

        return $end === '' || $monthKey <= $end;
    }

    private function saveRoleOccupationForMonth(object $roleAssignment, float $allocation, string $month): ?array
    {
        $roleAssignments = $this->fetchTable('EmployeeRoleAssignments');
        $oldStart = (string)$roleAssignment->start_month;
        $oldEnd = $roleAssignment->end_month !== null && $roleAssignment->end_month !== ''
            ? (string)$roleAssignment->end_month
            : null;
        $oldAllocation = (float)$roleAssignment->allocation_percent;

        $connection = $roleAssignments->getConnection();
        $saved = $connection->transactional(function () use (
            $roleAssignments,
            $roleAssignment,
            $allocation,
            $month,
            $oldStart,
            $oldEnd,
            $oldAllocation
        ): ?array {
            $segments = [];

            $roleAssignment = $roleAssignments->patchEntity($roleAssignment, [
                'start_month' => $month,
                'end_month' => $month,
                'allocation_percent' => $allocation,
            ], [
                'fields' => ['start_month', 'end_month', 'allocation_percent'],
            ]);
            if (!$roleAssignments->save($roleAssignment)) {
                return null;
            }

            if ($oldStart < $month) {
                $beforeEnd = $this->shiftMonth($month, -1);
                $before = $roleAssignments->newEntity([
                    'employee_team_assignment_id' => $roleAssignment->employee_team_assignment_id,
                    'role_id' => $roleAssignment->role_id,
                    'start_month' => $oldStart,
                    'end_month' => $beforeEnd,
                    'allocation_percent' => $oldAllocation,
                ]);
                if (!$roleAssignments->save($before)) {
                    return null;
                }
                $segments[] = $this->roleAssignmentSegment($before);
            }

            if ($oldEnd === null || $month < $oldEnd) {
                $after = $roleAssignments->newEntity([
                    'employee_team_assignment_id' => $roleAssignment->employee_team_assignment_id,
                    'role_id' => $roleAssignment->role_id,
                    'start_month' => $this->shiftMonth($month, 1),
                    'end_month' => $oldEnd,
                    'allocation_percent' => $oldAllocation,
                ]);
                if (!$roleAssignments->save($after)) {
                    return null;
                }
                $segments[] = $this->roleAssignmentSegment($after);
            }

            $segments[] = $this->roleAssignmentSegment($roleAssignment);

            return [
                'current' => $roleAssignment,
                'segments' => $segments,
            ];
        });

        return is_array($saved) ? $saved : null;
    }

    private function roleAssignmentSegment(object $roleAssignment): array
    {
        return [
            'id' => (int)$roleAssignment->id,
            'start_month' => (string)$roleAssignment->start_month,
            'end_month' => $roleAssignment->end_month !== null && $roleAssignment->end_month !== ''
                ? (string)$roleAssignment->end_month
                : null,
            'allocation_percent' => (float)$roleAssignment->allocation_percent,
        ];
    }

    private function shiftMonth(string $month, int $offset): string
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m', $month);
        if ($date === false) {
            return $month;
        }

        return $date->modify(($offset >= 0 ? '+' : '') . $offset . ' month')->format('Y-m');
    }

    private function requireDepartmentManagerAccess(): ?\Cake\Http\Response
    {
        if ($this->canManageAnyDepartment()) {
            return null;
        }

        $this->Flash->error(__('Cette action est réservée aux responsables de département.'));

        return $this->redirect(['action' => 'index']);
    }

    private function saveEmployeeWithOptionalAssignment(object $employee, array $data): bool
    {
        $teamId = isset($data['team_id']) ? (int)$data['team_id'] : 0;
        $roleId = isset($data['role_id']) ? (int)$data['role_id'] : 0;

        return (bool)$this->Employees->getConnection()->transactional(function () use ($employee, $data, $teamId, $roleId) {
            $employee = $this->Employees->patchEntity($employee, $data);
            if (!$this->Employees->save($employee)) {
                return false;
            }

            if ($teamId <= 0 && $roleId <= 0) {
                return true;
            }

            if ($teamId <= 0 || $roleId <= 0 || !$this->roleMatchesTeamDepartment($roleId, $teamId)) {
                return false;
            }

            $startMonth = (string)($data['assignment_start_month'] ?? '');
            if ($startMonth === '') {
                $startMonth = date('Y-m');
            }

            $teamAssignments = $this->fetchTable('EmployeeTeamAssignments');
            $teamAssignment = $teamAssignments->newEntity([
                'employee_id' => $employee->id,
                'team_id' => $teamId,
                'start_month' => $startMonth,
                'end_month' => $data['assignment_end_month'] ?? null,
                'occupation_percent' => $data['occupation_percent'] ?? 100,
            ]);

            if (!$teamAssignments->save($teamAssignment)) {
                return false;
            }

            $roleAssignments = $this->fetchTable('EmployeeRoleAssignments');
            $roleAssignment = $roleAssignments->newEntity([
                'employee_team_assignment_id' => $teamAssignment->id,
                'role_id' => $roleId,
                'start_month' => $startMonth,
                'end_month' => $data['assignment_end_month'] ?? null,
                'allocation_percent' => $data['allocation_percent'] ?? 100,
            ]);

            return (bool)$roleAssignments->save($roleAssignment);
        });
    }

    private function roleMatchesTeamDepartment(int $roleId, int $teamId): bool
    {
        $team = $this->fetchTable('Teams')->get($teamId, contain: ['Departments', 'Services' => ['Departments']]);
        $role = $this->fetchTable('Roles')->get($roleId);
        $departmentId = $team->service?->department_id ?? $team->department_id;

        return $departmentId !== null && (int)$role->department_id === (int)$departmentId;
    }

    private function teamOptions(): array
    {
        $options = [];
        $teams = $this->fetchTable('Teams')->find()
            ->contain(['Departments', 'Services' => ['Departments']])
            ->orderBy(['Teams.name' => 'ASC'])
            ->all();

        foreach ($teams as $team) {
            if (!$this->canManageTeam($team)) {
                continue;
            }
            $scope = $team->service !== null
                ? __('Service {0}', $team->service->name)
                : __('Département {0}', $team->department?->name ?? '');
            $options[(int)$team->id] = $team->name . ' - ' . $scope;
        }

        return $options;
    }

    private function roleOptions(): array
    {
        $options = [];
        $roles = $this->fetchTable('Roles')->find()
            ->contain(['Departments'])
            ->orderBy(['Departments.name' => 'ASC', 'Roles.name' => 'ASC'])
            ->all();

        foreach ($roles as $role) {
            if (!$this->canManageDepartmentRoles((int)$role->department_id)) {
                continue;
            }
            $departmentName = $role->department?->name ?? __('Département');
            $options[(int)$role->id] = $role->name . ' - ' . $departmentName;
        }

        return $options;
    }

    private function manageableRoleHierarchy(): array
    {
        $hierarchy = [];
        $departments = $this->fetchTable('Departments')->find()
            ->contain([
                'Roles' => function ($query) {
                    return $query->orderBy(['Roles.name' => 'ASC']);
                },
            ])
            ->orderBy(['Departments.name' => 'ASC'])
            ->all();

        foreach ($departments as $department) {
            if (!$this->canManageDepartmentRoles((int)$department->id)) {
                continue;
            }

            $hierarchy[(int)$department->id] = [
                'id' => (int)$department->id,
                'label' => (string)$department->name,
                'roles' => $department->roles ?? [],
            ];
        }

        return $hierarchy;
    }

    private function manageableRoleDepartmentOptions(): array
    {
        $options = [];
        $departments = $this->fetchTable('Departments')->find()
            ->orderBy(['Departments.name' => 'ASC'])
            ->all();

        foreach ($departments as $department) {
            if ($this->canManageDepartmentRoles((int)$department->id)) {
                $options[(int)$department->id] = $department->name;
            }
        }

        return $options;
    }

    private function manageableTeamHierarchy(): array
    {
        $hierarchy = [];
        $userId = $this->currentUserId();
        $canAdminister = $this->canAdminister();

        $departmentsQuery = $this->fetchTable('Departments')->find()
            ->contain([
                'Teams' => function ($query) {
                    return $query->orderBy(['Teams.name' => 'ASC']);
                },
                'Services' => function ($query) {
                    return $query
                        ->contain([
                            'Teams' => function ($teamsQuery) {
                                return $teamsQuery->orderBy(['Teams.name' => 'ASC']);
                            },
                        ])
                        ->orderBy(['Services.name' => 'ASC']);
                },
            ])
            ->orderBy(['Departments.name' => 'ASC']);

        foreach ($departmentsQuery->all() as $department) {
            $departmentKey = (string)$department->id;
            $departmentIsManaged = $canAdminister || (int)$department->responsible_user_id === $userId;

            if (!$departmentIsManaged) {
                continue;
            }

            if (!isset($hierarchy[$departmentKey])) {
                $hierarchy[$departmentKey] = [
                    'id' => (int)$department->id,
                    'label' => (string)$department->name,
                    'canAddDirectTeam' => $departmentIsManaged,
                    'directTeams' => [],
                    'services' => [],
                ];
            }

            if ($departmentIsManaged) {
                foreach ($department->teams ?? [] as $team) {
                    $hierarchy[$departmentKey]['directTeams'][] = $team;
                }
            }

            foreach ($department->services ?? [] as $service) {
                $serviceKey = (string)$service->id;
                $hierarchy[$departmentKey]['services'][$serviceKey] = [
                    'id' => (int)$service->id,
                    'label' => (string)$service->name,
                    'teams' => [],
                ];

                foreach ($service->teams ?? [] as $team) {
                    $hierarchy[$departmentKey]['services'][$serviceKey]['teams'][] = $team;
                }
            }
        }

        return $hierarchy;
    }

    /**
     * Build diagnostics used by the server-rendered grid and by autosave responses.
     *
     * @param iterable<object> $employees Employees with EmployeeTeamAssignments and EmployeeRoleAssignments contained.
     * @param array<int, array{key:string,label?:string}> $months Grid months.
     * @return array<string, array>
     */
    private function buildEmployeeDiagnostics(iterable $employees, array $months): array
    {
        $diagnostics = [
            'employeeMonths' => [],
            'assignmentMonths' => [],
            'employeeSummary' => [],
        ];

        foreach ($employees as $employee) {
            $employeeId = (string)$employee->id;
            $assignments = $employee->employee_team_assignments ?? [];
            foreach ($months as $month) {
                $monthKey = $month['key'];
                $employeeOccupation = 0.0;
                foreach ($assignments as $assignment) {
                    if (!$this->monthIsActive($assignment, $monthKey)) {
                        continue;
                    }

                    foreach ($assignment->employee_role_assignments ?? [] as $roleAssignment) {
                        if (!$this->monthIsActive($roleAssignment, $monthKey)) {
                            continue;
                        }

                        $employeeOccupation += (float)$roleAssignment->allocation_percent;
                    }
                }

                if ($employeeOccupation > 100.01) {
                    $message = __('Occupation totale {0} %, maximum 100 %.', $this->formatDiagnosticPercent($employeeOccupation));
                    $diagnostics['employeeMonths'][$employeeId][$monthKey] = [
                        'type' => 'employee_occupation',
                        'severity' => 'error',
                        'total' => $employeeOccupation,
                        'message' => $message,
                    ];
                    $diagnostics['employeeSummary'][$employeeId][] = $message;
                }
            }

            if (isset($diagnostics['employeeSummary'][$employeeId])) {
                $diagnostics['employeeSummary'][$employeeId] = array_values(array_unique($diagnostics['employeeSummary'][$employeeId]));
            }
        }

        return $diagnostics;
    }

    private function formatDiagnosticPercent(float $value): string
    {
        return rtrim(rtrim(number_format($value, 1, ',', ' '), '0'), ',');
    }

    private function jsonResponse(array $payload, int $status = 200)
    {
        return $this->response
            ->withStatus($status)
            ->withType('application/json')
            ->withStringBody((string)json_encode($payload));
    }
}
