<?php
declare(strict_types=1);

namespace App\Test\TestCase\Model\Table;

use App\Model\Table\ActivityRoleLoadsTable;
use Cake\TestSuite\TestCase;

/**
 * App\Model\Table\ActivityRoleLoadsTable Test Case
 */
class ActivityRoleLoadsTableTest extends TestCase
{
    /**
     * Test subject
     *
     * @var \App\Model\Table\ActivityRoleLoadsTable
     */
    protected $ActivityRoleLoads;

    /**
     * Fixtures
     *
     * @var array<string>
     */
    protected array $fixtures = [
        'app.Activities',
        'app.ProjectVersions',
        'app.Projects',
        'app.Roles',
        'app.ActivityRoleLoads',
    ];

    /**
     * setUp method
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $config = $this->getTableLocator()->exists('ActivityRoleLoads') ? [] : ['className' => ActivityRoleLoadsTable::class];
        $this->ActivityRoleLoads = $this->getTableLocator()->get('ActivityRoleLoads', $config);
    }

    /**
     * tearDown method
     *
     * @return void
     */
    protected function tearDown(): void
    {
        unset($this->ActivityRoleLoads);

        parent::tearDown();
    }

    /**
     * Test validationDefault method
     *
     * @return void
     * @link \App\Model\Table\ActivityRoleLoadsTable::validationDefault()
     */
    public function testValidationDefault(): void
    {
        $load = $this->ActivityRoleLoads->newEntity([
            'activity_id' => 1,
            'role_id' => 1,
            'month_key' => '2026-07',
            'load_value' => 0.5,
        ]);

        $this->assertSame([], $load->getErrors());
    }

    /**
     * Test buildRules method
     *
     * @return void
     * @link \App\Model\Table\ActivityRoleLoadsTable::buildRules()
     */
    public function testBuildRules(): void
    {
        $matchingLoad = $this->ActivityRoleLoads->newEntity([
            'activity_id' => 1,
            'role_id' => 1,
            'month_key' => '2026-07',
            'load_value' => 0.5,
        ]);
        $this->assertNotFalse($this->ActivityRoleLoads->save($matchingLoad));

        $mismatchedLoad = $this->ActivityRoleLoads->newEntity([
            'activity_id' => 1,
            'role_id' => 2,
            'month_key' => '2026-08',
            'load_value' => 0.5,
        ]);
        $this->assertFalse($this->ActivityRoleLoads->save($mismatchedLoad));
        $this->assertArrayHasKey('role_id', $mismatchedLoad->getErrors());
    }
}
