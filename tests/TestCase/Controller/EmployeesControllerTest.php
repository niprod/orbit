<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

class EmployeesControllerTest extends TestCase
{
    use IntegrationTestTrait;

    /**
     * Fixtures
     *
     * @var array<string>
     */
    protected array $fixtures = [
        'app.Users',
        'app.Departments',
        'app.Services',
        'app.Teams',
        'app.UserPermissions',
        'app.Roles',
        'app.Employees',
        'app.EmployeeTeamAssignments',
        'app.EmployeeRoleAssignments',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->getTableLocator()->get('EmployeeRoleAssignments')->deleteAll([]);
        $this->getTableLocator()->get('EmployeeTeamAssignments')->deleteAll([]);
        $this->getTableLocator()->get('Employees')->deleteAll([]);
    }

    public function testIndexShowsAllocationDiagnostics(): void
    {
        $this->createEmployeeAllocationScenario();

        $this->get('/employees');

        $this->assertResponseOk();
        $this->assertResponseContains('Occupation totale 160 %, maximum 100 %.');
        $this->assertResponseContains('data-diagnostic-cell');
        $this->assertResponseContains('orbit-diagnostic-error');
        $this->assertResponseContains('Occupation rôle éditable');
        $this->assertResponseContains('Occ. rôle %');
        $this->assertResponseNotContains('data-occupation-input');
        $this->assertResponseNotContains('Occ. équipe');
        $this->assertResponseNotContains('Alloc. rôle');
        $this->assertResponseContains('data-delete-role-assignment');
        $this->assertResponseContains('data-delete-team-assignment');
        $this->assertResponseContains('Supprimer le rôle');
        $this->assertResponseContains('Supprimer l’équipe');
        $this->assertResponseContains('Ressources');
        $this->assertResponseContains('orbit-resource-modal');
        $this->assertResponseContains('data-modal-open="orbit-resource-modal"');
        $this->assertResponseContains('data-modal-close');
        $this->assertResponseContains('Créer la ressource');
        $this->assertResponseContains('name="team_id"');
        $this->assertResponseContains('name="role_id"');
        $this->assertResponseContains('Créer un rôle');
        $this->assertResponseContains('orbit-role-add-modal');
        $this->assertResponseNotContains('name="email"');
        $this->assertResponseContains('Gérer les rôles');
        $this->assertResponseContains('orbit-roles-modal');
        $this->assertResponseContains('open_modal=orbit-resource-modal');
        $this->assertResponseContains('open_modal=orbit-roles-modal');
        $this->assertResponseContains('Gérer les équipes');
        $this->assertResponseContains('orbit-teams-modal');
        $this->assertResponseContains('open_modal=orbit-teams-modal');
        $this->assertResponseContains('orbit-team-add-service-1');
        $this->assertResponseContains('Créer l’équipe');
        $this->assertResponseContains('URLSearchParams(window.location.search).get');
        $this->assertResponseNotContains('name="created_at"');
        $this->assertResponseNotContains('name="updated_at"');
    }

    public function testAddEmployeeCanAssignTeamAndRoleWithoutEmail(): void
    {
        $this->enableCsrfToken();

        $this->post('/employees/add', [
            'first_name' => 'Grace',
            'last_name' => 'Hopper',
            'email' => '',
            'team_id' => 1,
            'role_id' => 1,
            'assignment_start_month' => '2026-01',
            'allocation_percent' => 100,
            'return_url' => '/employees',
        ]);

        $this->assertRedirect('/employees');

        $employee = $this->getTableLocator()->get('Employees')->find()
            ->where(['first_name' => 'Grace', 'last_name' => 'Hopper'])
            ->firstOrFail();
        $this->assertNull($employee->email);

        $teamAssignment = $this->getTableLocator()->get('EmployeeTeamAssignments')->find()
            ->where(['employee_id' => $employee->id, 'team_id' => 1])
            ->firstOrFail();
        $this->assertSame('2026-01', $teamAssignment->start_month);
        $this->assertEquals(100.0, (float)$teamAssignment->occupation_percent);

        $roleAssignment = $this->getTableLocator()->get('EmployeeRoleAssignments')->find()
            ->where(['employee_team_assignment_id' => $teamAssignment->id, 'role_id' => 1])
            ->firstOrFail();
        $this->assertEquals(100.0, (float)$roleAssignment->allocation_percent);
    }

