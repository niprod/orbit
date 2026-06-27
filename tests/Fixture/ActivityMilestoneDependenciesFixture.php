<?php
declare(strict_types=1);

namespace App\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture;

/**
 * ActivityMilestoneDependenciesFixture
 */
class ActivityMilestoneDependenciesFixture extends TestFixture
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
                'activity_id' => 1,
                'source_project_id' => 1,
                'milestone_stable_key' => 'Lorem ipsum dolor sit amet',
                'created_at' => '2026-06-26 23:59:35',
                'updated_at' => '2026-06-26 23:59:35',
            ],
        ];
        parent::init();
    }
}
