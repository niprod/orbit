<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

class EmployeeTeamAssignmentsControllerTest extends TestCase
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
        'app.Employees',
        'app.EmployeeTeamAssignments',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->session(['Orbit.authenticatedUserId' => 1]);

        $this->getTableLocator()->get('EmployeeTeamAssignments')->deleteAll([]);
        $this->getTableLocator()->get('Employees')->deleteAll([]);
        $this->createEmployee();
    }

    public function testAddShowsBusinessFormFromEmployeeGrid(): void
    {
        $this->get('/employee-team-assignments/add?employee_id=10&start_month=2026-01&occupation_percent=100');

        $this->assertResponseOk();
        $this->assertResponseContains('Ajouter à une équipe');
        $this->assertResponseContains('Contexte : nouvelle affectation équipe pour Ada Lovelace.');
        $this->assertResponseContains('Retour à la grille Salariés');
        $this->assertResponseContains('Occupation dans l’équipe (%)');
        $this->assertResponseContains('value="2026-01"');
        $this->assertResponseContains('value="100"');
        $this->assertResponseNotContains('created_at');
        $this->assertResponseNotContains('updated_at');
        $this->assertResponseNotContains('List Employee Team Assignments');
    }

    public function testAddSavesAndReturnsToEmployeesGrid(): void
    {
        $this->enableCsrfToken();
        $this->post('/employee-team-assignments/add', [
            'employee_id' => 10,
            'team_id' => 1,
            'start_month' => '2026-01',
            'end_month' => '',
            'occupation_percent' => 80,
        ]);

        $this->assertRedirect(['controller' => 'Employees', 'action' => 'index']);
        $this->assertEquals(1, $this->getTableLocator()->get('EmployeeTeamAssignments')->find()->count());
    }

    private function createEmployee(): void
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
    }
}
