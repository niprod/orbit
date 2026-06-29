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

        $currentMonth = new \DateTimeImmutable('first day of this month');
        $gridYearsBefore = max(1, (int)$this->request->getQuery('grid_years_before', 1));
        $gridYearsAfter = max(2, (int)$this->request->getQuery('grid_years_after', 2));
        $months = $this->buildGridMonths($currentMonth, $gridYearsBefore, $gridYearsAfter);
        $currentMonthKey = $currentMonth->format('Y-m');
        $employeeDiagnostics = $this->buildEmployeeDiagnostics($employees, $months);
        $employee = $this->Employees->newEmptyEntity();
        $team = $this->fetchTable('Teams')->newEmptyEntity();
        $role = $this->fetchTable('Roles')->newEmptyEntity();
        $teamOptions = $this->teamOptions();
        $roleOptions = $this->roleOptions();
        $employeeTeamAssignment = $this->fetchTable('EmployeeTeamAssignments')->newEmptyEntity();
        $employeeRoleAssignment = $this->fetchTable('EmployeeRoleAssignments')->newEmptyEntity();
        $roleDepartments = $this->manageableRoleDepartmentOptions();
        $manageableRoleHierarchy = $this->manageableRoleHierarchy();
        $manageableTeamHierarchy = $this->manageableTeamHierarchy();
        $canManageDepartment = $this->canManageAnyDepartment();

        $this->set(compact(
            'employees',
            'months',
            'currentMonthKey',
            'gridYearsBefore',
            'gridYearsAfter',
            'employeeDiagnostics',
            'employee',
            'team',
            'role',
            'teamOptions',
            'roleOptions',
            'employeeTeamAssignment',
            'employeeRoleAssignment',
            'roleDepartments',
            'manageableRoleHierarchy',
            'manageableTeamHierarchy',
            'canManageDepartment'
        ));
    }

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
                'message' => __('Saisissez une affectation numérique.'),
            ], 422);
        }

        $allocation = (float)$allocation;
        if ($allocation < 0 || $allocation > 100) {
            return $this->jsonResponse([
                'success' => false,
                'message' => __('L’affectation doit être comprise entre 0 et 100 %.'),
            ], 422);
        }

        if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
            return $this->jsonResponse([
                'success' => false,
                'message' => __('Le mois doit utiliser le format AAAA-MM.'),
            ], 422);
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
                'message' => __('La cellule modifiée ne correspond pas à cette affectation.'),
            ], 409);
        }

        if (!$this->monthIsActive($teamAssignment, $month) || !$this->monthIsActive($roleAssignment, $month)) {
            return $this->jsonResponse([
                'success' => false,
                'message' => __('Cette affectation n’est pas active sur le mois sélectionné.'),
            ], 422);
        }

        $splitResult = $this->saveRoleAllocationForMonth($roleAssignment, $allocation, $month);
        if ($splitResult === null) {
            return $this->jsonResponse([
                'success' => false,
                'message' => __('L’affectation n’a pas pu être enregistrée.'),
                'errors' => $roleAssignment->getErrors(),
            ], 422);
        }

        $roleAssignment = $splitResult['current'];

        return $this->jsonResponse([
            'success' => true,
            'message' => __('Affectation enregistrée.'),
            'allocation_percent' => (float)$roleAssignment->allocation_percent,
            'capacity_percent' => (float)$roleAssignment->allocation_percent,
            'role_assignment_id' => (int)$roleAssignment->id,
            'segments' => $splitResult['segments'],
            'diagnostics' => $this->buildEmployeeDiagnostics([], []),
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
        $roleId = isset($data['role_id']) ? (int)$data['role_id'] : null;

        $roleAssignments = $this->fetchTable('EmployeeRoleAssignments');
        if ($roleId !== null && $roleId > 0) {
            $matchingRoleAssignment = $roleAssignments->find()
                ->contain(['EmployeeTeamAssignments'])
                ->where([
                    'employee_team_assignment_id' => $teamAssignmentId,
                    'role_id' => $roleId,
                ])
                ->first();
            if ($matchingRoleAssignment === null) {
                return $this->jsonResponse([
                    'success' => false,
                    'message' => __('Rôle salarié introuvable.'),
                ], 404);
            }

            $teamAssignment = $matchingRoleAssignment->employee_team_assignment;
            if (
                $teamAssignment === null
                || (int)$teamAssignment->employee_id !== $employeeId
            ) {
                return $this->jsonResponse([
                    'success' => false,
                    'message' => __('La ligne demandée ne correspond pas à ce salarié et cette équipe.'),
                ], 409);
            }

            if ($roleAssignmentId !== null && $roleAssignmentId > 0 && (int)$matchingRoleAssignment->id !== $roleAssignmentId) {
                $validatedRoleAssignment = $roleAssignments->find()
                    ->where([
                        'id' => $roleAssignmentId,
                        'employee_team_assignment_id' => $teamAssignmentId,
                        'role_id' => $roleId,
                    ])
                    ->first();
                if ($validatedRoleAssignment === null) {
                    return $this->jsonResponse([
                        'success' => false,
                        'message' => __('La ligne demandée ne correspond pas au rôle salarié.'),
                    ], 409);
                }
            }

            $deleted = $roleAssignments->getConnection()->transactional(function () use ($roleAssignments, $teamAssignmentId, $roleId): bool {
                return (bool)$roleAssignments->deleteAll([
                    'employee_team_assignment_id' => $teamAssignmentId,
                    'role_id' => $roleId,
                ]);
            });
        } else {
            if ((int)$id !== $roleAssignmentId) {
                return $this->jsonResponse([
                    'success' => false,
                    'message' => __('La ligne demandée ne correspond pas au rôle salarié.'),
                ], 409);
            }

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

            $deleted = (bool)$roleAssignments->delete($roleAssignment);
        }

        if (!$deleted) {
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
            if (($data['start_date'] ?? '') === '') {
                $data['start_date'] = date('Y-m-d');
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

    public function addTeamAssignment()
    {
        $this->request->allowMethod(['post']);
        if (!$this->canFillResourceGrid()) {
            $this->Flash->error(__('Vous ne pouvez pas modifier ce tableau.'));

            return $this->redirect(['action' => 'index']);
        }

        $data = $this->request->getData();
        $employeeId = isset($data['employee_id']) ? (int)$data['employee_id'] : 0;
        $teamId = isset($data['team_id']) ? (int)$data['team_id'] : 0;
        $startMonth = (string)($data['start_month'] ?? '');
        if ($startMonth === '') {
            $startMonth = date('Y-m');
        }

        $employee = $this->Employees->get($employeeId);
        if (!$this->employeeCanBeAssignedInMonth($employee, $startMonth)) {
            $this->Flash->error(__('Ce salarié est archivé à cette date.'));

            return $this->redirect(['action' => 'index']);
        }

        $team = $this->fetchTable('Teams')->get($teamId, contain: ['Departments', 'Services' => ['Departments']]);
        if (!$this->canAssignTeam($team)) {
            $this->Flash->error(__('Vous ne pouvez pas affecter ce salarié à cette équipe.'));

            return $this->redirect(['action' => 'index']);
        }

        $teamAssignments = $this->fetchTable('EmployeeTeamAssignments');
        $assignment = $teamAssignments->newEntity([
            'employee_id' => $employeeId,
            'team_id' => $teamId,
            'start_month' => $startMonth,
            'end_month' => null,
            'occupation_percent' => 100,
        ]);

        if ($teamAssignments->save($assignment)) {
            $this->Flash->success(__('L’affectation équipe a été ajoutée.'));
        } else {
            $this->Flash->error(__('L’affectation équipe n’a pas pu être enregistrée.'));
        }

        return $this->redirect(['action' => 'index']);
    }

    public function addRoleAssignment()
    {
        $this->request->allowMethod(['post']);
        if (!$this->canFillResourceGrid()) {
            $this->Flash->error(__('Vous ne pouvez pas modifier ce tableau.'));

            return $this->redirect(['action' => 'index']);
        }

        $data = $this->request->getData();
        $teamAssignmentId = isset($data['employee_team_assignment_id']) ? (int)$data['employee_team_assignment_id'] : 0;
        $roleId = isset($data['role_id']) ? (int)$data['role_id'] : 0;
        $startMonth = (string)($data['start_month'] ?? '');
        if ($startMonth === '') {
            $startMonth = date('Y-m');
        }

        $teamAssignments = $this->fetchTable('EmployeeTeamAssignments');
        $teamAssignment = $teamAssignments->get($teamAssignmentId, contain: ['Employees', 'Teams' => ['Departments', 'Services' => ['Departments']]]);
        if (!$this->monthIsActive($teamAssignment, $startMonth) || !$this->employeeCanBeAssignedInMonth($teamAssignment->employee, $startMonth)) {
            $this->Flash->error(__('Ce salarié ne peut pas recevoir cette affectation à cette date.'));

            return $this->redirect(['action' => 'index']);
        }
        if (!$this->canAssignTeam($teamAssignment->team) || !$this->roleMatchesTeamDepartment($roleId, (int)$teamAssignment->team_id)) {
            $this->Flash->error(__('Ce rôle ne correspond pas au périmètre de cette équipe.'));

            return $this->redirect(['action' => 'index']);
        }

        $roleAssignments = $this->fetchTable('EmployeeRoleAssignments');
        $roleAssignment = $roleAssignments->newEntity([
            'employee_team_assignment_id' => $teamAssignmentId,
            'role_id' => $roleId,
            'start_month' => $startMonth,
            'end_month' => null,
            'allocation_percent' => 100,
        ]);

        if ($roleAssignments->save($roleAssignment)) {
            $this->Flash->success(__('Le rôle a été ajouté au salarié.'));
        } else {
            $this->Flash->error(__('Le rôle n’a pas pu être ajouté au salarié.'));
        }

        return $this->redirect(['action' => 'index']);
    }

    public function archive(?string $id = null)
    {
        $this->request->allowMethod(['post', 'put', 'patch']);
        if ($response = $this->requireDepartmentManagerAccess()) {
            return $response;
        }

        $archiveDate = (string)$this->request->getData('archive_date', '');
        if ($archiveDate === '') {
            $archiveDate = date('Y-m-d');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $archiveDate)) {
            $this->Flash->error(__('La date d’archive doit être au format AAAA-MM-JJ.'));

            return $this->redirect(['action' => 'index']);
        }

        $employee = $this->Employees->get($id, contain: ['EmployeeTeamAssignments' => ['EmployeeRoleAssignments']]);
        $archived = $this->Employees->getConnection()->transactional(function () use ($employee, $archiveDate): bool {
            $employee = $this->Employees->patchEntity($employee, ['end_date' => $archiveDate], ['fields' => ['end_date']]);
            if (!$this->Employees->save($employee)) {
                return false;
            }

            $this->trimEmployeeAssignmentsAfterArchive($employee, substr($archiveDate, 0, 7));

            return true;
        });

        if ($archived) {
            $this->Flash->success(__('Le salarié a été archivé.'));
        } else {
            $this->Flash->error(__('Le salarié n’a pas pu être archivé.'));
        }

        return $this->redirect(['action' => 'index']);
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

    private function saveRoleAllocationForMonth(object $roleAssignment, float $allocation, string $month): ?array
    {
        $roleAssignments = $this->fetchTable('EmployeeRoleAssignments');
        $oldStart = (string)$roleAssignment->start_month;
        $oldEnd = $roleAssignment->end_month !== null && $roleAssignment->end_month !== ''
            ? (string)$roleAssignment->end_month
            : null;
        $oldAllocation = (float)$roleAssignment->allocation_percent;

        $saved = $roleAssignments->getConnection()->transactional(function () use (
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
                $before = $roleAssignments->newEntity([
                    'employee_team_assignment_id' => $roleAssignment->employee_team_assignment_id,
                    'role_id' => $roleAssignment->role_id,
                    'start_month' => $oldStart,
                    'end_month' => $this->shiftMonth($month, -1),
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

    /**
     * Build the grid month window around the current month.
     *
     * @param \DateTimeImmutable $currentMonth Current month anchor.
     * @param int $yearsBefore Years to include before the current year.
     * @param int $yearsAfter Years to include after the current year.
     * @return array<int, array{key:string,label:string,shortLabel:string,year:string}>
     */
    private function buildGridMonths(\DateTimeImmutable $currentMonth, int $yearsBefore, int $yearsAfter): array
    {
        $monthLabels = [
            1 => __('janv.'),
            2 => __('févr.'),
            3 => __('mars'),
            4 => __('avr.'),
            5 => __('mai'),
            6 => __('juin'),
            7 => __('juil.'),
            8 => __('août'),
            9 => __('sept.'),
            10 => __('oct.'),
            11 => __('nov.'),
            12 => __('déc.'),
        ];

        $startYear = (int)$currentMonth->format('Y') - $yearsBefore;
        $endYear = (int)$currentMonth->format('Y') + $yearsAfter;
        $cursor = new \DateTimeImmutable(sprintf('%04d-01-01', $startYear));
        $end = new \DateTimeImmutable(sprintf('%04d-12-01', $endYear));
        $months = [];

        while ($cursor <= $end) {
            $monthNumber = (int)$cursor->format('n');
            $year = $cursor->format('Y');
            $shortLabel = $monthLabels[$monthNumber] ?? $cursor->format('m');
            $months[] = [
                'key' => $cursor->format('Y-m'),
                'label' => $shortLabel . ' ' . $year,
                'shortLabel' => $shortLabel,
                'year' => $year,
            ];
            $cursor = $cursor->modify('+1 month');
        }

        return $months;
    }

    private function employeeCanBeAssignedInMonth(object $employee, string $monthKey): bool
    {
        $endDate = (string)($employee->end_date ?? '');
        if ($endDate === '') {
            return true;
        }

        return $monthKey <= substr($endDate, 0, 7);
    }

    private function canAssignTeam(object $team): bool
    {
        if ($this->canAdminister() || $this->canManageTeam($team)) {
            return true;
        }

        $permission = $this->currentPermission();
        $userId = $this->currentUserId();
        if ($permission === null || $permission->role !== 'manager' || $userId === null) {
            return false;
        }

        $serviceId = $team->service_id ?? null;
        if ($serviceId === null) {
            return false;
        }

        return $this->fetchTable('Services')->exists([
            'id' => (int)$serviceId,
            'responsible_user_id' => $userId,
        ]);
    }

    private function canAssignRole(object $role): bool
    {
        if ($this->canManageDepartmentRoles((int)$role->department_id)) {
            return true;
        }

        $permission = $this->currentPermission();
        $userId = $this->currentUserId();
        if ($permission === null || $permission->role !== 'manager' || $userId === null) {
            return false;
        }

        return $this->fetchTable('Services')->exists([
            'department_id' => (int)$role->department_id,
            'responsible_user_id' => $userId,
        ]);
    }

    private function trimEmployeeAssignmentsAfterArchive(object $employee, string $archiveMonth): void
    {
        $teamAssignments = $this->fetchTable('EmployeeTeamAssignments');
        $roleAssignments = $this->fetchTable('EmployeeRoleAssignments');

        foreach ($employee->employee_team_assignments ?? [] as $teamAssignment) {
            if ((string)$teamAssignment->start_month > $archiveMonth) {
                $roleAssignments->deleteAll(['employee_team_assignment_id' => $teamAssignment->id]);
                $teamAssignments->delete($teamAssignment);
                continue;
            }

            $changedTeam = false;
            if ($teamAssignment->end_month === null || $teamAssignment->end_month === '' || (string)$teamAssignment->end_month > $archiveMonth) {
                $teamAssignment->end_month = $archiveMonth;
                $changedTeam = true;
            }

            foreach ($teamAssignment->employee_role_assignments ?? [] as $roleAssignment) {
                if ((string)$roleAssignment->start_month > $archiveMonth) {
                    $roleAssignments->delete($roleAssignment);
                    continue;
                }

                if ($roleAssignment->end_month === null || $roleAssignment->end_month === '' || (string)$roleAssignment->end_month > $archiveMonth) {
                    $roleAssignment->end_month = $archiveMonth;
                    $roleAssignments->save($roleAssignment);
                }
            }

            if ($changedTeam) {
                $teamAssignments->save($teamAssignment);
            }
        }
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
            if (!$this->canAssignTeam($team)) {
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
            if (!$this->canAssignRole($role)) {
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
        return [
            'employeeMonths' => [],
            'assignmentMonths' => [],
            'employeeSummary' => [],
        ];
    }

    private function jsonResponse(array $payload, int $status = 200)
    {
        return $this->response
            ->withStatus($status)
            ->withType('application/json')
            ->withStringBody((string)json_encode($payload));
    }
}
