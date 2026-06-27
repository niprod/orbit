<?php
declare(strict_types=1);

namespace App\Test\Fixture;

use Cake\Database\Schema\TableSchema;
use Cake\TestSuite\Fixture\TestFixture;

/**
 * EmployeesFixture
 */
class EmployeesFixture extends TestFixture
{
    public function init(): void
    {
        $this->table = 'employees';
        $this->_schema = (new TableSchema($this->table))
            ->addColumn('id', ['type' => 'biginteger', 'unsigned' => true, 'null' => false])
            ->addColumn('first_name', ['type' => 'string', 'length' => 120, 'null' => false])
            ->addColumn('last_name', ['type' => 'string', 'length' => 120, 'null' => false])
            ->addColumn('email', ['type' => 'string', 'length' => 190, 'null' => false])
            ->addColumn('start_date', ['type' => 'date', 'null' => true])
            ->addColumn('end_date', ['type' => 'date', 'null' => true])
            ->addColumn('created_at', ['type' => 'datetime', 'null' => false])
            ->addColumn('updated_at', ['type' => 'datetime', 'null' => false])
            ->addConstraint('primary', ['type' => 'primary', 'columns' => ['id']])
            ->addConstraint('uq_employees_email', ['type' => 'unique', 'columns' => ['email']]);
    }
}