    public function testServiceManagerDoesNotSeeDepartmentManagementActions(): void
    {
        $this->createManagedOrganizationScenario();
        $this->session(['Orbit.currentUserId' => 20]);

        $this->get('/employees');

        $this->assertResponseOk();
        $this->assertResponseNotContains('Ajouter une ressource');
        $this->assertResponseNotContains('Gérer les rôles');
        $this->assertResponseNotContains('Gérer les équipes');
        $this->assertResponseNotContains('orbit-resource-modal');
        $this->assertResponseNotContains('orbit-roles-modal');
        $this->assertResponseNotContains('orbit-teams-modal');
        $this->assertResponseNotContains('data-delete-role-assignment');
        $this->assertResponseNotContains('data-delete-team-assignment');
    }

    public function testDepartmentManagerSeesDepartmentRoleAndTeamManagementActions(): void
    {
        $this->createManagedOrganizationScenario(departmentResponsibleUserId: 20);
        $this->session(['Orbit.currentUserId' => 20]);

        $this->get('/employees');

        $this->assertResponseOk();
        $this->assertResponseContains('Ajouter une ressource');
        $this->assertResponseContains('Gérer les rôles');
        $this->assertResponseContains('Gérer les équipes');
        $this->assertResponseContains('orbit-role-add-department-10');
        $this->assertResponseContains('orbit-team-add-service-10');
        $this->assertResponseContains('orbit-team-add-service-11');
    }

    public function testServiceManagerCanFillResourceGrid(): void
    {
        $this->createEmployeeAllocationScenario();
        $this->createManagedOrganizationScenario();
        $this->session(['Orbit.currentUserId' => 20]);

        $this->enableCsrfToken();
        $this->configRequest([
            'headers' => ['Accept' => 'application/json'],
        ]);
        $this->patch('/employees/update-team-occupation/10', [
            'employee_id' => 10,
            'employee_team_assignment_id' => 10,
            'occupation_percent' => 40,
            'month' => '2026-01',
        ]);

        $this->assertResponseOk();
    }

    public function testServiceManagerCannotCreateTeamInResponsibleService(): void
    {
        $this->createManagedOrganizationScenario();
        $this->session(['Orbit.currentUserId' => 20]);
        $this->enableCsrfToken();

        $this->post('/teams/add', [
            'service_id' => 10,
            'name' => 'Equipe service interdite',
            'return_url' => '/employees',
        ]);

        $this->assertRedirect('/employees');
        $this->assertFalse($this->getTableLocator()->get('Teams')->exists(['name' => 'Equipe service interdite']));
    }

    public function testUpdateRoleAllocationReturnsRecalculatedDiagnostics(): void
    {
        $this->createEmployeeAllocationScenario();

        $this->enableCsrfToken();
        $this->configRequest([
            'headers' => ['Accept' => 'application/json'],
        ]);
        $this->patch('/employees/update-role-allocation/10', [
            'employee_id' => 10,
            'employee_team_assignment_id' => 10,
            'allocation_percent' => 40,
            'month' => '2026-01',
        ]);

        $this->assertResponseOk();
        $payload = json_decode((string)$this->_response->getBody(), true);
        $this->assertTrue($payload['success']);
        $this->assertEquals(40.0, $payload['allocation_percent']);
        $this->assertSame(
            'Occupation totale 170 %, maximum 100 %.',
            $payload['diagnostics']['employeeMonths']['10']['2026-01']['message']
        );
        $this->assertArrayNotHasKey('10', $payload['diagnostics']['assignmentMonths']);
        $this->assertNotEmpty($payload['segments']);

        $roleAssignments = $this->getTableLocator()->get('EmployeeRoleAssignments');
        $currentMonthAssignment = $roleAssignments->get(10);
        $this->assertSame('2026-01', $currentMonthAssignment->start_month);
        $this->assertSame('2026-01', $currentMonthAssignment->end_month);
        $this->assertEquals(40.0, (float)$currentMonthAssignment->allocation_percent);

        $remainingPeriodAssignment = $roleAssignments->find()
            ->where([
                'employee_team_assignment_id' => 10,
                'role_id' => 1,
                'start_month' => '2026-02',
                'end_month' => '2026-12',
            ])
            ->firstOrFail();
        $this->assertEquals(30.0, (float)$remainingPeriodAssignment->allocation_percent);
    }

