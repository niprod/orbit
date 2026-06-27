<?php
declare(strict_types=1);

namespace App\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture;

/**
 * ProjectVersionsFixture
 */
class ProjectVersionsFixture extends TestFixture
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
                'project_id' => 1,
                'name' => 'Lorem ipsum dolor sit amet',
                'status' => 'Lorem ipsum dolor sit amet',
                'published_at' => '2026-06-26 23:59:35',
                'created_at' => '2026-06-26 23:59:35',
                'updated_at' => '2026-06-26 23:59:35',
            ],
        ];
        parent::init();
    }
}
