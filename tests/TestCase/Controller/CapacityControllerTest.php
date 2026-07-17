<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

class CapacityControllerTest extends TestCase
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
        'app.Projects',
        'app.ProjectVersions',
        'app.Activities',
        'app.ActivityRoleLoads',
        'app.Employees',
        'app.EmployeeTeamAssignments',
        'app.EmployeeRoleAssignments',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->session(['Orbit.authenticatedUserId' => 1]);

        $this->getTableLocator()->get('ActivityRoleLoads')->deleteAll([]);
        $this->getTableLocator()->get('EmployeeRoleAssignments')->deleteAll([]);
        $this->getTableLocator()->get('EmployeeTeamAssignments')->deleteAll([]);
    }

    public function testIndex(): void
    {
        $this->get('/capacity');

        $this->assertResponseOk();
        $this->assertResponseContains('Capacité');
        $this->assertResponseContains('Aucune donnee de capacite pour ce perimetre.');
    }

    public function testIndexFiltersByServiceAndShowsDrillDownLinks(): void
    {
        $now = '2026-06-27 10:00:00';

        $this->getTableLocator()->get('Departments')->updateAll(
            ['name' => 'Département Produit'],
            ['id' => 1]
        );
        $this->getTableLocator()->get('Services')->updateAll(
            ['name' => 'Service Pilotage'],
            ['id' => 1]
        );
        $this->getTableLocator()->get('Teams')->updateAll(
            ['name' => 'Équipe Alpha'],
            ['id' => 1]
        );
        $this->getTableLocator()->get('Roles')->updateAll(
            ['name' => 'Designer'],
            ['id' => 1]
        );
        $this->getTableLocator()->get('Projects')->updateAll(
            ['name' => 'Projet Mobile'],
            ['id' => 4]
        );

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
        $this->getTableLocator()->get('ProjectVersions')->insertQuery()
            ->insert(['id', 'project_id', 'name', 'status', 'published_at', 'created_at', 'updated_at'])
            ->values([
                'id' => 10,
                'project_id' => 4,
                'name' => 'Version cible',
                'status' => 'draft',
                'published_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->execute();
        $this->getTableLocator()->get('Activities')->insertQuery()
            ->insert(['id', 'project_version_id', 'project_id', 'parent_activity_id', 'role_id', 'name', 'start_date', 'end_date', 'sort_order', 'created_at', 'updated_at'])
            ->values([
                'id' => 10,
                'project_version_id' => 10,
                'project_id' => 4,
                'parent_activity_id' => null,
                'role_id' => 1,
                'name' => 'Atelier UX',
                'start_date' => '2026-01-01',
                'end_date' => '2026-12-31',
                'sort_order' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->execute();
        $this->getTableLocator()->get('ActivityRoleLoads')->insertQuery()
            ->insert(['id', 'activity_id', 'role_id', 'month_key', 'load_value', 'created_at', 'updated_at'])
            ->values([
                'id' => 10,
                'activity_id' => 10,
                'role_id' => 1,
                'month_key' => '2026-07',
                'load_value' => 80,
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
                'start_month' => '2026-07',
                'end_month' => '2026-07',
                'occupation_percent' => 100,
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
                'start_month' => '2026-07',
                'end_month' => '2026-07',
                'allocation_percent' => 50,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->execute();

        $this->get('/capacity?service_id=1');

        $this->assertResponseOk();
        $this->assertResponseContains('Service Pilotage');
        $this->assertResponseContains('Équipe Alpha');
        $this->assertResponseContains('Designer');
        $this->assertResponseContains('Projet Mobile');
        $this->assertResponseContains('Version cible');
        $this->assertResponseContains('Atelier UX');
        $this->assertResponseContains('/projects/view/4');
        $this->assertResponseContains('/project-versions/view/10');
        $this->assertResponseContains('/activities/view/10');
        $this->assertResponseContains('/activity-role-loads/view/10');
    }
}
