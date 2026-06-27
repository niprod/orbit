<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * Service Entity
 *
 * @property int $id
 * @property int $department_id
 * @property string $name
 * @property int|null $responsible_user_id
 * @property \Cake\I18n\DateTime $created_at
 * @property \Cake\I18n\DateTime $updated_at
 *
 * @property \App\Model\Entity\Department $department
 * @property \App\Model\Entity\ResponsibleUser $responsible_user
 * @property \App\Model\Entity\Project[] $projects
 * @property \App\Model\Entity\Team[] $teams
 * @property \App\Model\Entity\UserPermission[] $user_permissions
 */
class Service extends Entity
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
        'responsible_user_id' => true,
        'created_at' => true,
        'updated_at' => true,
        'department' => true,
        'responsible_user' => true,
        'projects' => true,
        'teams' => true,
        'user_permissions' => true,
    ];
}
