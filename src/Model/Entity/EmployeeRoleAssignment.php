<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * EmployeeRoleAssignment Entity
 *
 * @property int $id
 * @property int $employee_team_assignment_id
 * @property int $role_id
 * @property string $start_month
 * @property string|null $end_month
 * @property string $allocation_percent
 * @property \Cake\I18n\DateTime $created_at
 * @property \Cake\I18n\DateTime $updated_at
 *
 * @property \App\Model\Entity\EmployeeTeamAssignment $employee_team_assignment
 * @property \App\Model\Entity\Role $role
 */
class EmployeeRoleAssignment extends Entity
{
    /**
     * Fields that can be mass assigned using newEntity() or patchEntity().
     *
     * Note that when '*' is set to true, this allows all unspecified fields to
     * be mass assigned. For security purposes, it is advised to set '*' to false
     * (or remove it), and explicitly make individual fields accessible as needed.
     *
     * @var array<string, bool>
     */
    protected array $_accessible = [
        'employee_team_assignment_id' => true,
        'role_id' => true,
        'start_month' => true,
        'end_month' => true,
        'allocation_percent' => true,
        'created_at' => true,
        'updated_at' => true,
        'employee_team_assignment' => true,
        'role' => true,
    ];
}
