<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * PublicationReport Entity
 *
 * @property int $id
 * @property int $root_project_id
 * @property int $project_id
 * @property int $project_version_id
 * @property string $title
 * @property string|null $summary
 * @property string|null $comment
 * @property \Cake\I18n\DateTime $created_at
 * @property \Cake\I18n\DateTime $updated_at
 *
 * @property \App\Model\Entity\Project $root_project
 * @property \App\Model\Entity\Project $project
 * @property \App\Model\Entity\ProjectVersion $project_version
 * @property \App\Model\Entity\PublicationReportItem[] $publication_report_items
 */
class PublicationReport extends Entity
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
        'root_project_id' => true,
        'project_id' => true,
        'project_version_id' => true,
        'title' => true,
        'summary' => true,
        'comment' => true,
        'created_at' => true,
        'updated_at' => true,
        'root_project' => true,
        'project' => true,
        'project_version' => true,
        'publication_report_items' => true,
    ];
}
