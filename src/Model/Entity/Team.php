<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * Team Entity
 *
 * @property int $id
 * @property int|null $department_id
 * @property int|null $service_id
 * @property string $name
 * @property \Cake\I18n\DateTime $created_at
 * @property \Cake\I18n\DateTime $updated_at
 *
 * @property \App\Model\Entity\Department $department
 * @property \App\Model\Entity\Service $service
 * @property \App\Model\Entity\Project[] $projects
 * @property \App\Model\Entity\EmployeeTeamAssignment[] $employee_team_assignments
 * @property \App\Model\Entity\UserTeamAssignment[] $user_team_assignments
 */
class Team extends Entity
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
        'service_id' => true,
        'name' => true,
        'created_at' => true,
        'updated_at' => true,
        'department' => true,
        'service' => true,
        'projects' => true,
        'employee_team_assignments' => true,
        'user_team_assignments' => true,
    ];
}
