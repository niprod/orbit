<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

/**
 * App\Controller\ProjectsController Test Case
 *
 * @link \App\Controller\ProjectsController
 */
class ProjectsControllerTest extends TestCase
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
        'app.Projects',
        'app.ProjectVersions',
        'app.Roles',
        'app.Activities',
        'app.ActivityRoleLoads',
        'app.Milestones',
        'app.PublicationReports',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableCsrfToken();
        $this->session(['Orbit.authenticatedUserId' => 1]);
    }

    /**
     * Test index method
     *
     * @return void
     * @link \App\Controller\ProjectsController::index()
     */
    public function testIndex(): void
    {
        $this->get('/projects');

        $this->assertResponseOk();
        $this->assertResponseContains('Modifier');
        $this->assertResponseContains('Supprimer');
        $this->assertResponseContains('data-project-tile');
        $this->assertResponseContains('Les filtres s’appliquent automatiquement.');
    }

    public function testIndexFiltersProjectsWithoutPlanning(): void
    {
        $this->get('/projects?planning_status=none');

        $this->assertResponseOk();
        $this->assertResponseContains('Department Project');
        $this->assertResponseNotContains('Society Program');
    }

    public function testIndexRestoresFiltersFromSession(): void
    {
        $this->session([
            'Orbit.authenticatedUserId' => 1,
            'Orbit.filters.projects.index' => ['planning_status' => 'none'],
        ]);
        $this->get('/projects');

        $this->assertResponseContains('Department Project');
        $this->assertResponseNotContains('Society Program');
    }

    /**
     * Test view method
     *
     * @return void
     * @link \App\Controller\ProjectsController::view()
     */
    public function testView(): void
    {
        $this->get('/projects/view/1');

        $this->assertRedirect(['controller' => 'ProjectVersions', 'action' => 'view', 1]);
    }

    /**
     * Test add method
     *
     * @return void
     * @link \App\Controller\ProjectsController::add()
     */
    public function testAdd(): void
    {
        $this->post('/projects/add', [
            'name' => 'Nouveau projet',
            'organization_level' => 'society',
        ]);

        $projects = $this->getTableLocator()->get('Projects');
        $project = $projects->find()->where(['name' => 'Nouveau projet'])->firstOrFail();
        $version = $this->getTableLocator()->get('ProjectVersions')->find()
            ->where(['project_id' => $project->id])
            ->firstOrFail();

        $this->assertSame('NOUVEAU-PROJET', $project->code);
        $this->assertSame('Planning initial', $version->name);
        $this->assertSame('draft', $version->status);
        $this->assertRedirect(['controller' => 'ProjectVersions', 'action' => 'view', $version->id]);
    }

    /**
     * Test edit method
     *
     * @return void
     * @link \App\Controller\ProjectsController::edit()
     */
    public function testEdit(): void
    {
        $this->markTestIncomplete('Not implemented yet.');
    }

    /**
     * Test delete method
     *
     * @return void
     * @link \App\Controller\ProjectsController::delete()
     */
    public function testDelete(): void
    {
        $project = $this->getTableLocator()->get('Projects')->saveOrFail(
            $this->getTableLocator()->get('Projects')->newEntity([
                'organization_level' => 'society',
                'name' => 'Projet à supprimer',
                'code' => 'DELETE-ME',
                'is_program' => true,
                'has_level_skip' => false,
                'status' => 'draft',
            ])
        );

        $this->post('/projects/delete/' . $project->id);

        $this->assertRedirect(['controller' => 'Projects', 'action' => 'index']);
        $this->assertFalse($this->getTableLocator()->get('Projects')->exists(['id' => $project->id]));
    }
}
