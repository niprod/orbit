<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

class SessionControllerTest extends TestCase
{
    use IntegrationTestTrait;

    protected array $fixtures = [
        'app.Users',
        'app.UserPermissions',
        'app.Departments',
        'app.Services',
    ];

    public function testAnonymousVisitorIsRedirectedToLogin(): void
    {
        $this->get('/projects');

        $this->assertRedirectContains('/session/login');
    }

    public function testSwitchUser(): void
    {
        $this->enableCsrfToken();
        $this->session(['Orbit.authenticatedUserId' => 1]);

        $this->post('/session/switch-user', [
            'user_id' => 1,
            'return_url' => '/projects',
        ]);

        $this->assertRedirect('/projects');
    }
}
