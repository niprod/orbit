<?php
declare(strict_types=1);

namespace App\Test\TestCase\Model\Table;

use App\Model\Table\ProjectsTable;
use Cake\TestSuite\TestCase;

/**
 * App\Model\Table\ProjectsTable Test Case
 */
class ProjectsTableTest extends TestCase
{
    /**
     * Test subject
     *
     * @var \App\Model\Table\ProjectsTable
     */
    protected $Projects;

    /**
     * Fixtures
     *
     * @var array<string>
     */
    protected array $fixtures = [
        'app.Projects',
        'app.Departments',
        'app.Services',
        'app.Teams',
    ];

    /**
     * setUp method
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $config = $this->getTableLocator()->exists('Projects') ? [] : ['className' => ProjectsTable::class];
        $this->Projects = $this->getTableLocator()->get('Projects', $config);
    }

    /**
     * tearDown method
     *
     * @return void
     */
    protected function tearDown(): void
    {
        unset($this->Projects);

        parent::tearDown();
    }

    /**
     * Test validationDefault method
     *
     * @return void
     * @link \App\Model\Table\ProjectsTable::validationDefault()
     */
    public function testValidationDefault(): void
    {
        $project = $this->Projects->newEntity($this->projectData([
            'organization_level' => 'service',
            'department_id' => 1,
            'service_id' => null,
        ]));

        $this->assertArrayHasKey('organization_level', $project->getErrors());
    }

    /**
     * Test buildRules method
     *
     * @return void
     * @link \App\Model\Table\ProjectsTable::buildRules()
     */
    public function testBuildRules(): void
    {
        $project = $this->Projects->newEntity($this->projectData([
            'parent_project_id' => 2,
            'organization_level' => 'service',
            'service_id' => 1,
            'is_program' => false,
            'code' => 'SERV-CHILD',
        ]));

        $this->assertNotFalse($this->Projects->save($project));
    }

    public function testBuildRulesRejectsSameOrLowerParentLevel(): void
    {
        $project = $this->Projects->newEntity($this->projectData([
            'parent_project_id' => 3,
            'organization_level' => 'department',
            'department_id' => 1,
            'is_program' => false,
            'code' => 'BAD-PARENT',
        ]));

        $this->assertFalse($this->Projects->save($project));
        $this->assertArrayHasKey('parent_project_id', $project->getErrors());
    }

    public function testBuildRulesRequiresLevelSkipConfirmation(): void
    {
        $project = $this->Projects->newEntity($this->projectData([
            'parent_project_id' => 1,
            'organization_level' => 'team',
            'team_id' => 1,
            'is_program' => false,
            'has_level_skip' => false,
            'code' => 'TEAM-SKIP-MISSING',
        ]));

        $this->assertFalse($this->Projects->save($project));
        $this->assertArrayHasKey('has_level_skip', $project->getErrors());

        $confirmedProject = $this->Projects->newEntity($this->projectData([
            'parent_project_id' => 1,
            'organization_level' => 'team',
            'team_id' => 1,
            'is_program' => false,
            'has_level_skip' => true,
            'code' => 'TEAM-SKIP-CONFIRMED',
        ]));

        $this->assertNotFalse($this->Projects->save($confirmedProject));
    }

    public function testBuildRulesRejectsOrganizationLevelChange(): void
    {
        $project = $this->Projects->get(2);
        $project = $this->Projects->patchEntity($project, [
            'organization_level' => 'service',
            'department_id' => null,
            'service_id' => 1,
            'team_id' => null,
            'is_program' => false,
        ]);

        $this->assertFalse($this->Projects->save($project));
        $this->assertArrayHasKey('organization_level', $project->getErrors());
    }

    public function testBuildRulesRejectsSelfParent(): void
    {
        $project = $this->Projects->get(2);
        $project = $this->Projects->patchEntity($project, [
            'parent_project_id' => 2,
        ]);

        $this->assertFalse($this->Projects->save($project));
        $this->assertArrayHasKey('parent_project_id', $project->getErrors());
    }

    /**
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function projectData(array $overrides = []): array
    {
        return $overrides + [
            'parent_project_id' => null,
            'organization_level' => 'society',
            'department_id' => null,
            'service_id' => null,
            'team_id' => null,
            'name' => 'New Project',
            'code' => 'NEW-PROJECT',
            'description' => null,
            'is_program' => true,
            'has_level_skip' => false,
            'status' => 'active',
        ];
    }
}
