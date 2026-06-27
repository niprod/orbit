<?php
declare(strict_types=1);

namespace App\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture;

/**
 * ActivitiesFixture
 */
class ActivitiesFixture extends TestFixture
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
                'project_version_id' => 1,
                'project_id' => 1,
                'parent_activity_id' => 1,
                'name' => 'Lorem ipsum dolor sit amet',
                'start_date' => '2026-06-26',
                'end_date' => '2026-06-26',
                'sort_order' => 1,
                'created_at' => '2026-06-26 23:59:35',
                'updated_at' => '2026-06-26 23:59:35',
            ],
        ];
        parent::init();
    }
}
