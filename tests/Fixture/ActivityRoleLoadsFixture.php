<?php
declare(strict_types=1);

namespace App\Test\Fixture;

use Cake\Database\Schema\TableSchema;
use Cake\TestSuite\Fixture\TestFixture;

/**
 * ActivityRoleLoadsFixture
 */
class ActivityRoleLoadsFixture extends TestFixture
{
    /**
     * Init method
     *
     * @return void
     */
    public function init(): void
    {
        $this->table = 'activity_role_loads';
        $this->_schema = (new TableSchema($this->table))
            ->addColumn('id', ['type' => 'biginteger', 'unsigned' => true, 'null' => false])
            ->addColumn('activity_id', ['type' => 'biginteger', 'unsigned' => true, 'null' => false])
            ->addColumn('role_id', ['type' => 'biginteger', 'unsigned' => true, 'null' => false])
            ->addColumn('month_key', ['type' => 'char', 'length' => 7, 'null' => false])
            ->addColumn('load_value', ['type' => 'decimal', 'length' => 8, 'precision' => 2, 'null' => false])
            ->addColumn('created_at', ['type' => 'datetime', 'null' => false])
            ->addColumn('updated_at', ['type' => 'datetime', 'null' => false])
            ->addConstraint('primary', ['type' => 'primary', 'columns' => ['id']])
            ->addConstraint('uq_activity_role_loads_activity_role_month', [
                'type' => 'unique',
                'columns' => ['activity_id', 'role_id', 'month_key'],
            ])
            ->addIndex('idx_activity_role_loads_role_id', ['type' => 'index', 'columns' => ['role_id']]);
        $this->records = [
            [
                'id' => 1,
                'activity_id' => 1,
                'role_id' => 1,
                'month_key' => '2026-06',
                'load_value' => 1.5,
                'created_at' => '2026-06-26 23:59:35',
                'updated_at' => '2026-06-26 23:59:35',
            ],
        ];
    }
}
