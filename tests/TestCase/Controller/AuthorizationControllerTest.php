<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

class AuthorizationControllerTest extends TestCase
{
    use IntegrationTestTrait;

    protected array $fixtures = [
        'app.Users',
        'app.UserPermissions',
        'app.Departments',
        'app.Services',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableCsrfToken();
        $this->session(['Orbit.authenticatedUserId' => 1]);
    }

    public function testLastAdministratorUserCannotBeDeleted(): void
    {
        $this->delete('/users/delete/1');

        $this->assertRedirectContains('/users');
        $this->assertTrue($this->getTableLocator()->get('Users')->exists(['id' => 1]));
    }

    public function testLastAdministratorRoleCannotBeRevokedFromLegacyEndpoint(): void
    {
        $this->patch('/user-permissions/edit/1', ['role' => 'user']);

        $this->assertRedirectContains('/user-permissions');
        $permission = $this->getTableLocator()->get('UserPermissions')->get(1);
        $this->assertSame('admin', $permission->role);
    }
}
