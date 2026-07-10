<?php
declare(strict_types=1);

namespace App\Test\Fixture;

use Cake\Database\Schema\TableSchema;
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
        $this->table = 'activities';
        $this->_schema = (new TableSchema($this->table))
            ->addColumn('id', ['type' => 'biginteger', 'unsigned' => true, 'null' => false])
            ->addColumn('project_version_id', ['type' => 'biginteger', 'unsigned' => true, 'null' => false])
            ->addColumn('project_id', ['type' => 'biginteger', 'unsigned' => true, 'null' => false])
            ->addColumn('parent_activity_id', ['type' => 'biginteger', 'unsigned' => true, 'null' => true])
            ->addColumn('role_id', ['type' => 'biginteger', 'unsigned' => true, 'null' => true])
            ->addColumn('name', ['type' => 'string', 'length' => 255, 'null' => false])
            ->addColumn('start_date', ['type' => 'date', 'null' => true])
            ->addColumn('end_date', ['type' => 'date', 'null' => true])
            ->addColumn('sort_order', ['type' => 'integer', 'unsigned' => true, 'null' => false, 'default' => 0])
            ->addColumn('created_at', ['type' => 'datetime', 'null' => false])
            ->addColumn('updated_at', ['type' => 'datetime', 'null' => false])
            ->addConstraint('primary', ['type' => 'primary', 'columns' => ['id']])
            ->addIndex('idx_activities_project_version_id', ['type' => 'index', 'columns' => ['project_version_id']])
            ->addIndex('idx_activities_project_id', ['type' => 'index', 'columns' => ['project_id']])
            ->addIndex('idx_activities_parent_activity_id', ['type' => 'index', 'columns' => ['parent_activity_id']])
            ->addIndex('idx_activities_role_id', ['type' => 'index', 'columns' => ['role_id']]);
        $this->records = [
            [
                'id' => 1,
                'project_version_id' => 1,
                'project_id' => 1,
                'parent_activity_id' => null,
                'role_id' => 1,
                'name' => 'Lorem ipsum dolor sit amet',
                'start_date' => '2026-06-26',
                'end_date' => '2026-06-26',
                'sort_order' => 1,
                'created_at' => '2026-06-26 23:59:35',
                'updated_at' => '2026-06-26 23:59:35',
            ],
        ];
    }
}
