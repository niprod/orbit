<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * UserPermissions Model
 *
 * @property \App\Model\Table\UsersTable&\Cake\ORM\Association\BelongsTo $Users
 * @property \App\Model\Table\DepartmentsTable&\Cake\ORM\Association\BelongsTo $Departments
 * @property \App\Model\Table\ServicesTable&\Cake\ORM\Association\BelongsTo $Services
 * @method \App\Model\Entity\UserPermission newEmptyEntity()
 * @method \App\Model\Entity\UserPermission newEntity(array $data, array $options = [])
 * @method array<\App\Model\Entity\UserPermission> newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\UserPermission get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\UserPermission findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \App\Model\Entity\UserPermission patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\App\Model\Entity\UserPermission> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\UserPermission|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\UserPermission saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\App\Model\Entity\UserPermission>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\UserPermission>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\UserPermission>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\UserPermission> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\UserPermission>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\UserPermission>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\UserPermission>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\UserPermission> deleteManyOrFail(iterable $entities, array $options = [])
 */
class UserPermissionsTable extends Table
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

        $this->setTable('user_permissions');
        $this->setDisplayField('role');
        $this->setPrimaryKey('id');

        $this->belongsTo('Users', [
            'foreignKey' => 'user_id',
            'joinType' => 'INNER',
        ]);
        $this->belongsTo('Departments', [
            'foreignKey' => 'department_id',
        ]);
        $this->belongsTo('Services', [
            'foreignKey' => 'service_id',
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
            ->notEmptyString('user_id')
            ->add('user_id', 'unique', ['rule' => 'validateUnique', 'provider' => 'table']);

        $validator
            ->scalar('role')
            ->requirePresence('role', 'create')
            ->notEmptyString('role')
            ->inList('role', ['viewer_only', 'manager', 'admin']);

        $validator
            ->scalar('scope_level')
            ->allowEmptyString('scope_level')
            ->inList('scope_level', ['service', 'department', 'society']);

        $validator
            ->allowEmptyString('department_id');

        $validator
            ->allowEmptyString('service_id');

        $validator
            ->scalar('manager_visibility')
            ->allowEmptyString('manager_visibility')
            ->inList('manager_visibility', ['own_and_below', 'include_parent', 'global']);

        $validator->add('role', 'roleScope', [
            'rule' => function (string $value, array $context): bool {
                $data = $context['data'];
                $scopeLevel = $data['scope_level'] ?? null;
                $departmentId = $data['department_id'] ?? null;
                $serviceId = $data['service_id'] ?? null;
                $managerVisibility = $data['manager_visibility'] ?? null;

                if ($value === 'admin') {
                    return ($scopeLevel === null || $scopeLevel === '')
                        && empty($departmentId)
                        && empty($serviceId)
                        && ($managerVisibility === null || $managerVisibility === '');
                }

                if ($value === 'manager') {
                    if ($scopeLevel === null || $scopeLevel === '') {
                        return empty($departmentId) && empty($serviceId);
                    }

                    return match ($scopeLevel) {
                        'society' => empty($departmentId) && empty($serviceId),
                        'department' => !empty($departmentId) && empty($serviceId),
                        'service' => !empty($serviceId) && empty($departmentId),
                        default => false,
                    };
                }

                if ($value === 'viewer_only') {
                    if ($scopeLevel === null || $scopeLevel === '' || $managerVisibility !== null && $managerVisibility !== '') {
                        return empty($departmentId) && empty($serviceId);
                    }

                    return match ($scopeLevel) {
                        'society' => empty($departmentId) && empty($serviceId),
                        'department' => !empty($departmentId) && empty($serviceId),
                        'service' => !empty($serviceId) && empty($departmentId),
                        default => false,
                    };
                }

                return false;
            },
            'message' => __('The selected role and scope combination is invalid.'),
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
        $rules->add($rules->isUnique(['user_id']), ['errorField' => 'user_id']);
        $rules->add($rules->existsIn(['user_id'], 'Users'), ['errorField' => 'user_id']);
        $rules->add($rules->existsIn(['department_id'], 'Departments'), ['errorField' => 'department_id']);
        $rules->add($rules->existsIn(['service_id'], 'Services'), ['errorField' => 'service_id']);

        return $rules;
    }
}
