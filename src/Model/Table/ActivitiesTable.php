<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * Activities Model
 *
 * @property \App\Model\Table\ProjectVersionsTable&\Cake\ORM\Association\BelongsTo $ProjectVersions
 * @property \App\Model\Table\ProjectsTable&\Cake\ORM\Association\BelongsTo $Projects
 * @property \App\Model\Table\ActivitiesTable&\Cake\ORM\Association\BelongsTo $ParentActivities
 * @property \App\Model\Table\RolesTable&\Cake\ORM\Association\BelongsTo $Roles
 * @property \App\Model\Table\ActivityMilestoneDependenciesTable&\Cake\ORM\Association\HasMany $ActivityMilestoneDependencies
 * @property \App\Model\Table\ActivityRoleLoadsTable&\Cake\ORM\Association\HasMany $ActivityRoleLoads
 * @property \App\Model\Table\MilestonesTable&\Cake\ORM\Association\HasMany $Milestones
 * @method \App\Model\Entity\Activity newEmptyEntity()
 * @method \App\Model\Entity\Activity newEntity(array $data, array $options = [])
 * @method array<\App\Model\Entity\Activity> newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\Activity get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\Activity findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \App\Model\Entity\Activity patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\App\Model\Entity\Activity> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\Activity|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\Activity saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\App\Model\Entity\Activity>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Activity>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Activity>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Activity> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Activity>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Activity>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Activity>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Activity> deleteManyOrFail(iterable $entities, array $options = [])
 */
class ActivitiesTable extends Table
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

        $this->setTable('activities');
        $this->setDisplayField('name');
        $this->setPrimaryKey('id');

        $this->belongsTo('ProjectVersions', [
            'foreignKey' => 'project_version_id',
            'joinType' => 'INNER',
        ]);
        $this->belongsTo('Projects', [
            'foreignKey' => 'project_id',
            'joinType' => 'INNER',
        ]);
        $this->belongsTo('ParentActivities', [
            'foreignKey' => 'parent_activity_id',
            'className' => 'Activities',
        ]);
        $this->belongsTo('Roles', [
            'foreignKey' => 'role_id',
        ]);
        $this->hasMany('ChildActivities', [
            'foreignKey' => 'parent_activity_id',
            'className' => 'Activities',
        ]);
        $this->hasMany('ActivityMilestoneDependencies', [
            'foreignKey' => 'activity_id',
        ]);
        $this->hasMany('ActivityRoleLoads', [
            'foreignKey' => 'activity_id',
        ]);
        $this->hasMany('Milestones', [
            'foreignKey' => 'activity_id',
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
            ->notEmptyString('project_version_id');

        $validator
            ->notEmptyString('project_id');

        $validator
            ->allowEmptyString('parent_activity_id');

        $validator
            ->allowEmptyString('role_id');

        $validator
            ->scalar('name')
            ->maxLength('name', 255)
            ->requirePresence('name', 'create')
            ->notEmptyString('name');

        $validator
            ->date('start_date')
            ->allowEmptyDate('start_date');

        $validator
            ->date('end_date')
            ->allowEmptyDate('end_date');

        $validator->add('end_date', 'afterStartDate', [
            'rule' => function ($value, array $context): bool {
                $startDate = $context['data']['start_date'] ?? null;
                if ($startDate === null || $startDate === '' || $value === null || $value === '') {
                    return true;
                }

                return (string)$startDate <= (string)$value;
            },
            'message' => __('The end date must be greater than or equal to the start date.'),
        ]);

        $validator
            ->nonNegativeInteger('sort_order')
            ->notEmptyString('sort_order');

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
        $rules->add($rules->existsIn(['project_version_id'], 'ProjectVersions'), ['errorField' => 'project_version_id']);
        $rules->add($rules->existsIn(['project_id'], 'Projects'), ['errorField' => 'project_id']);
        $rules->add($rules->existsIn(['parent_activity_id'], 'ParentActivities'), ['errorField' => 'parent_activity_id']);
        $rules->add($rules->existsIn(['role_id'], 'Roles'), ['errorField' => 'role_id']);
        $rules->add(function ($entity) {
            if (empty($entity->project_version_id) || empty($entity->project_id)) {
                return false;
            }

            $version = $this->ProjectVersions->get((int)$entity->project_version_id);

            return $version->status === 'draft' && (int)$version->project_id === (int)$entity->project_id;
        }, 'draftProjectVersion', [
            'errorField' => 'project_version_id',
            'message' => __('Activities can only be changed in a draft version of the matching project.'),
        ]);
        $rules->add(function ($entity) {
            if (empty($entity->parent_activity_id)) {
                return true;
            }

            $parent = $this->ParentActivities->get((int)$entity->parent_activity_id, contain: ['ActivityRoleLoads']);

            return (int)$parent->project_version_id === (int)$entity->project_version_id
                && empty($parent->role_id)
                && ($parent->activity_role_loads ?? []) === [];
        }, 'sameVersionParent', [
            'errorField' => 'parent_activity_id',
            'message' => __('The parent activity must belong to the same version and must not carry a role or loads.'),
        ]);
        $rules->add(function ($entity) {
            if (empty($entity->id) || empty($entity->role_id)) {
                return true;
            }

            return !$this->ChildActivities->exists(['parent_activity_id' => (int)$entity->id]);
        }, 'parentActivityHasNoRole', [
            'errorField' => 'role_id',
            'message' => __('Parent activities are calculated summaries and cannot carry a role.'),
        ]);

        return $rules;
    }
}
