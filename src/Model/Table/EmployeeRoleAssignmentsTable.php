<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * EmployeeRoleAssignments Model
 *
 * @property \App\Model\Table\EmployeeTeamAssignmentsTable&\Cake\ORM\Association\BelongsTo $EmployeeTeamAssignments
 * @property \App\Model\Table\RolesTable&\Cake\ORM\Association\BelongsTo $Roles
 * @method \App\Model\Entity\EmployeeRoleAssignment newEmptyEntity()
 * @method \App\Model\Entity\EmployeeRoleAssignment newEntity(array $data, array $options = [])
 * @method array<\App\Model\Entity\EmployeeRoleAssignment> newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\EmployeeRoleAssignment get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\EmployeeRoleAssignment findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \App\Model\Entity\EmployeeRoleAssignment patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\App\Model\Entity\EmployeeRoleAssignment> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\EmployeeRoleAssignment|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\EmployeeRoleAssignment saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\App\Model\Entity\EmployeeRoleAssignment>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\EmployeeRoleAssignment>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\EmployeeRoleAssignment>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\EmployeeRoleAssignment> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\EmployeeRoleAssignment>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\EmployeeRoleAssignment>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\EmployeeRoleAssignment>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\EmployeeRoleAssignment> deleteManyOrFail(iterable $entities, array $options = [])
 */
class EmployeeRoleAssignmentsTable extends Table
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

        $this->setTable('employee_role_assignments');
        $this->setDisplayField('id');
        $this->setPrimaryKey('id');

        $this->belongsTo('EmployeeTeamAssignments', [
            'foreignKey' => 'employee_team_assignment_id',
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
            ->notEmptyString('employee_team_assignment_id');

        $validator
            ->notEmptyString('role_id');

        $validator
            ->scalar('start_month')
            ->maxLength('start_month', 7)
            ->requirePresence('start_month', 'create')
            ->notEmptyString('start_month')
            ->add('start_month', 'format', [
                'rule' => ['custom', '/^\d{4}-\d{2}$/'],
                'message' => __('The month must use the YYYY-MM format.'),
            ]);

        $validator
            ->scalar('end_month')
            ->maxLength('end_month', 7)
            ->allowEmptyString('end_month')
            ->add('end_month', 'format', [
                'rule' => ['custom', '/^\d{4}-\d{2}$/'],
                'message' => __('The month must use the YYYY-MM format.'),
            ]);

        $validator->add('end_month', 'chronology', [
            'rule' => function ($value, array $context): bool {
                $startMonth = $context['data']['start_month'] ?? null;
                if ($value === null || $value === '' || $startMonth === null || $startMonth === '') {
                    return true;
                }

                return (string)$startMonth <= (string)$value;
            },
            'message' => __('The end month must be greater than or equal to the start month.'),
        ]);

        $validator
            ->decimal('allocation_percent')
            ->requirePresence('allocation_percent', 'create')
            ->notEmptyString('allocation_percent')
            ->add('allocation_percent', 'range', [
                'rule' => function ($value): bool {
                    return $value !== null && $value >= 0 && $value <= 100;
                },
                'message' => __('The allocation percent must be between 0 and 100.'),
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
        $rules->add($rules->isUnique(['employee_team_assignment_id', 'role_id', 'start_month']), ['errorField' => 'employee_team_assignment_id', 'message' => __('This combination of employee_team_assignment_id, role_id and start_month already exists')]);
        $rules->add($rules->existsIn(['employee_team_assignment_id'], 'EmployeeTeamAssignments'), ['errorField' => 'employee_team_assignment_id']);
        $rules->add($rules->existsIn(['role_id'], 'Roles'), ['errorField' => 'role_id']);

        return $rules;
    }
}
