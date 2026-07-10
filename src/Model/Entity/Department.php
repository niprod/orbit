<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * Department Entity
 *
 * @property int $id
 * @property string $name
 * @property string $code
 * @property int|null $responsible_user_id
 * @property \Cake\I18n\DateTime $created_at
 * @property \Cake\I18n\DateTime $updated_at
 *
 * @property \App\Model\Entity\User $responsible_user
 * @property \App\Model\Entity\Project[] $projects
 * @property \App\Model\Entity\Role[] $roles
 * @property \App\Model\Entity\Service[] $services
 * @property \App\Model\Entity\Team[] $teams
 * @property \App\Model\Entity\UserPermission[] $user_permissions
 */
class Department extends Entity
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
        'name' => true,
        'code' => true,
        'responsible_user_id' => true,
        'created_at' => true,
        'updated_at' => true,
        'responsible_user' => true,
        'projects' => true,
        'roles' => true,
        'services' => true,
        'teams' => true,
        'user_permissions' => true,
    ];
}
