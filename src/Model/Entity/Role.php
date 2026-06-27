<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * Role Entity
 *
 * @property int $id
 * @property int $department_id
 * @property string $name
 * @property \Cake\I18n\DateTime $created_at
 * @property \Cake\I18n\DateTime $updated_at
 *
 * @property \App\Model\Entity\Department $department
 * @property \App\Model\Entity\ActivityRoleLoad[] $activity_role_loads
 * @property \App\Model\Entity\EmployeeRoleAssignment[] $employee_role_assignments
 * @property \App\Model\Entity\UserRoleAssignment[] $user_role_assignments
 */
class Role extends Entity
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
        'department_id' => true,
        'name' => true,
        'created_at' => true,
        'updated_at' => true,
        'department' => true,
        'activity_role_loads' => true,
        'employee_role_assignments' => true,
        'user_role_assignments' => true,
    ];
}
