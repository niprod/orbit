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
        'app.Employees',
        'app.EmployeeTeamAssignments',
        'app.EmployeeRoleAssignments',
    ];

    public function testIndex(): void
    {
        $this->get('/capacity');

        $this->assertResponseOk();
        $this->assertResponseContains('Capacity');
        $this->assertResponseContains('No capacity data yet.');
    }
}