    public function testUpdateTeamOccupationReturnsRecalculatedDiagnostics(): void
    {
        $this->createEmployeeAllocationScenario();

        $this->enableCsrfToken();
        $this->configRequest([
            'headers' => ['Accept' => 'application/json'],
        ]);
        $this->patch('/employees/update-team-occupation/10', [
            'employee_id' => 10,
            'employee_team_assignment_id' => 10,
            'occupation_percent' => 40,
            'month' => '2026-01',
        ]);

        $this->assertResponseOk();
        $payload = json_decode((string)$this->_response->getBody(), true);
        $this->assertTrue($payload['success']);
        $this->assertEquals(40.0, $payload['occupation_percent']);
        $this->assertSame(
            'Occupation totale 160 %, maximum 100 %.',
            $payload['diagnostics']['employeeMonths']['10']['2026-01']['message']
        );
        $this->assertArrayNotHasKey('10', $payload['diagnostics']['assignmentMonths']);

        $assignment = $this->getTableLocator()->get('EmployeeTeamAssignments')->get(10);
        $this->assertEquals(40.0, (float)$assignment->occupation_percent);
    }

    public function testDeleteRoleAssignmentStaysInEmployeeGridFlow(): void
    {
        $this->createEmployeeAllocationScenario();

        $this->enableCsrfToken();
        $this->configRequest([
            'headers' => ['Accept' => 'application/json'],
        ]);
        $this->post('/employees/delete-role-assignment/10', [
            'employee_id' => 10,
            'employee_team_assignment_id' => 10,
            'role_assignment_id' => 10,
        ]);

        $this->assertResponseOk();
        $payload = json_decode((string)$this->_response->getBody(), true);
        $this->assertTrue($payload['success']);
        $this->assertSame('Le rôle salarié a été supprimé. La grille va être recalculée.', $payload['message']);
        $this->assertTrue($payload['reload']);

        $roleAssignments = $this->getTableLocator()->get('EmployeeRoleAssignments');
        $this->assertFalse($roleAssignments->exists(['id' => 10]));
        $this->assertTrue($roleAssignments->exists(['id' => 11]));
    }

    public function testDeleteRoleAssignmentRejectsMismatchedEmployee(): void
    {
        $this->createEmployeeAllocationScenario();

        $this->enableCsrfToken();
        $this->configRequest([
            'headers' => ['Accept' => 'application/json'],
        ]);
        $this->post('/employees/delete-role-assignment/10', [
            'employee_id' => 999,
            'employee_team_assignment_id' => 10,
            'role_assignment_id' => 10,
        ]);

        $this->assertResponseCode(409);
        $payload = json_decode((string)$this->_response->getBody(), true);
        $this->assertFalse($payload['success']);
        $this->assertSame('La ligne demandée ne correspond pas à ce salarié et cette équipe.', $payload['message']);
        $this->assertTrue($this->getTableLocator()->get('EmployeeRoleAssignments')->exists(['id' => 10]));
    }

    public function testDeleteTeamAssignmentAlsoDeletesLinkedRoles(): void
    {
        $this->createEmployeeAllocationScenario();

        $this->enableCsrfToken();
        $this->configRequest([
            'headers' => ['Accept' => 'application/json'],
        ]);
        $this->post('/employees/delete-team-assignment/10', [
            'employee_id' => 10,
            'employee_team_assignment_id' => 10,
        ]);

        $this->assertResponseOk();
        $payload = json_decode((string)$this->_response->getBody(), true);
        $this->assertTrue($payload['success']);
        $this->assertSame('L’affectation équipe et ses rôles liés ont été supprimés. La grille va être recalculée.', $payload['message']);
        $this->assertTrue($payload['reload']);

        $teamAssignments = $this->getTableLocator()->get('EmployeeTeamAssignments');
        $roleAssignments = $this->getTableLocator()->get('EmployeeRoleAssignments');
        $this->assertFalse($teamAssignments->exists(['id' => 10]));
        $this->assertFalse($roleAssignments->exists(['employee_team_assignment_id' => 10]));
        $this->assertTrue($teamAssignments->exists(['id' => 11]));
        $this->assertTrue($roleAssignments->exists(['id' => 12]));
    }

