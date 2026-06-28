<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

/**
 * App\Controller\UserPermissionsController Test Case
 *
 * @link \App\Controller\UserPermissionsController
 */
class UserPermissionsControllerTest extends TestCase
{
    use IntegrationTestTrait;

    /**
     * Fixtures
     *
     * @var array<string>
     */
    protected array $fixtures = [
        'app.UserPermissions',
        'app.Users',
        'app.Departments',
        'app.Services',
    ];

    /**
     * Test index method
     *
     * @return void
     * @link \App\Controller\UserPermissionsController::index()
     */
    public function testIndex(): void
    {
        $this->get('/user-permissions');

        $this->assertResponseOk();
        $this->assertResponseContains('Administration');
        $this->assertResponseContains('Utilisateurs');
        $this->assertResponseContains('Départements');
        $this->assertResponseContains('Services');
        $this->assertResponseContains('CRUD utilisateurs');
        $this->assertResponseContains('Ajouter un Utilisateur');
        $this->assertResponseContains('Ajouter un Service');
        $this->assertResponseContains('Ajouter un Département');
        $this->assertResponseContains('admin-user-add');
        $this->assertResponseContains('admin-service-add');
        $this->assertResponseContains('admin-department-add');
        $this->assertResponseContains('Rôle');
        $this->assertResponseContains('Périmètre');
        $this->assertResponseContains('/user-permissions/save-user');
        $this->assertResponseNotContains('Créer un Droit');
        $this->assertResponseNotContains('admin-permission-add');
        $this->assertResponseContains('Suppression définitive');
        $this->assertResponseContains('service(s) concerné(s)');
        $this->assertResponseContains('projet(s) concerné(s)');
        $this->assertResponseContains('plus personne ne portera ce droit');
    }

    /**
     * Test view method
     *
     * @return void
     * @link \App\Controller\UserPermissionsController::view()
     */
    public function testView(): void
    {
        $this->markTestIncomplete('Not implemented yet.');
    }

    /**
     * Test add method
     *
     * @return void
     * @link \App\Controller\UserPermissionsController::add()
     */
    public function testAdd(): void
    {
        $this->markTestIncomplete('Not implemented yet.');
    }

    /**
     * Test edit method
     *
     * @return void
     * @link \App\Controller\UserPermissionsController::edit()
     */
    public function testEdit(): void
    {
        $this->markTestIncomplete('Not implemented yet.');
    }

    /**
     * Test delete method
     *
     * @return void
     * @link \App\Controller\UserPermissionsController::delete()
     */
    public function testDelete(): void
    {
        $this->markTestIncomplete('Not implemented yet.');
    }
}
