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
        $manageableTeams = $this->manageableTeamsHierarchy();
        $manageableDepartments = $this->manageableDepartmentOptions();
        $manageableServices = $this->manageableServiceOptions();

        $this->set(compact(
            'employees',
            'months',
            'employeeDiagnostics',
            'employee',
            'team',
            'manageableTeams',
            'manageableDepartments',
            'manageableServices'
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

        if (!$this->canAdminister()) {
            return $this->jsonResponse([
                'success' => false,
                'message' => __('This action is reserved for administrators.'),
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
                'message' => __('Enter a numeric allocation percent.'),
            ], 422);
        }

        $allocation = (float)$allocation;
        if ($allocation < 0 || $allocation > 100) {
            return $this->jsonResponse([
                'success' => false,
                'message' => __('The allocation percent must be between 0 and 100.'),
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

        $roleAssignment = $roleAssignments->patchEntity($roleAssignment, [
            'allocation_percent' => $allocation,
        ], [
            'fields' => ['allocation_percent'],
        ]);

        if (!$roleAssignments->save($roleAssignment)) {
            return $this->jsonResponse([
                'success' => false,
                'message' => __('The allocation could not be saved.'),
                'errors' => $roleAssignment->getErrors(),
            ], 422);
        }

        $capacityPercent = (float)$teamAssignment->occupation_percent * (float)$roleAssignment->allocation_percent / 100.0;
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
            'message' => __('Saved.'),
            'allocation_percent' => (float)$roleAssignment->allocation_percent,
            'capacity_percent' => $capacityPercent,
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

        if (!$this->canAdminister()) {
            return $this->jsonResponse([
                'success' => false,
                'message' => __('Cette action est réservée aux administrateurs.'),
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
                'message' => __('L’occupation équipe doit être comprise entre 0 et 100 %.'),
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
                'message' => __('L’occupation équipe n’a pas pu être enregistrée.'),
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
            'message' => __('Occupation équipe enregistrée.'),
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
        if ($response = $this->requireAdminAccess()) {
            return $response;
        }
        $employee = $this->Employees->newEmptyEntity();
        if ($this->request->is('post')) {
            $employee = $this->Employees->patchEntity($employee, $this->request->getData());
            if ($this->Employees->save($employee)) {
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
        if ($response = $this->requireAdminAccess()) {
            return $response;
        }
        $employee = $this->Employees->get($id, [
            'contain' => [],
        ]);
        if ($this->request->is(['patch', 'post', 'put'])) {
            $employee = $this->Employees->patchEntity($employee, $this->request->getData());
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
        if ($response = $this->requireAdminAccess()) {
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

    private function manageableTeamsHierarchy(): array
    {
        $hierarchy = [];
        $teams = $this->fetchTable('Teams')->find()
            ->contain(['Departments', 'Services' => ['Departments']])
            ->orderBy([
                'Departments.name' => 'ASC',
                'Services.name' => 'ASC',
                'Teams.name' => 'ASC',
            ])
            ->all();

        foreach ($teams as $team) {
            if (!$this->canManageTeam($team)) {
                continue;
            }

            $department = $team->service?->department ?? $team->department ?? null;
            $departmentKey = $department !== null ? (string)$department->id : 'none';
            if (!isset($hierarchy[$departmentKey])) {
                $hierarchy[$departmentKey] = [
                    'label' => $department !== null ? (string)$department->name : (string)__('Sans département'),
                    'directTeams' => [],
                    'services' => [],
                ];
            }

            if ($team->service !== null) {
                $serviceKey = (string)$team->service->id;
                if (!isset($hierarchy[$departmentKey]['services'][$serviceKey])) {
                    $hierarchy[$departmentKey]['services'][$serviceKey] = [
                        'label' => (string)$team->service->name,
                        'teams' => [],
                    ];
                }
                $hierarchy[$departmentKey]['services'][$serviceKey]['teams'][] = $team;
            } else {
                $hierarchy[$departmentKey]['directTeams'][] = $team;
            }
        }

        return $hierarchy;
    }

    private function manageableDepartmentOptions(): array
    {
        $options = [];
        $departments = $this->fetchTable('Departments')->find()
            ->orderBy(['Departments.name' => 'ASC'])
            ->all();

        foreach ($departments as $department) {
            if ($this->canManageTeam(['department_id' => (int)$department->id, 'service_id' => null])) {
                $options[(int)$department->id] = $department->name;
            }
        }

        return $options;
    }

    private function manageableServiceOptions(): array
    {
        $options = [];
        $services = $this->fetchTable('Services')->find()
            ->contain(['Departments'])
            ->orderBy(['Departments.name' => 'ASC', 'Services.name' => 'ASC'])
            ->all();

        foreach ($services as $service) {
            if ($this->canManageTeam(['department_id' => null, 'service_id' => (int)$service->id, 'service' => $service])) {
                $departmentName = $service->department !== null ? $service->department->name . ' - ' : '';
                $options[(int)$service->id] = $departmentName . $service->name;
            }
        }

        return $options;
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

                    $employeeOccupation += (float)$assignment->occupation_percent;
                    $activeRoleCount = 0;
                    $roleAllocation = 0.0;
                    foreach ($assignment->employee_role_assignments ?? [] as $roleAssignment) {
                        if (!$this->monthIsActive($roleAssignment, $monthKey)) {
                            continue;
                        }

                        $activeRoleCount++;
                        $roleAllocation += (float)$roleAssignment->allocation_percent;
                    }

                    if ($activeRoleCount > 0 && abs($roleAllocation - 100.0) > 0.01) {
                        $assignmentId = (string)$assignment->id;
                        $message = __('Répartition rôles {0} %, attendu 100 %.', $this->formatDiagnosticPercent($roleAllocation));
                        $diagnostics['assignmentMonths'][$assignmentId][$monthKey] = [
                            'type' => 'role_allocation',
                            'severity' => 'error',
                            'total' => $roleAllocation,
                            'message' => $message,
                        ];
                        $diagnostics['employeeSummary'][$employeeId][] = $message;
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
