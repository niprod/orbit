<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

class EmployeeRoleAssignmentsControllerTest extends TestCase
{
    use IntegrationTestTrait;

    /**
     * Fixtures
     *
     * @var array<string>
     */
    protected array $fixtures = [
        'app.Users',
        'app.UserPermissions',
        'app.Departments',
        'app.Services',
        'app.Teams',
        'app.Roles',
        'app.Employees',
        'app.EmployeeTeamAssignments',
        'app.EmployeeRoleAssignments',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->session(['Orbit.authenticatedUserId' => 1]);

        $this->getTableLocator()->get('EmployeeRoleAssignments')->deleteAll([]);
        $this->getTableLocator()->get('EmployeeTeamAssignments')->deleteAll([]);
        $this->getTableLocator()->get('Employees')->deleteAll([]);
        $this->createEmployeeTeamAssignment();
    }

    public function testAddShowsBusinessFormFromEmployeeGrid(): void
    {
        $this->get('/employee-role-assignments/add?employee_team_assignment_id=10&start_month=2026-01&allocation_percent=100');

        $this->assertResponseOk();
        $this->assertResponseContains('Ajouter un rôle salarié');
        $this->assertResponseContains('Contexte : nouveau rôle pour Ada Lovelace dans l’équipe Lorem ipsum dolor sit amet.');
        $this->assertResponseContains('Retour à la grille Salariés');
        $this->assertResponseContains('Allocation sur ce rôle (%)');
        $this->assertResponseContains('value="2026-01"');
        $this->assertResponseContains('value="100"');
        $this->assertResponseNotContains('created_at');
        $this->assertResponseNotContains('updated_at');
        $this->assertResponseNotContains('List Employee Role Assignments');
    }

    public function testAddSavesAndReturnsToEmployeesGrid(): void
    {
        $this->enableCsrfToken();
        $this->post('/employee-role-assignments/add', [
            'employee_team_assignment_id' => 10,
            'role_id' => 1,
            'start_month' => '2026-01',
            'end_month' => '',
            'allocation_percent' => 100,
        ]);

        $this->assertRedirect(['controller' => 'Employees', 'action' => 'index']);
        $this->assertEquals(1, $this->getTableLocator()->get('EmployeeRoleAssignments')->find()->count());
    }

    private function createEmployeeTeamAssignment(): void
    {
        $now = '2026-06-27 10:00:00';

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
                'end_month' => null,
                'occupation_percent' => 100,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->execute();
    }
}