    private function createEmployeeAllocationScenario(): void
    {
        $now = '2026-06-27 10:00:00';

        $this->getTableLocator()->get('Roles')->insertQuery()
            ->insert(['id', 'department_id', 'name', 'created_at', 'updated_at'])
            ->values([
                'id' => 2,
                'department_id' => 1,
                'name' => 'Product owner',
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->execute();

        $this->getTableLocator()->get('Employees')->insertQuery()
            ->insert(['id', 'first_name', 'last_name', 'email', 'start_date', 'end_date', 'created_at', 'updated_at'])
            ->values([
                'id' => 10,
                'first_name' => 'Ada',
                'last_name' => 'Lovelace',
                'email' => 'ada@example.test',
                'start_date' => '2026-01-01',
                'end_date' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->execute();

        $this->getTableLocator()->get('EmployeeTeamAssignments')->insertQuery()
            ->insert(['id', 'employee_id', 'team_id', 'start_month', 'end_month', 'occupation_percent', 'created_at', 'updated_at'])
            ->values([
                'id' => 10,
                'employee_id' => 10,
                'team_id' => 1,
                'start_month' => '2026-01',
                'end_month' => '2026-12',
                'occupation_percent' => 60,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->values([
                'id' => 11,
                'employee_id' => 10,
                'team_id' => 1,
                'start_month' => '2026-01',
                'end_month' => '2026-12',
                'occupation_percent' => 60,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->execute();

        $this->getTableLocator()->get('EmployeeRoleAssignments')->insertQuery()
            ->insert(['id', 'employee_team_assignment_id', 'role_id', 'start_month', 'end_month', 'allocation_percent', 'created_at', 'updated_at'])
            ->values([
                'id' => 10,
                'employee_team_assignment_id' => 10,
                'role_id' => 1,
                'start_month' => '2026-01',
                'end_month' => '2026-12',
                'allocation_percent' => 30,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->values([
                'id' => 11,
                'employee_team_assignment_id' => 10,
                'role_id' => 2,
                'start_month' => '2026-01',
                'end_month' => '2026-12',
                'allocation_percent' => 30,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->values([
                'id' => 12,
                'employee_team_assignment_id' => 11,
                'role_id' => 1,
                'start_month' => '2026-01',
                'end_month' => '2026-12',
                'allocation_percent' => 100,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->execute();
    }

    private function createManagedOrganizationScenario(?int $departmentResponsibleUserId = null): void
    {
        $now = '2026-06-27 10:00:00';

        $this->getTableLocator()->get('Teams')->deleteAll(['id IN' => [10, 11]]);
        $this->getTableLocator()->get('Services')->deleteAll(['id IN' => [10, 11]]);
        $this->getTableLocator()->get('Departments')->deleteAll(['id' => 10]);
        $this->getTableLocator()->get('UserPermissions')->deleteAll(['user_id' => 20]);
        $this->getTableLocator()->get('Users')->deleteAll(['id' => 20]);

        $this->getTableLocator()->get('Users')->insertQuery()
            ->insert(['id', 'first_name', 'last_name', 'email', 'start_date', 'end_date', 'created_at', 'updated_at'])
            ->values([
                'id' => 20,
                'first_name' => 'Tristan',
                'last_name' => 'Caron',
                'email' => 'tristan@example.test',
                'start_date' => '2026-01-01',
                'end_date' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->execute();

        $this->getTableLocator()->get('Departments')->insertQuery()
            ->insert(['id', 'name', 'code', 'responsible_user_id', 'created_at', 'updated_at'])
            ->values([
                'id' => 10,
                'name' => 'Logiciel',
                'code' => 'LOG',
                'responsible_user_id' => $departmentResponsibleUserId,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->execute();

        $this->getTableLocator()->get('Services')->insertQuery()
            ->insert(['id', 'department_id', 'name', 'responsible_user_id', 'created_at', 'updated_at'])
            ->values([
                'id' => 10,
                'department_id' => 10,
                'name' => 'Simu',
                'responsible_user_id' => 20,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->values([
                'id' => 11,
                'department_id' => 10,
                'name' => 'Visual System',
                'responsible_user_id' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->execute();

        $this->getTableLocator()->get('Teams')->insertQuery()
            ->insert(['id', 'department_id', 'service_id', 'name', 'created_at', 'updated_at'])
            ->values([
                'id' => 10,
                'department_id' => null,
                'service_id' => 10,
                'name' => 'Equipe Simu',
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->values([
                'id' => 11,
                'department_id' => null,
                'service_id' => 11,
                'name' => 'Equipe Visual',
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->execute();

        $this->getTableLocator()->get('UserPermissions')->insertQuery()
            ->insert(['id', 'user_id', 'role', 'scope_level', 'department_id', 'service_id', 'manager_visibility', 'created_at', 'updated_at'])
            ->values([
                'id' => 20,
                'user_id' => 20,
                'role' => 'manager',
                'scope_level' => null,
                'department_id' => null,
                'service_id' => null,
                'manager_visibility' => 'global',
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->execute();
    }
}
