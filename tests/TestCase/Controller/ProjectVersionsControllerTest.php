<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

/**
 * App\Controller\ProjectVersionsController Test Case
 *
 * @link \App\Controller\ProjectVersionsController
 */
class ProjectVersionsControllerTest extends TestCase
{
    use IntegrationTestTrait;

    /**
     * Fixtures
     *
     * @var array<string>
     */
    protected array $fixtures = [
        'app.Projects',
        'app.ProjectVersions',
        'app.Roles',
        'app.Activities',
        'app.ActivityRoleLoads',
        'app.Milestones',
        'app.PublicationReports',
    ];

    /**
     * Test index method
     *
     * @return void
     * @link \App\Controller\ProjectVersionsController::index()
     */
    public function testIndex(): void
    {
        $this->markTestIncomplete('Not implemented yet.');
    }

    /**
     * Test view method
     *
     * @return void
     * @link \App\Controller\ProjectVersionsController::view()
     */
    public function testView(): void
    {
        $this->get('/project-versions/view/1');

        $this->assertResponseOk();
        $this->assertResponseContains('Workpackage / Task');
        $this->assertResponseContains('data-project-version-switch');
    }

    /**
     * Test add method
     *
     * @return void
     * @link \App\Controller\ProjectVersionsController::add()
     */
    public function testAdd(): void
    {
        $this->markTestIncomplete('Not implemented yet.');
    }

    /**
     * Test edit method
     *
     * @return void
     * @link \App\Controller\ProjectVersionsController::edit()
     */
    public function testEdit(): void
    {
        $this->markTestIncomplete('Not implemented yet.');
    }

    /**
     * Test delete method
     *
     * @return void
     * @link \App\Controller\ProjectVersionsController::delete()
     */
    public function testDelete(): void
    {
        $this->markTestIncomplete('Not implemented yet.');
    }
}
