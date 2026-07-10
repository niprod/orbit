<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * Milestones Model
 *
 * @property \App\Model\Table\ProjectsTable&\Cake\ORM\Association\BelongsTo $Projects
 * @property \App\Model\Table\ProjectVersionsTable&\Cake\ORM\Association\BelongsTo $ProjectVersions
 * @property \App\Model\Table\ActivitiesTable&\Cake\ORM\Association\BelongsTo $Activities
 * @property \App\Model\Table\MilestonesTable&\Cake\ORM\Association\BelongsTo $LinkedProgramMilestones
 * @method \App\Model\Entity\Milestone newEmptyEntity()
 * @method \App\Model\Entity\Milestone newEntity(array $data, array $options = [])
 * @method array<\App\Model\Entity\Milestone> newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\Milestone get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\Milestone findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \App\Model\Entity\Milestone patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\App\Model\Entity\Milestone> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\Milestone|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\Milestone saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\App\Model\Entity\Milestone>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Milestone>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Milestone>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Milestone> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Milestone>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Milestone>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Milestone>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Milestone> deleteManyOrFail(iterable $entities, array $options = [])
 */
class MilestonesTable extends Table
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

        $this->setTable('milestones');
        $this->setDisplayField('name');
        $this->setPrimaryKey('id');

        $this->belongsTo('Projects', [
            'foreignKey' => 'project_id',
            'joinType' => 'INNER',
        ]);
        $this->belongsTo('ProjectVersions', [
            'foreignKey' => 'project_version_id',
            'joinType' => 'INNER',
        ]);
        $this->belongsTo('Activities', [
            'foreignKey' => 'activity_id',
        ]);
        $this->belongsTo('LinkedProgramMilestones', [
            'foreignKey' => 'linked_program_milestone_id',
            'className' => 'Milestones',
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
            ->notEmptyString('project_id');

        $validator
            ->notEmptyString('project_version_id');

        $validator
            ->scalar('stable_key')
            ->maxLength('stable_key', 191)
            ->requirePresence('stable_key', 'create')
            ->notEmptyString('stable_key');

        $validator
            ->scalar('name')
            ->maxLength('name', 255)
            ->requirePresence('name', 'create')
            ->notEmptyString('name');

        $validator
            ->scalar('type')
            ->requirePresence('type', 'create')
            ->notEmptyString('type')
            ->inList('type', ['fixed_date', 'activity_end']);

        $validator
            ->scalar('visibility')
            ->notEmptyString('visibility')
            ->inList('visibility', ['private', 'public']);

        $validator
            ->date('fixed_date')
            ->allowEmptyDate('fixed_date');

        $validator
            ->allowEmptyString('activity_id');

        $validator
            ->allowEmptyString('linked_program_milestone_id');

        $validator->add('type', 'milestoneTypeFields', [
            'rule' => function (string $value, array $context): bool {
                $data = $context['data'];
                $fixedDate = $data['fixed_date'] ?? null;
                $activityId = $data['activity_id'] ?? null;

                if ($value === 'fixed_date') {
                    return !empty($fixedDate) && ($activityId === null || $activityId === '');
                }

                if ($value === 'activity_end') {
                    return !empty($activityId) && ($fixedDate === null || $fixedDate === '');
                }

                return false;
            },
            'message' => __('The selected milestone type does not match the provided fields.'),
        ]);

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
        $rules->add($rules->isUnique(['project_version_id', 'stable_key']), ['errorField' => 'project_version_id', 'message' => __('This combination of project_version_id and stable_key already exists')]);
        $rules->add($rules->existsIn(['project_id'], 'Projects'), ['errorField' => 'project_id']);
        $rules->add($rules->existsIn(['project_version_id'], 'ProjectVersions'), ['errorField' => 'project_version_id']);
        $rules->add($rules->existsIn(['activity_id'], 'Activities'), ['errorField' => 'activity_id']);
        $rules->add($rules->existsIn(['linked_program_milestone_id'], 'LinkedProgramMilestones'), ['errorField' => 'linked_program_milestone_id']);
        $rules->add(function ($entity) {
            if (empty($entity->project_version_id) || empty($entity->project_id)) {
                return false;
            }

            $version = $this->ProjectVersions->get((int)$entity->project_version_id);

            return $version->status === 'draft' && (int)$version->project_id === (int)$entity->project_id;
        }, 'draftProjectVersion', [
            'errorField' => 'project_version_id',
            'message' => __('Milestones can only be changed in a draft version of the matching project.'),
        ]);
        $rules->add(function ($entity) {
            if (empty($entity->activity_id)) {
                return true;
            }

            $activity = $this->Activities->get((int)$entity->activity_id);

            return (int)$activity->project_version_id === (int)$entity->project_version_id;
        }, 'sameVersionActivity', [
            'errorField' => 'activity_id',
            'message' => __('The milestone activity must belong to the same version.'),
        ]);

        return $rules;
    }
}
