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

    public function testIndexShowsAssignmentModalsWithoutOccupationControls(): void
    {
        $this->createEmployeeAllocationScenario();

        $this->get('/employees');

        $this->assertResponseOk();
        $this->assertResponseContains('data-diagnostic-cell');
        $this->assertResponseContains('Affectations');
        $this->assertResponseContains('data-grid-shell');
        $this->assertResponseContains('data-grid-current-month');
        $this->assertResponseContains('Année précédente');
        $this->assertResponseContains('Année suivante');
        $this->assertResponseContains('data-month-column="' . date('Y-m') . '"');
        $this->assertResponseContains('orbit-employee-team-add-10');
        $this->assertResponseContains('orbit-employee-role-add-10');
        $this->assertResponseContains('data-employee-add-team-button');
        $this->assertResponseContains('data-employee-add-role-button');
        $this->assertResponseContains('data-selection-target="resource"');
        $this->assertResponseContains('data-selection-target="team"');
        $this->assertResponseContains('data-selection-target="role"');
        $this->assertResponseNotContains('data-employee-select');
        $this->assertResponseContains('orbit-employee-archive-modal');
        $this->assertResponseContains('data-employee-archive-button');
        $this->assertResponseContains('data-employee-delete-button');
        $this->assertResponseContains('Responsable');
        $this->assertResponseContains('Ressource sélectionnée');
        $this->assertResponseContains('data-selected-resource-group hidden');
        $this->assertResponseContains('Ajouter à une équipe');
        $this->assertResponseContains('data-employee-delete-team-button');
        $this->assertResponseContains('data-employee-delete-role-button');
        $this->assertResponseContains('Supprimer de l’équipe');
        $this->assertResponseContains('Supprimer le rôle');
        $this->assertResponseNotContains('+ ajouter à une équipe');
        $this->assertResponseNotContains('+ ajouter un rôle');
        $this->assertResponseNotContains('data-occupation-input');
        $this->assertResponseContains('data-allocation-input');
        $this->assertResponseContains('update-role-allocation');
        $this->assertResponseContains('data-total-month="2026-01">1,6<');
        $this->assertResponseNotContains('data-total-month="2026-01">160<');
        $body = (string)$this->_response->getBody();
        $tbody = substr($body, strpos($body, '<tbody>') ?: 0);
        $this->assertStringNotContainsString('Total rôle', $tbody);
        $this->assertStringNotContainsString('Total équipe/rôle', $tbody);
        $employeePosition = strpos($tbody, 'Ada Lovelace');
        $teamTotalPosition = strpos($tbody, 'Total équipe');
        $globalTotalPosition = strpos($tbody, 'Total global');
        $this->assertNotFalse($employeePosition);
        $this->assertNotFalse($teamTotalPosition);
        $this->assertNotFalse($globalTotalPosition);
        $this->assertGreaterThan($employeePosition, $teamTotalPosition);
        $this->assertGreaterThan($teamTotalPosition, $globalTotalPosition);
        $this->assertResponseNotContains('Occ. équipe');
        $this->assertResponseNotContains('Alloc. rôle');
        $this->assertResponseNotContains('Hors période');
        $this->assertResponseContains('data-delete-role-url');
        $this->assertResponseContains('data-delete-team-url');
        $this->assertResponseContains('Ressources');
        $this->assertResponseContains('orbit-resource-modal');
        $this->assertResponseContains('data-modal-open="orbit-resource-modal"');
        $this->assertResponseContains('data-modal-close');
        $this->assertResponseContains('Créer la ressource');
        $this->assertResponseContains('Créer un rôle');
        $this->assertResponseContains('orbit-role-add-modal');
        $this->assertResponseNotContains('name="email"');
        $this->assertResponseNotContains('name="end_date"');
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
        $this->assertResponseNotContains('< previous');
        $this->assertResponseNotContains('next >');
        $this->assertResponseNotContains('Page {{page}}');
        $this->assertResponseNotContains('name="created_at"');
        $this->assertResponseNotContains('name="updated_at"');
    }

    public function testAddEmployeeWithoutEmailDefaultsStartDate(): void
    {
        $this->enableCsrfToken();

        $this->post('/employees/add', [
            'first_name' => 'Grace',
            'last_name' => 'Hopper',
            'email' => '',
            'return_url' => '/employees',
        ]);

        $this->assertRedirect('/employees');

        $employee = $this->getTableLocator()->get('Employees')->find()
            ->where(['first_name' => 'Grace', 'last_name' => 'Hopper'])
            ->firstOrFail();
        $this->assertNull($employee->email);
        $this->assertNotNull($employee->start_date);
        $this->assertFalse($this->getTableLocator()->get('EmployeeTeamAssignments')->exists(['employee_id' => $employee->id]));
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
        $this->assertResponseContains('data-employee-delete-button');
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
        $this->post('/employees/add-team-assignment', [
            'employee_id' => 10,
            'team_id' => 10,
            'start_month' => '2026-06',
        ]);

        $this->assertRedirect('/employees');
        $this->assertTrue($this->getTableLocator()->get('EmployeeTeamAssignments')->exists([
            'employee_id' => 10,
            'team_id' => 10,
            'start_month' => '2026-06',
        ]));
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

    public function testAddTeamAndRoleAssignmentsUseTechnicalDefaults(): void
    {
        $this->createEmployeeAllocationScenario();

        $this->enableCsrfToken();
        $this->post('/employees/add-team-assignment', [
            'employee_id' => 10,
            'team_id' => 1,
            'start_month' => '2026-06',
        ]);
        $this->assertRedirect('/employees');
        $teamAssignment = $this->getTableLocator()->get('EmployeeTeamAssignments')->find()
            ->where(['employee_id' => 10, 'start_month' => '2026-06'])
            ->firstOrFail();
        $this->assertEquals(100.0, (float)$teamAssignment->occupation_percent);

        $this->post('/employees/add-role-assignment', [
            'employee_team_assignment_id' => $teamAssignment->id,
            'role_id' => 1,
            'start_month' => '2026-06',
        ]);
        $this->assertRedirect('/employees');
        $this->assertTrue($this->getTableLocator()->get('EmployeeRoleAssignments')->exists([
            'employee_team_assignment_id' => $teamAssignment->id,
            'role_id' => 1,
            'start_month' => '2026-06',
            'allocation_percent' => 100,
        ]));
    }

    public function testUpdateRoleAllocationOnlyChangesSelectedMonth(): void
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
            'month' => '2026-02',
        ]);

        $this->assertResponseOk();
        $payload = json_decode((string)$this->_response->getBody(), true);
        $this->assertTrue($payload['success']);
        $this->assertEquals(40.0, $payload['allocation_percent']);
        $this->assertNotEmpty($payload['segments']);

        $roleAssignments = $this->getTableLocator()->get('EmployeeRoleAssignments');
        $currentMonthAssignment = $roleAssignments->get(10);
        $this->assertSame('2026-02', $currentMonthAssignment->start_month);
        $this->assertSame('2026-02', $currentMonthAssignment->end_month);
        $this->assertEquals(40.0, (float)$currentMonthAssignment->allocation_percent);

        $this->assertTrue($roleAssignments->exists([
            'employee_team_assignment_id' => 10,
            'role_id' => 1,
            'start_month' => '2026-01',
            'end_month' => '2026-01',
            'allocation_percent' => 30,
        ]));
        $this->assertTrue($roleAssignments->exists([
            'employee_team_assignment_id' => 10,
            'role_id' => 1,
            'start_month' => '2026-03',
            'end_month' => '2026-12',
            'allocation_percent' => 30,
        ]));
    }

    public function testArchiveEmployeeTrimsFutureAssignments(): void
    {
        $this->createEmployeeAllocationScenario();
        $now = '2026-06-27 10:00:00';
        $this->getTableLocator()->get('EmployeeTeamAssignments')->insertQuery()
            ->insert(['id', 'employee_id', 'team_id', 'start_month', 'end_month', 'occupation_percent', 'created_at', 'updated_at'])
            ->values([
                'id' => 20,
                'employee_id' => 10,
                'team_id' => 1,
                'start_month' => '2026-08',
                'end_month' => null,
                'occupation_percent' => 100,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->execute();
        $this->getTableLocator()->get('EmployeeRoleAssignments')->insertQuery()
            ->insert(['id', 'employee_team_assignment_id', 'role_id', 'start_month', 'end_month', 'allocation_percent', 'created_at', 'updated_at'])
            ->values([
                'id' => 20,
                'employee_team_assignment_id' => 20,
                'role_id' => 1,
                'start_month' => '2026-08',
                'end_month' => null,
                'allocation_percent' => 100,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->execute();
        $this->enableCsrfToken();

        $this->post('/employees/archive/10', ['archive_date' => '2026-06-15']);

        $this->assertRedirect('/employees');
        $employee = $this->getTableLocator()->get('Employees')->get(10);
        $this->assertSame('2026-06-15', $employee->end_date->format('Y-m-d'));
        $this->assertFalse($this->getTableLocator()->get('EmployeeTeamAssignments')->exists(['id' => 20]));
        $this->assertFalse($this->getTableLocator()->get('EmployeeRoleAssignments')->exists(['id' => 20]));

        $trimmedTeam = $this->getTableLocator()->get('EmployeeTeamAssignments')->get(10);
        $this->assertSame('2026-06', $trimmedTeam->end_month);
        $trimmedRole = $this->getTableLocator()->get('EmployeeRoleAssignments')->get(10);
        $this->assertSame('2026-06', $trimmedRole->end_month);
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

    public function testDeleteGroupedRoleAssignmentRemovesAllSegmentsForRole(): void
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
            'month' => '2026-02',
        ]);

        $this->post('/employees/delete-role-assignment/10', [
            'employee_id' => 10,
            'employee_team_assignment_id' => 10,
            'role_assignment_id' => 10,
            'role_id' => 1,
        ]);

        $this->assertResponseOk();
        $payload = json_decode((string)$this->_response->getBody(), true);
        $this->assertTrue($payload['success']);
        $this->assertTrue($payload['reload']);

        $roleAssignments = $this->getTableLocator()->get('EmployeeRoleAssignments');
        $this->assertFalse($roleAssignments->exists([
            'employee_team_assignment_id' => 10,
            'role_id' => 1,
        ]));
        $this->assertTrue($roleAssignments->exists([
            'employee_team_assignment_id' => 10,
            'role_id' => 2,
        ]));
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
