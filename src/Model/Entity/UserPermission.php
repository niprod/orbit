<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * UserPermission Entity
 *
 * @property int $id
 * @property int $user_id
 * @property string $role
 * @property string|null $scope_level
 * @property int|null $department_id
 * @property int|null $service_id
 * @property string|null $manager_visibility
 * @property \Cake\I18n\DateTime $created_at
 * @property \Cake\I18n\DateTime $updated_at
 *
 * @property \App\Model\Entity\User $user
 * @property \App\Model\Entity\Department $department
 * @property \App\Model\Entity\Service $service
 */
class UserPermission extends Entity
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
        'user_id' => true,
        'role' => true,
        'scope_level' => true,
        'department_id' => true,
        'service_id' => true,
        'manager_visibility' => true,
        'created_at' => true,
        'updated_at' => true,
        'user' => true,
        'department' => true,
        'service' => true,
    ];
}
