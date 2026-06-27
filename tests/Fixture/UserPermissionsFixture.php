<?php
declare(strict_types=1);

namespace App\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture;

/**
 * UserPermissionsFixture
 */
class UserPermissionsFixture extends TestFixture
{
    /**
     * Init method
     *
     * @return void
     */
    public function init(): void
    {
        $this->records = [
            [
                'id' => 1,
                'user_id' => 1,
                'role' => 'Lorem ipsum dolor sit amet',
                'scope_level' => 'Lorem ipsum dolor sit amet',
                'department_id' => 1,
                'service_id' => 1,
                'manager_visibility' => 'Lorem ipsum dolor sit amet',
                'created_at' => '2026-06-26 23:59:35',
                'updated_at' => '2026-06-26 23:59:35',
            ],
        ];
        parent::init();
    }
}
