<?php
declare(strict_types=1);

namespace App\Test\TestCase\Model\Table;

use App\Model\Table\UserTeamAssignmentsTable;
use Cake\TestSuite\TestCase;

/**
 * App\Model\Table\UserTeamAssignmentsTable Test Case
 */
class UserTeamAssignmentsTableTest extends TestCase
{
    /**
     * Test subject
     *
     * @var \App\Model\Table\UserTeamAssignmentsTable
     */
    protected $UserTeamAssignments;

    /**
     * Fixtures
     *
     * @var array<string>
     */
    protected array $fixtures = [
        'app.UserTeamAssignments',
        'app.Users',
        'app.Teams',
        'app.UserRoleAssignments',
    ];

    /**
     * setUp method
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $config = $this->getTableLocator()->exists('UserTeamAssignments') ? [] : ['className' => UserTeamAssignmentsTable::class];
        $this->UserTeamAssignments = $this->getTableLocator()->get('UserTeamAssignments', $config);
    }

    /**
     * tearDown method
     *
     * @return void
     */
    protected function tearDown(): void
    {
        unset($this->UserTeamAssignments);

        parent::tearDown();
    }

    /**
     * Test validationDefault method
     *
     * @return void
     * @link \App\Model\Table\UserTeamAssignmentsTable::validationDefault()
     */
    public function testValidationDefault(): void
    {
        $this->markTestIncomplete('Not implemented yet.');
    }

    /**
     * Test buildRules method
     *
     * @return void
     * @link \App\Model\Table\UserTeamAssignmentsTable::buildRules()
     */
    public function testBuildRules(): void
    {
        $this->markTestIncomplete('Not implemented yet.');
    }
}
