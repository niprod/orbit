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
        $this->assertResponseContains('Refermez ce panneau pour les effacer.');
    }

    public function testIndexHandlesAManagerWithoutDepartmentOrService(): void
    {
        $users = $this->getTableLocator()->get('Users');
        $user = $users->saveOrFail($users->newEntity([
            'first_name' => 'Tristan',
            'last_name' => 'Caron',
            'email' => 'tristan.caron@example.test',
        ]));
        $permissions = $this->getTableLocator()->get('UserPermissions');
        $permissions->saveOrFail($permissions->newEntity([
            'user_id' => $user->id,
            'role' => 'manager',
            'scope_level' => null,
            'department_id' => null,
            'service_id' => null,
            'manager_visibility' => 'own_and_below',
        ]));
        $this->session(['Orbit.authenticatedUserId' => $user->id]);

        $this->get('/projects');

        $this->assertResponseOk();
        $this->assertResponseContains('Aucun projet trouvé');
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

    public function testConsolidatedScopesKeepOnlyVisibleProjectsAndParents(): void
    {
        $permissions = $this->getTableLocator()->get('UserPermissions');
        $permission = $permissions->get(1);
        $permissions->saveOrFail($permissions->patchEntity($permission, [
            'role' => 'manager',
            'scope_level' => null,
            'department_id' => null,
            'service_id' => null,
            'manager_visibility' => 'own_and_below',
        ]));

        $departments = $this->getTableLocator()->get('Departments');
        $department = $departments->get(1);
        $departments->saveOrFail($departments->patchEntity($department, ['responsible_user_id' => 1]));
        $secondDepartment = $departments->saveOrFail($departments->newEntity([
            'name' => 'Second Department',
            'code' => 'SECOND',
        ]));
        $services = $this->getTableLocator()->get('Services');
        $secondService = $services->saveOrFail($services->newEntity([
            'department_id' => $secondDepartment->id,
            'name' => 'Second Service',
            'responsible_user_id' => 1,
        ]));
        $this->getTableLocator()->get('Projects')->saveOrFail(
            $this->getTableLocator()->get('Projects')->newEntity([
                'organization_level' => 'service',
                'service_id' => $secondService->id,
                'name' => 'Second Service Project',
                'code' => 'SECOND-SERVICE',
                'is_program' => false,
                'has_level_skip' => false,
                'status' => 'active',
            ])
        );

        $this->get('/projects?scope=service');
        $this->assertResponseOk();
        $this->assertResponseContains('orbit-project-overview-grid');
        $this->assertResponseContains('Service Project');
        $this->assertResponseContains('Second Service Project');
        $this->assertResponseNotContains('Department Project');
        $this->assertResponseNotContains('Society Program');

        $this->get('/projects?scope=department');
        $this->assertResponseOk();
        $this->assertResponseContains('Department Project');
        $this->assertResponseContains('Service Project');
        $this->assertResponseNotContains('Second Service Project');
    }

    public function testUnpublishedProjectIsOnlyVisibleToItsAttachedResponsible(): void
    {
        $permissions = $this->getTableLocator()->get('UserPermissions');
        $permission = $permissions->get(1);
        $permissions->saveOrFail($permissions->patchEntity($permission, [
            'role' => 'manager',
            'scope_level' => null,
            'department_id' => null,
            'service_id' => null,
            'manager_visibility' => 'own_and_below',
        ]));
        $departments = $this->getTableLocator()->get('Departments');
        $department = $departments->get(1);
        $departments->saveOrFail($departments->patchEntity($department, ['responsible_user_id' => 1]));
        $this->getTableLocator()->get('Projects')->saveOrFail(
            $this->getTableLocator()->get('Projects')->newEntity([
                'organization_level' => 'service',
                'service_id' => 1,
                'name' => 'Unpublished Service Project',
                'code' => 'UNPUBLISHED-SERVICE',
                'is_program' => false,
                'has_level_skip' => false,
                'status' => 'active',
            ])
        );

        $this->get('/projects');
        $this->assertResponseNotContains('Unpublished Service Project');

        $services = $this->getTableLocator()->get('Services');
        $service = $services->get(1);
        $services->saveOrFail($services->patchEntity($service, ['responsible_user_id' => 1]));

        $this->get('/projects');
        $this->assertResponseContains('Unpublished Service Project');
    }

    public function testGlobalManagerCannotSeeAnUnpublishedProject(): void
    {
        $permissions = $this->getTableLocator()->get('UserPermissions');
        $permission = $permissions->get(1);
        $permissions->saveOrFail($permissions->patchEntity($permission, [
            'role' => 'manager',
            'scope_level' => null,
            'department_id' => null,
            'service_id' => null,
            'manager_visibility' => 'global',
        ]));

        $this->get('/projects');

        $this->assertResponseOk();
        $this->assertResponseNotContains('Society Program');
    }

    public function testPublishingCreatesADraftOnlyWhenPlanningIsModified(): void
    {
        $this->post('/projects/publish-version/1/1', ['comment' => 'Ready']);

        $this->assertSame('published', $this->getTableLocator()->get('ProjectVersions')->get(1)->status);
        $this->assertSame(1, $this->getTableLocator()->get('ProjectVersions')->find()->where(['project_id' => 1])->count());
        $this->assertRedirect(['controller' => 'ProjectVersions', 'action' => 'view', 1]);

        $this->post('/projects/start-draft/1/1');

        $draft = $this->getTableLocator()->get('ProjectVersions')->find()
            ->where(['project_id' => 1, 'status' => 'draft'])
            ->firstOrFail();
        $this->assertRedirect(['controller' => 'ProjectVersions', 'action' => 'view', $draft->id]);
    }

    public function testIndexLabelsAnUnpublishedProjectAsPrivateDraft(): void
    {
        $this->get('/projects');

        $this->assertResponseContains('Brouillon privé');
        $this->assertResponseNotContains('>Actif</span>');
    }

    public function testArchivingARootProjectPropagatesToChildren(): void
    {
        $this->post('/projects/archive/1');

        foreach ([1, 2, 3, 4] as $projectId) {
            $this->assertSame('archived', $this->getTableLocator()->get('Projects')->get($projectId)->status);
        }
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
    public function testEditOnlyOffersTheCurrentScopeField(): void
    {
        $this->get('/projects/edit/2');

        $this->assertResponseOk();
        $this->assertResponseContains('Changer de périmètre');
        $this->assertResponseContains('department-id');
        $this->assertResponseNotContains('service-id');
        $this->assertResponseNotContains('team-id');
    }

    public function testChangeScopeDiagnosesAndConfirmsAValidChange(): void
    {
        $this->getTableLocator()->get('ProjectVersions')->saveOrFail(
            $this->getTableLocator()->get('ProjectVersions')->newEntity([
                'project_id' => 4,
                'name' => 'Planning équipe',
                'status' => 'draft',
            ])
        );

        $this->post('/projects/change-scope/4', [
            'organization_level' => 'service',
            'service_id' => 1,
            'parent_project_id' => 2,
            'has_level_skip' => '0',
        ]);

        $this->assertResponseOk();
        $this->assertResponseContains('Conséquences diagnostiquées');
        $this->assertResponseContains('Les 1 version(s) de planning');

        $this->post('/projects/change-scope/4', [
            'organization_level' => 'service',
            'service_id' => 1,
            'parent_project_id' => 2,
            'has_level_skip' => '0',
            'scope_change_confirmed' => '1',
            'confirm_scope_change' => '1',
        ]);

        $this->assertRedirect(['controller' => 'Projects', 'action' => 'view', 4]);
        $project = $this->getTableLocator()->get('Projects')->get(4);
        $this->assertSame('service', $project->organization_level);
        $this->assertSame(1, $project->service_id);
        $this->assertNull($project->department_id);
    }

    public function testChangeScopeBlocksAChangeThatWouldInvalidateAChild(): void
    {
        $this->post('/projects/change-scope/2', [
            'organization_level' => 'team',
            'team_id' => 1,
            'parent_project_id' => 1,
        ]);

        $this->assertResponseOk();
        $this->assertResponseContains('Points bloquants');
        $this->assertResponseContains('Service Project');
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
                'status' => 'active',
            ])
        );

        $this->post('/projects/delete/' . $project->id);

        $this->assertRedirect(['controller' => 'Projects', 'action' => 'index']);
        $deletedProject = $this->getTableLocator()->get('Projects')->get($project->id);
        $this->assertNotNull($deletedProject->deleted_at);

        $this->get('/projects/trash');
        $this->assertResponseOk();
        $this->assertResponseContains('Projet à supprimer');

        $this->post('/projects/restore/' . $project->id);
        $restoredProject = $this->getTableLocator()->get('Projects')->get($project->id);
        $this->assertNull($restoredProject->deleted_at);

        $this->post('/projects/delete/' . $project->id);
        $this->post('/projects/purge/' . $project->id);
        $this->assertFalse($this->getTableLocator()->get('Projects')->exists(['id' => $project->id]));
    }
}
