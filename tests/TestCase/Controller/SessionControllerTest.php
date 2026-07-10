<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

class SessionControllerTest extends TestCase
{
    use IntegrationTestTrait;

    public function testSwitchUser(): void
    {
        $this->enableCsrfToken();

        $this->post('/session/switch-user', [
            'user_id' => 1,
            'return_url' => '/projects',
        ]);

        $this->assertRedirect('/projects');
    }
}
