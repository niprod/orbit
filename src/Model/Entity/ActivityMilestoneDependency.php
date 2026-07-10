<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * ActivityMilestoneDependency Entity
 *
 * @property int $id
 * @property int $activity_id
 * @property int $source_project_id
 * @property string $milestone_stable_key
 * @property \Cake\I18n\DateTime $created_at
 * @property \Cake\I18n\DateTime $updated_at
 *
 * @property \App\Model\Entity\Activity $activity
 * @property \App\Model\Entity\SourceProject $source_project
 */
class ActivityMilestoneDependency extends Entity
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
        'source_project_id' => true,
        'milestone_stable_key' => true,
        'created_at' => true,
        'updated_at' => true,
        'activity' => true,
        'source_project' => true,
    ];
}
