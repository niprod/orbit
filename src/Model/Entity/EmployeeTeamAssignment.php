<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * EmployeeTeamAssignment Entity
 *
 * @property int $id
 * @property int $employee_id
 * @property int $team_id
 * @property string $start_month
 * @property string|null $end_month
 * @property string $occupation_percent
 * @property \Cake\I18n\DateTime $created_at
 * @property \Cake\I18n\DateTime $updated_at
 *
 * @property \App\Model\Entity\Employee $employee
 * @property \App\Model\Entity\Team $team
 * @property \App\Model\Entity\EmployeeRoleAssignment[] $employee_role_assignments
 */
class EmployeeTeamAssignment extends Entity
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
        'employee_id' => true,
        'team_id' => true,
        'start_month' => true,
        'end_month' => true,
        'occupation_percent' => true,
        'created_at' => true,
        'updated_at' => true,
        'employee' => true,
        'team' => true,
        'employee_role_assignments' => true,
    ];
}
