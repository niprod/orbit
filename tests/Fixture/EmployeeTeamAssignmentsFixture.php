<?php
declare(strict_types=1);

namespace App\Test\Fixture;

use Cake\Database\Schema\TableSchema;
use Cake\TestSuite\Fixture\TestFixture;

/**
 * EmployeeTeamAssignmentsFixture
 */
class EmployeeTeamAssignmentsFixture extends TestFixture
{
    public function init(): void
    {
        $this->table = 'employee_team_assignments';
        $this->_schema = (new TableSchema($this->table))
            ->addColumn('id', ['type' => 'biginteger', 'unsigned' => true, 'null' => false])
            ->addColumn('employee_id', ['type' => 'biginteger', 'unsigned' => true, 'null' => false])
            ->addColumn('team_id', ['type' => 'biginteger', 'unsigned' => true, 'null' => false])
            ->addColumn('start_month', ['type' => 'char', 'length' => 7, 'null' => false])
            ->addColumn('end_month', ['type' => 'char', 'length' => 7, 'null' => true])
            ->addColumn('occupation_percent', ['type' => 'decimal', 'length' => 5, 'precision' => 2, 'null' => false])
            ->addColumn('created_at', ['type' => 'datetime', 'null' => false])
            ->addColumn('updated_at', ['type' => 'datetime', 'null' => false])
            ->addConstraint('primary', ['type' => 'primary', 'columns' => ['id']])
            ->addIndex('idx_employee_team_assignments_employee_period', ['type' => 'index', 'columns' => ['employee_id', 'start_month', 'end_month']])
            ->addIndex('idx_employee_team_assignments_team_period', ['type' => 'index', 'columns' => ['team_id', 'start_month', 'end_month']]);
    }
}
