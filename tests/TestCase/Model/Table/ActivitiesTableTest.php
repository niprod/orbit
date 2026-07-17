<?php
declare(strict_types=1);

namespace App\Test\TestCase\Model\Table;

use App\Model\Table\ActivitiesTable;
use Cake\TestSuite\TestCase;

/**
 * App\Model\Table\ActivitiesTable Test Case
 */
class ActivitiesTableTest extends TestCase
{
    /**
     * Test subject
     *
     * @var \App\Model\Table\ActivitiesTable
     */
    protected $Activities;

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
        'app.ActivityMilestoneDependencies',
        'app.ActivityRoleLoads',
        'app.Milestones',
    ];

    /**
     * setUp method
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $config = $this->getTableLocator()->exists('Activities') ? [] : ['className' => ActivitiesTable::class];
        $this->Activities = $this->getTableLocator()->get('Activities', $config);
    }

    /**
     * tearDown method
     *
     * @return void
     */
    protected function tearDown(): void
    {
        unset($this->Activities);

        parent::tearDown();
    }

    /**
     * Test validationDefault method
     *
     * @return void
     * @link \App\Model\Table\ActivitiesTable::validationDefault()
     */
    public function testValidationDefault(): void
    {
        $activity = $this->Activities->newEntity([
            'project_version_id' => 1,
            'project_id' => 1,
            'parent_activity_id' => null,
            'role_id' => null,
            'name' => 'Summary activity',
            'start_date' => '2026-06-01',
            'end_date' => '2026-07-31',
            'sort_order' => 2,
        ]);

        $this->assertSame([], $activity->getErrors());
    }

    /**
     * Test buildRules method
     *
     * @return void
     * @link \App\Model\Table\ActivitiesTable::buildRules()
     */
    public function testBuildRules(): void
    {
        $summary = $this->Activities->newEntity([
            'project_version_id' => 1,
            'project_id' => 1,
            'parent_activity_id' => null,
            'role_id' => null,
            'name' => 'Summary activity',
            'start_date' => '2026-06-01',
            'end_date' => '2026-07-31',
            'sort_order' => 2,
        ]);
        $this->assertNotFalse($this->Activities->save($summary));

        $child = $this->Activities->newEntity([
            'project_version_id' => 1,
            'project_id' => 1,
            'parent_activity_id' => $summary->id,
            'role_id' => 1,
            'name' => 'Leaf activity',
            'start_date' => '2026-06-01',
            'end_date' => '2026-06-30',
            'sort_order' => 1,
        ]);
        $this->assertNotFalse($this->Activities->save($child));

        $summaryWithRole = $this->Activities->patchEntity($summary, ['role_id' => 1]);
        $this->assertFalse($this->Activities->save($summaryWithRole));
        $this->assertArrayHasKey('role_id', $summaryWithRole->getErrors());

        $childUnderLoadedActivity = $this->Activities->newEntity([
            'project_version_id' => 1,
            'project_id' => 1,
            'parent_activity_id' => 1,
            'role_id' => 1,
            'name' => 'Child of a manually assigned activity',
            'start_date' => '2026-06-01',
            'end_date' => '2026-06-30',
            'sort_order' => 1,
        ]);
        $this->assertNotFalse($this->Activities->save($childUnderLoadedActivity));

        $grandchild = $this->Activities->newEntity([
            'project_version_id' => 1,
            'project_id' => 1,
            'parent_activity_id' => $child->id,
            'role_id' => 1,
            'name' => 'Nested child activity',
            'start_date' => '2026-06-01',
            'end_date' => '2026-06-30',
            'sort_order' => 1,
        ]);
        $this->assertNotFalse($this->Activities->save($grandchild));
    }
}
