<?php
declare(strict_types=1);

namespace App\Test\Fixture;

use Cake\Database\Schema\TableSchema;
use Cake\TestSuite\Fixture\TestFixture;

/**
 * EmployeeRoleAssignmentsFixture
 */
class EmployeeRoleAssignmentsFixture extends TestFixture
{
    public function init(): void
    {
        $this->table = 'employee_role_assignments';
        $this->_schema = (new TableSchema($this->table))
            ->addColumn('id', ['type' => 'biginteger', 'unsigned' => true, 'null' => false])
            ->addColumn('employee_team_assignment_id', ['type' => 'biginteger', 'unsigned' => true, 'null' => false])
            ->addColumn('role_id', ['type' => 'biginteger', 'unsigned' => true, 'null' => false])
            ->addColumn('start_month', ['type' => 'char', 'length' => 7, 'null' => false])
            ->addColumn('end_month', ['type' => 'char', 'length' => 7, 'null' => true])
            ->addColumn('allocation_percent', ['type' => 'decimal', 'length' => 5, 'precision' => 2, 'null' => false])
            ->addColumn('created_at', ['type' => 'datetime', 'null' => false])
            ->addColumn('updated_at', ['type' => 'datetime', 'null' => false])
            ->addConstraint('primary', ['type' => 'primary', 'columns' => ['id']])
            ->addConstraint('uq_employee_role_assignments_assignment_role_start', [
                'type' => 'unique',
                'columns' => ['employee_team_assignment_id', 'role_id', 'start_month'],
            ])
            ->addIndex('idx_employee_role_assignments_role_id', ['type' => 'index', 'columns' => ['role_id']])
            ->addIndex('idx_employee_role_assignments_assignment_period', ['type' => 'index', 'columns' => ['employee_team_assignment_id', 'start_month', 'end_month']]);
    }
}
