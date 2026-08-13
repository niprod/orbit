<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * Project Entity
 *
 * @property int $id
 * @property int|null $parent_project_id
 * @property string $organization_level
 * @property int|null $department_id
 * @property int|null $service_id
 * @property int|null $team_id
 * @property string $name
 * @property string $code
 * @property string|null $description
 * @property bool $is_program
 * @property bool $has_level_skip
 * @property string $status
 * @property \Cake\I18n\DateTime $created_at
 * @property \Cake\I18n\DateTime $updated_at
 * @property \Cake\I18n\DateTime|null $deleted_at
 * @property int|null $deleted_by_user_id
 *
 * @property \App\Model\Entity\ParentProject $parent_project
 * @property \App\Model\Entity\Department $department
 * @property \App\Model\Entity\Service $service
 * @property \App\Model\Entity\Team $team
 * @property \App\Model\Entity\Activity[] $activities
 * @property \App\Model\Entity\Milestone[] $milestones
 * @property \App\Model\Entity\ProjectVersion[] $project_versions
 * @property \App\Model\Entity\PublicationReport[] $publication_reports
 */
class Project extends Entity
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
        'parent_project_id' => true,
        'organization_level' => true,
        'department_id' => true,
        'service_id' => true,
        'team_id' => true,
        'name' => true,
        'code' => true,
        'description' => true,
        'is_program' => true,
        'has_level_skip' => true,
        'status' => true,
        'created_at' => true,
        'updated_at' => true,
        'deleted_at' => true,
        'deleted_by_user_id' => true,
        'parent_project' => true,
        'department' => true,
        'service' => true,
        'team' => true,
        'activities' => true,
        'milestones' => true,
        'project_versions' => true,
        'publication_reports' => true,
    ];
}
