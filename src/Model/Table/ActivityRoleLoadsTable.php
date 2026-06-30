<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * ActivityRoleLoads Model
 *
 * @property \App\Model\Table\ActivitiesTable&\Cake\ORM\Association\BelongsTo $Activities
 * @property \App\Model\Table\RolesTable&\Cake\ORM\Association\BelongsTo $Roles
 * @method \App\Model\Entity\ActivityRoleLoad newEmptyEntity()
 * @method \App\Model\Entity\ActivityRoleLoad newEntity(array $data, array $options = [])
 * @method array<\App\Model\Entity\ActivityRoleLoad> newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\ActivityRoleLoad get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\ActivityRoleLoad findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \App\Model\Entity\ActivityRoleLoad patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\App\Model\Entity\ActivityRoleLoad> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\ActivityRoleLoad|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\ActivityRoleLoad saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\App\Model\Entity\ActivityRoleLoad>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\ActivityRoleLoad>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\ActivityRoleLoad>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\ActivityRoleLoad> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\ActivityRoleLoad>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\ActivityRoleLoad>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\ActivityRoleLoad>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\ActivityRoleLoad> deleteManyOrFail(iterable $entities, array $options = [])
 */
class ActivityRoleLoadsTable extends Table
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

        $this->setTable('activity_role_loads');
        $this->setDisplayField('id');
        $this->setPrimaryKey('id');

        $this->belongsTo('Activities', [
            'foreignKey' => 'activity_id',
            'joinType' => 'INNER',
        ]);
        $this->belongsTo('Roles', [
            'foreignKey' => 'role_id',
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
            ->notEmptyString('role_id');

        $validator
            ->scalar('month_key')
            ->maxLength('month_key', 7)
            ->requirePresence('month_key', 'create')
            ->notEmptyString('month_key')
            ->add('month_key', 'format', [
                'rule' => ['custom', '/^\d{4}-\d{2}$/'],
                'message' => __('The month must use the YYYY-MM format.'),
            ]);

        $validator
            ->decimal('load_value')
            ->requirePresence('load_value', 'create')
            ->notEmptyString('load_value')
            ->add('load_value', 'nonNegative', [
                'rule' => ['comparison', '>=', 0],
                'message' => __('The load value must be positive.'),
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
        $rules->add($rules->isUnique(['activity_id', 'role_id', 'month_key']), ['errorField' => 'activity_id', 'message' => __('This combination of activity_id, role_id and month_key already exists')]);
        $rules->add($rules->existsIn(['activity_id'], 'Activities'), ['errorField' => 'activity_id']);
        $rules->add($rules->existsIn(['role_id'], 'Roles'), ['errorField' => 'role_id']);
        $rules->add(function ($entity) {
            if (!isset($entity->activity_id)) {
                return false;
            }

            $activity = $this->Activities->get((int)$entity->activity_id, contain: ['ChildActivities']);

            return $activity->child_activities === [];
        }, 'leafActivity', [
            'errorField' => 'activity_id',
            'message' => __('Role load entries are only allowed on leaf activities.'),
        ]);
        $rules->add(function ($entity) {
            if (empty($entity->activity_id) || empty($entity->role_id)) {
                return false;
            }

            $activity = $this->Activities->get((int)$entity->activity_id);

            return !empty($activity->role_id) && (int)$activity->role_id === (int)$entity->role_id;
        }, 'activityRoleMatchesLoad', [
            'errorField' => 'role_id',
            'message' => __('The load role must match the unique role carried by the activity.'),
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
            'message' => __('Role load entries can only be changed in a draft version.'),
        ]);

        return $rules;
    }
}
