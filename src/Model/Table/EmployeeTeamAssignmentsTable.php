<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * EmployeeTeamAssignments Model
 *
 * @property \App\Model\Table\EmployeesTable&\Cake\ORM\Association\BelongsTo $Employees
 * @property \App\Model\Table\TeamsTable&\Cake\ORM\Association\BelongsTo $Teams
 * @property \App\Model\Table\EmployeeRoleAssignmentsTable&\Cake\ORM\Association\HasMany $EmployeeRoleAssignments
 * @method \App\Model\Entity\EmployeeTeamAssignment newEmptyEntity()
 * @method \App\Model\Entity\EmployeeTeamAssignment newEntity(array $data, array $options = [])
 * @method array<\App\Model\Entity\EmployeeTeamAssignment> newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\EmployeeTeamAssignment get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\EmployeeTeamAssignment findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \App\Model\Entity\EmployeeTeamAssignment patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\App\Model\Entity\EmployeeTeamAssignment> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\EmployeeTeamAssignment|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\EmployeeTeamAssignment saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\App\Model\Entity\EmployeeTeamAssignment>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\EmployeeTeamAssignment>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\EmployeeTeamAssignment>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\EmployeeTeamAssignment> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\EmployeeTeamAssignment>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\EmployeeTeamAssignment>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\EmployeeTeamAssignment>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\EmployeeTeamAssignment> deleteManyOrFail(iterable $entities, array $options = [])
 */
class EmployeeTeamAssignmentsTable extends Table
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

        $this->setTable('employee_team_assignments');
        $this->setDisplayField('id');
        $this->setPrimaryKey('id');

        $this->belongsTo('Employees', [
            'foreignKey' => 'employee_id',
            'joinType' => 'INNER',
        ]);
        $this->belongsTo('Teams', [
            'foreignKey' => 'team_id',
            'joinType' => 'INNER',
        ]);
        $this->hasMany('EmployeeRoleAssignments', [
            'foreignKey' => 'employee_team_assignment_id',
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
            ->notEmptyString('employee_id');

        $validator
            ->notEmptyString('team_id');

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
            ->decimal('occupation_percent')
            ->requirePresence('occupation_percent', 'create')
            ->notEmptyString('occupation_percent')
            ->add('occupation_percent', 'range', [
                'rule' => function ($value): bool {
                    return $value !== null && $value >= 0 && $value <= 100;
                },
                'message' => __('The occupation percent must be between 0 and 100.'),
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
        $rules->add($rules->existsIn(['employee_id'], 'Employees'), ['errorField' => 'employee_id']);
        $rules->add($rules->existsIn(['team_id'], 'Teams'), ['errorField' => 'team_id']);

        return $rules;
    }
}
