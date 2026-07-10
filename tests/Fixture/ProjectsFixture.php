<?php
declare(strict_types=1);

namespace App\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture;

/**
 * ProjectsFixture
 */
class ProjectsFixture extends TestFixture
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
                'parent_project_id' => null,
                'organization_level' => 'society',
                'department_id' => null,
                'service_id' => null,
                'team_id' => null,
                'name' => 'Society Program',
                'code' => 'SOCIETY',
                'is_program' => 1,
                'has_level_skip' => 0,
                'status' => 'active',
                'created_at' => '2026-06-26 23:59:35',
                'updated_at' => '2026-06-26 23:59:35',
            ],
            [
                'id' => 2,
                'parent_project_id' => 1,
                'organization_level' => 'department',
                'department_id' => 1,
                'service_id' => null,
                'team_id' => null,
                'name' => 'Department Project',
                'code' => 'DEPT',
                'is_program' => 0,
                'has_level_skip' => 0,
                'status' => 'active',
                'created_at' => '2026-06-26 23:59:35',
                'updated_at' => '2026-06-26 23:59:35',
            ],
            [
                'id' => 3,
                'parent_project_id' => 2,
                'organization_level' => 'service',
                'department_id' => null,
                'service_id' => 1,
                'team_id' => null,
                'name' => 'Service Project',
                'code' => 'SERV',
                'is_program' => 0,
                'has_level_skip' => 0,
                'status' => 'active',
                'created_at' => '2026-06-26 23:59:35',
                'updated_at' => '2026-06-26 23:59:35',
            ],
            [
                'id' => 4,
                'parent_project_id' => 3,
                'organization_level' => 'team',
                'department_id' => null,
                'service_id' => null,
                'team_id' => 1,
                'name' => 'Team Project',
                'code' => 'TEAM',
                'is_program' => 0,
                'has_level_skip' => 0,
                'status' => 'active',
                'created_at' => '2026-06-26 23:59:35',
                'updated_at' => '2026-06-26 23:59:35',
            ],
        ];
        parent::init();
    }
}
