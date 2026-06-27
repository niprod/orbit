<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * PublicationReportItem Entity
 *
 * @property int $id
 * @property int $publication_report_id
 * @property string $type
 * @property string $severity
 * @property string $message
 * @property int|null $related_project_id
 * @property int|null $related_activity_id
 * @property string|null $related_milestone_stable_key
 * @property \Cake\I18n\DateTime $created_at
 *
 * @property \App\Model\Entity\PublicationReport $publication_report
 */
class PublicationReportItem extends Entity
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
        'publication_report_id' => true,
        'type' => true,
        'severity' => true,
        'message' => true,
        'related_project_id' => true,
        'related_activity_id' => true,
        'related_milestone_stable_key' => true,
        'created_at' => true,
        'publication_report' => true,
    ];
}
