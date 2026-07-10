<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * Activity Entity
 *
 * @property int $id
 * @property int $project_version_id
 * @property int $project_id
 * @property int|null $parent_activity_id
 * @property int|null $role_id
 * @property string $name
 * @property \Cake\I18n\Date|null $start_date
 * @property \Cake\I18n\Date|null $end_date
 * @property int $sort_order
 * @property \Cake\I18n\DateTime $created_at
 * @property \Cake\I18n\DateTime $updated_at
 *
 * @property \App\Model\Entity\ProjectVersion $project_version
 * @property \App\Model\Entity\Project $project
 * @property \App\Model\Entity\ParentActivity $parent_activity
 * @property \App\Model\Entity\Role $role
 * @property \App\Model\Entity\ActivityMilestoneDependency[] $activity_milestone_dependencies
 * @property \App\Model\Entity\ActivityRoleLoad[] $activity_role_loads
 * @property \App\Model\Entity\Milestone[] $milestones
 */
class Activity extends Entity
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
        'project_version_id' => true,
        'project_id' => true,
        'parent_activity_id' => true,
        'role_id' => true,
        'name' => true,
        'start_date' => true,
        'end_date' => true,
        'sort_order' => true,
        'created_at' => true,
        'updated_at' => true,
        'project_version' => true,
        'project' => true,
        'parent_activity' => true,
        'role' => true,
        'activity_milestone_dependencies' => true,
        'activity_role_loads' => true,
        'milestones' => true,
    ];
}
