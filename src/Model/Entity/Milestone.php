<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * Milestone Entity
 *
 * @property int $id
 * @property int $project_id
 * @property int $project_version_id
 * @property string $stable_key
 * @property string $name
 * @property string $type
 * @property string $visibility
 * @property \Cake\I18n\Date|null $fixed_date
 * @property int|null $activity_id
 * @property int|null $linked_program_milestone_id
 * @property \Cake\I18n\DateTime $created_at
 * @property \Cake\I18n\DateTime $updated_at
 *
 * @property \App\Model\Entity\Project $project
 * @property \App\Model\Entity\ProjectVersion $project_version
 * @property \App\Model\Entity\Activity $activity
 * @property \App\Model\Entity\LinkedProgramMilestone $linked_program_milestone
 */
class Milestone extends Entity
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
        'project_id' => true,
        'project_version_id' => true,
        'stable_key' => true,
        'name' => true,
        'type' => true,
        'visibility' => true,
        'fixed_date' => true,
        'activity_id' => true,
        'linked_program_milestone_id' => true,
        'created_at' => true,
        'updated_at' => true,
        'project' => true,
        'project_version' => true,
        'activity' => true,
        'linked_program_milestone' => true,
    ];
}
