<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

/**
 * App\Controller\ServicesController Test Case
 *
 * @link \App\Controller\ServicesController
 */
class ServicesControllerTest extends TestCase
{
    use IntegrationTestTrait;

    /**
     * Fixtures
     *
     * @var array<string>
     */
    protected array $fixtures = [
        'app.Services',
        'app.Departments',
        'app.Users',
        'app.Projects',
        'app.Teams',
        'app.UserPermissions',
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
     * @link \App\Controller\ServicesController::index()
     */
    public function testIndex(): void
    {
        $this->get('/services');

        $this->assertResponseOk();
        $this->assertResponseContains('data-service-tile');
        $this->assertResponseContains('Les filtres s’appliquent automatiquement.');
    }

    public function testIndexFiltersServices(): void
    {
        $this->get('/services?q=Lorem');

        $this->assertResponseOk();
        $this->assertResponseContains('Lorem ipsum dolor sit amet');
    }

    /**
     * Test view method
     *
     * @return void
     * @link \App\Controller\ServicesController::view()
     */
    public function testView(): void
    {
        $this->markTestIncomplete('Not implemented yet.');
    }

    /**
     * Test add method
     *
     * @return void
     * @link \App\Controller\ServicesController::add()
     */
    public function testAdd(): void
    {
        $this->markTestIncomplete('Not implemented yet.');
    }

    /**
     * Test edit method
     *
     * @return void
     * @link \App\Controller\ServicesController::edit()
     */
    public function testEdit(): void
    {
        $this->markTestIncomplete('Not implemented yet.');
    }

    /**
     * Test delete method
     *
     * @return void
     * @link \App\Controller\ServicesController::delete()
     */
    public function testDelete(): void
    {
        $this->markTestIncomplete('Not implemented yet.');
    }
}
