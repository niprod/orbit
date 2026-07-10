<?php
declare(strict_types=1);

namespace App\Test\TestCase\Model\Table;

use App\Model\Table\ActivityMilestoneDependenciesTable;
use Cake\TestSuite\TestCase;

/**
 * App\Model\Table\ActivityMilestoneDependenciesTable Test Case
 */
class ActivityMilestoneDependenciesTableTest extends TestCase
{
    /**
     * Test subject
     *
     * @var \App\Model\Table\ActivityMilestoneDependenciesTable
     */
    protected $ActivityMilestoneDependencies;

    /**
     * Fixtures
     *
     * @var array<string>
     */
    protected array $fixtures = [
        'app.ActivityMilestoneDependencies',
        'app.Activities',
        'app.SourceProjects',
    ];

    /**
     * setUp method
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $config = $this->getTableLocator()->exists('ActivityMilestoneDependencies') ? [] : ['className' => ActivityMilestoneDependenciesTable::class];
        $this->ActivityMilestoneDependencies = $this->getTableLocator()->get('ActivityMilestoneDependencies', $config);
    }

    /**
     * tearDown method
     *
     * @return void
     */
    protected function tearDown(): void
    {
        unset($this->ActivityMilestoneDependencies);

        parent::tearDown();
    }

    /**
     * Test validationDefault method
     *
     * @return void
     * @link \App\Model\Table\ActivityMilestoneDependenciesTable::validationDefault()
     */
    public function testValidationDefault(): void
    {
        $this->markTestIncomplete('Not implemented yet.');
    }

    /**
     * Test buildRules method
     *
     * @return void
     * @link \App\Model\Table\ActivityMilestoneDependenciesTable::buildRules()
     */
    public function testBuildRules(): void
    {
        $this->markTestIncomplete('Not implemented yet.');
    }
}
