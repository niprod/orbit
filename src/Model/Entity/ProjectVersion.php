<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * ProjectVersion Entity
 *
 * @property int $id
 * @property int $project_id
 * @property string $name
 * @property string $status
 * @property \Cake\I18n\DateTime|null $published_at
 * @property \Cake\I18n\DateTime $created_at
 * @property \Cake\I18n\DateTime $updated_at
 *
 * @property \App\Model\Entity\Project $project
 * @property \App\Model\Entity\Activity[] $activities
 * @property \App\Model\Entity\Milestone[] $milestones
 * @property \App\Model\Entity\PublicationReport[] $publication_reports
 */
class ProjectVersion extends Entity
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
        'name' => true,
        'status' => true,
        'published_at' => true,
        'created_at' => true,
        'updated_at' => true,
        'project' => true,
        'activities' => true,
        'milestones' => true,
        'publication_reports' => true,
    ];
}
