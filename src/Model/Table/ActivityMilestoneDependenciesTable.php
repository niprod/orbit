<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * ActivityMilestoneDependencies Model
 *
 * @property \App\Model\Table\ActivitiesTable&\Cake\ORM\Association\BelongsTo $Activities
 * @property \App\Model\Table\ProjectsTable&\Cake\ORM\Association\BelongsTo $SourceProjects
 * @method \App\Model\Entity\ActivityMilestoneDependency newEmptyEntity()
 * @method \App\Model\Entity\ActivityMilestoneDependency newEntity(array $data, array $options = [])
 * @method array<\App\Model\Entity\ActivityMilestoneDependency> newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\ActivityMilestoneDependency get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\ActivityMilestoneDependency findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \App\Model\Entity\ActivityMilestoneDependency patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\App\Model\Entity\ActivityMilestoneDependency> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\ActivityMilestoneDependency|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\ActivityMilestoneDependency saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\App\Model\Entity\ActivityMilestoneDependency>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\ActivityMilestoneDependency>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\ActivityMilestoneDependency>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\ActivityMilestoneDependency> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\ActivityMilestoneDependency>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\ActivityMilestoneDependency>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\ActivityMilestoneDependency>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\ActivityMilestoneDependency> deleteManyOrFail(iterable $entities, array $options = [])
 */
class ActivityMilestoneDependenciesTable extends Table
{
    /**
     * Initialize method
     *
     * @param array<string, mixed> $config The configuration for the Table.
     * @return void
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('activity_milestone_dependencies');
        $this->setDisplayField('milestone_stable_key');
        $this->setPrimaryKey('id');

        $this->belongsTo('Activities', [
            'foreignKey' => 'activity_id',
            'joinType' => 'INNER',
        ]);
        $this->belongsTo('SourceProjects', [
            'foreignKey' => 'source_project_id',
            'className' => 'Projects',
            'joinType' => 'INNER',
        ]);
    }

    /**
     * Default validation rules.
     *
     * @param \Cake\Validation\Validator $validator Validator instance.
     * @return \Cake\Validation\Validator
     */
    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->notEmptyString('activity_id');

        $validator
            ->notEmptyString('source_project_id');

        $validator
            ->scalar('milestone_stable_key')
            ->maxLength('milestone_stable_key', 191)
            ->requirePresence('milestone_stable_key', 'create')
            ->notEmptyString('milestone_stable_key');

        $validator
            ->allowEmptyDateTime('created_at');

        $validator
            ->allowEmptyDateTime('updated_at');

        return $validator;
    }

    /**
     * Returns a rules checker object that will be used for validating
     * application integrity.
     *
     * @param \Cake\ORM\RulesChecker $rules The rules object to be modified.
     * @return \Cake\ORM\RulesChecker
     */
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->isUnique(['activity_id', 'source_project_id', 'milestone_stable_key']), ['errorField' => 'activity_id', 'message' => __('This combination of activity_id, source_project_id and milestone_stable_key already exists')]);
        $rules->add($rules->existsIn(['activity_id'], 'Activities'), ['errorField' => 'activity_id']);
        $rules->add($rules->existsIn(['source_project_id'], 'SourceProjects'), ['errorField' => 'source_project_id']);
        $rules->add(function ($entity) {
            if (empty($entity->activity_id) || empty($entity->source_project_id)) {
                return false;
            }

            $activity = $this->Activities->get((int)$entity->activity_id, contain: ['Projects', 'ProjectVersions']);
            $sourceProject = $this->SourceProjects->get((int)$entity->source_project_id);

            if ((int)$activity->project_id === (int)$sourceProject->id) {
                return false;
            }

            return $this->rootProjectId((int)$activity->project_id) === $this->rootProjectId((int)$sourceProject->id);
        }, 'sameHierarchy', [
            'errorField' => 'source_project_id',
            'message' => __('The source project must belong to the same hierarchy and be different from the target project.'),
        ]);
        $rules->add(function ($entity) {
            if (empty($entity->activity_id) || empty($entity->source_project_id) || empty($entity->milestone_stable_key)) {
                return false;
            }

            $sourceProjectId = (int)$entity->source_project_id;
            $milestoneKey = (string)$entity->milestone_stable_key;

            $publishedVersion = $this->getTableLocator()->get('ProjectVersions')->find()
                ->where(['project_id' => $sourceProjectId, 'status' => 'published'])
                ->orderBy(['published_at' => 'DESC', 'id' => 'DESC'])
                ->contain(['Milestones'])
                ->first();

            if ($publishedVersion === null) {
                return false;
            }

            foreach ($publishedVersion->milestones ?? [] as $milestone) {
                if ($milestone->stable_key === $milestoneKey && $milestone->visibility === 'public') {
                    return true;
                }
            }

            return false;
        }, 'publicMilestoneExists', [
            'errorField' => 'milestone_stable_key',
            'message' => __('The public milestone was not found in the currently published version.'),
        ]);
        $rules->add(function ($entity) {
            if (empty($entity->activity_id)) {
                return false;
            }

            $activity = $this->Activities->get((int)$entity->activity_id, contain: ['ProjectVersions']);
            $version = $activity->project_version;

            return $version !== null && $version->status === 'draft';
        }, 'draftActivityVersion', [
            'errorField' => 'activity_id',
            'message' => __('Milestone dependencies can only be changed in a draft version.'),
        ]);

        return $rules;
    }

    private function rootProjectId(int $projectId): int
    {
        $project = $this->SourceProjects->get($projectId);
        while ($project->parent_project_id !== null) {
            $project = $this->SourceProjects->get((int)$project->parent_project_id);
        }

        return (int)$project->id;
    }
}
