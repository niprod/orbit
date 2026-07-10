<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * UserTeamAssignment Entity
 *
 * @property int $id
 * @property int $user_id
 * @property int $team_id
 * @property string $start_month
 * @property string|null $end_month
 * @property string $occupation_percent
 * @property \Cake\I18n\DateTime $created_at
 * @property \Cake\I18n\DateTime $updated_at
 *
 * @property \App\Model\Entity\User $user
 * @property \App\Model\Entity\Team $team
 * @property \App\Model\Entity\UserRoleAssignment[] $user_role_assignments
 */
class UserTeamAssignment extends Entity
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
        'team_id' => true,
        'start_month' => true,
        'end_month' => true,
        'occupation_percent' => true,
        'created_at' => true,
        'updated_at' => true,
        'user' => true,
        'team' => true,
        'user_role_assignments' => true,
    ];
}
