<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * ActivityRoleLoad Entity
 *
 * @property int $id
 * @property int $activity_id
 * @property int $role_id
 * @property string $month_key
 * @property string $load_value
 * @property \Cake\I18n\DateTime $created_at
 * @property \Cake\I18n\DateTime $updated_at
 *
 * @property \App\Model\Entity\Activity $activity
 * @property \App\Model\Entity\Role $role
 */
class ActivityRoleLoad extends Entity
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
        'activity_id' => true,
        'role_id' => true,
        'month_key' => true,
        'load_value' => true,
        'created_at' => true,
        'updated_at' => true,
        'activity' => true,
        'role' => true,
    ];
}
