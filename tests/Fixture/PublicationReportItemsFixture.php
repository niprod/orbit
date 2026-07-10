<?php
declare(strict_types=1);

namespace App\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture;

/**
 * PublicationReportItemsFixture
 */
class PublicationReportItemsFixture extends TestFixture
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
                'publication_report_id' => 1,
                'type' => 'Lorem ipsum dolor sit amet',
                'severity' => 'Lorem ipsum dolor sit amet',
                'message' => 'Lorem ipsum dolor sit amet, aliquet feugiat. Convallis morbi fringilla gravida, phasellus feugiat dapibus velit nunc, pulvinar eget sollicitudin venenatis cum nullam, vivamus ut a sed, mollitia lectus. Nulla vestibulum massa neque ut et, id hendrerit sit, feugiat in taciti enim proin nibh, tempor dignissim, rhoncus duis vestibulum nunc mattis convallis.',
                'related_project_id' => 1,
                'related_activity_id' => 1,
                'related_milestone_stable_key' => 'Lorem ipsum dolor sit amet',
                'created_at' => '2026-06-26 23:59:35',
            ],
        ];
        parent::init();
    }
}
