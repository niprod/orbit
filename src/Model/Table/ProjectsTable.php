<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\Datasource\EntityInterface;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * Projects Model
 *
 * @property \App\Model\Table\ProjectsTable&\Cake\ORM\Association\BelongsTo $ParentProjects
 * @property \App\Model\Table\DepartmentsTable&\Cake\ORM\Association\BelongsTo $Departments
 * @property \App\Model\Table\ServicesTable&\Cake\ORM\Association\BelongsTo $Services
 * @property \App\Model\Table\TeamsTable&\Cake\ORM\Association\BelongsTo $Teams
 * @property \App\Model\Table\ActivitiesTable&\Cake\ORM\Association\HasMany $Activities
 * @property \App\Model\Table\MilestonesTable&\Cake\ORM\Association\HasMany $Milestones
 * @property \App\Model\Table\ProjectVersionsTable&\Cake\ORM\Association\HasMany $ProjectVersions
 * @property \App\Model\Table\PublicationReportsTable&\Cake\ORM\Association\HasMany $PublicationReports
 * @method \App\Model\Entity\Project newEmptyEntity()
 * @method \App\Model\Entity\Project newEntity(array $data, array $options = [])
 * @method array<\App\Model\Entity\Project> newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\Project get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\Project findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \App\Model\Entity\Project patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\App\Model\Entity\Project> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\Project|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\Project saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\App\Model\Entity\Project>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Project>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Project>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Project> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Project>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Project>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Project>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Project> deleteManyOrFail(iterable $entities, array $options = [])
 */
class ProjectsTable extends Table
{
    private const ORGANIZATION_LEVEL_RANKS = [
        'society' => 1,
        'department' => 2,
        'service' => 3,
        'team' => 4,
    ];

    /**
     * Initialize method
     *
     * @param array<string, mixed> $config The configuration for the Table.
     * @return void
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('projects');
        $this->setDisplayField('name');
        $this->setPrimaryKey('id');

        $this->belongsTo('ParentProjects', [
            'foreignKey' => 'parent_project_id',
            'className' => 'Projects',
        ]);
        $this->belongsTo('Departments', [
            'foreignKey' => 'department_id',
        ]);
        $this->belongsTo('Services', [
            'foreignKey' => 'service_id',
        ]);
        $this->belongsTo('Teams', [
            'foreignKey' => 'team_id',
        ]);
        $this->hasMany('Activities', [
            'foreignKey' => 'project_id',
        ]);
        $this->hasMany('Milestones', [
            'foreignKey' => 'project_id',
        ]);
        $this->hasMany('ProjectVersions', [
            'foreignKey' => 'project_id',
        ]);
        $this->hasMany('PublicationReports', [
            'foreignKey' => 'project_id',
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
            ->allowEmptyString('parent_project_id');

        $validator
            ->scalar('organization_level')
            ->requirePresence('organization_level', 'create')
            ->notEmptyString('organization_level')
            ->inList('organization_level', ['team', 'service', 'department', 'society']);

        $validator
            ->allowEmptyString('department_id');

        $validator
            ->allowEmptyString('service_id');

        $validator
            ->allowEmptyString('team_id');

        $validator
            ->scalar('name')
            ->maxLength('name', 255)
            ->requirePresence('name', 'create')
            ->notEmptyString('name');

        $validator
            ->scalar('code')
            ->maxLength('code', 100)
            ->requirePresence('code', 'create')
            ->notEmptyString('code')
            ->add('code', 'unique', ['rule' => 'validateUnique', 'provider' => 'table']);

        $validator
            ->scalar('description')
            ->allowEmptyString('description');

        $validator
            ->boolean('is_program')
            ->notEmptyString('is_program');

        $validator
            ->boolean('has_level_skip')
            ->notEmptyString('has_level_skip');

        $validator
            ->scalar('status')
            ->notEmptyString('status')
            ->inList('status', ['active', 'archived', 'cancelled']);

        $validator->add('organization_level', 'scope', [
            'rule' => function (string $value, array $context): bool {
                $data = $context['data'];
                $departmentId = $data['department_id'] ?? null;
                $serviceId = $data['service_id'] ?? null;
                $teamId = $data['team_id'] ?? null;
                $isProgram = !empty($data['is_program']);

                return match ($value) {
                    'society' => $isProgram && empty($departmentId) && empty($serviceId) && empty($teamId),
                    'department' => !empty($departmentId) && empty($serviceId) && empty($teamId),
                    'service' => !empty($serviceId) && empty($departmentId) && empty($teamId),
                    'team' => !empty($teamId) && empty($departmentId) && empty($serviceId),
                    default => false,
                };
            },
            'message' => __('The selected organization scope is invalid.'),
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
        $rules->add($rules->isUnique(['code']), ['errorField' => 'code']);
        $rules->add($rules->existsIn(['parent_project_id'], 'ParentProjects'), ['errorField' => 'parent_project_id']);
        $rules->add($rules->existsIn(['department_id'], 'Departments'), ['errorField' => 'department_id']);
        $rules->add($rules->existsIn(['service_id'], 'Services'), ['errorField' => 'service_id']);
        $rules->add($rules->existsIn(['team_id'], 'Teams'), ['errorField' => 'team_id']);
        $rules->add(
            fn (EntityInterface $entity, array $options): bool => $this->isOrganizationLevelUnchanged($entity, $options),
            'organizationLevelUnchanged',
            [
                'errorField' => 'organization_level',
                'message' => __('The organization level cannot be changed after creation.'),
            ]
        );
        $rules->add(
            fn (EntityInterface $entity, array $options): bool => $this->hasValidParentHierarchy($entity),
            'parentHierarchy',
            [
                'errorField' => 'parent_project_id',
                'message' => __('The parent project must be higher in the organization hierarchy.'),
            ]
        );
        $rules->add(
            fn (EntityInterface $entity, array $options): bool => $this->hasConfirmedLevelSkip($entity),
            'levelSkipConfirmation',
            [
                'errorField' => 'has_level_skip',
                'message' => __('Confirm the level skip before attaching this project to a non-adjacent parent.'),
            ]
        );
        $rules->add(
            fn (EntityInterface $entity, array $options): bool => $this->hasAcyclicParentHierarchy($entity),
            'parentCycle',
            [
                'errorField' => 'parent_project_id',
                'message' => __('The parent project cannot be the project itself or one of its descendants.'),
            ]
        );

        return $rules;
    }

    /** @param array<string, mixed> $options */
    private function isOrganizationLevelUnchanged(EntityInterface $entity, array $options): bool
    {
        if ($entity->isNew() || !$entity->isDirty('organization_level') || !empty($options['allowOrganizationLevelChange'])) {
            return true;
        }

        return $entity->getOriginal('organization_level') === $entity->get('organization_level');
    }

    private function hasValidParentHierarchy(EntityInterface $entity): bool
    {
        $parentProjectId = $entity->get('parent_project_id');
        if ($parentProjectId === null || $parentProjectId === '') {
            return true;
        }

        $parentLevel = $this->findProjectLevel((int)$parentProjectId);
        $childLevel = (string)$entity->get('organization_level');
        if ($parentLevel === null || !isset(self::ORGANIZATION_LEVEL_RANKS[$childLevel])) {
            return true;
        }

        return self::ORGANIZATION_LEVEL_RANKS[$parentLevel] < self::ORGANIZATION_LEVEL_RANKS[$childLevel];
    }

    private function hasConfirmedLevelSkip(EntityInterface $entity): bool
    {
        $parentProjectId = $entity->get('parent_project_id');
        if ($parentProjectId === null || $parentProjectId === '') {
            return true;
        }

        $parentLevel = $this->findProjectLevel((int)$parentProjectId);
        $childLevel = (string)$entity->get('organization_level');
        if ($parentLevel === null || !isset(self::ORGANIZATION_LEVEL_RANKS[$childLevel])) {
            return true;
        }

        $levelDistance = self::ORGANIZATION_LEVEL_RANKS[$childLevel] - self::ORGANIZATION_LEVEL_RANKS[$parentLevel];
        if ($levelDistance <= 1) {
            return true;
        }

        return (bool)$entity->get('has_level_skip');
    }

    private function hasAcyclicParentHierarchy(EntityInterface $entity): bool
    {
        $parentProjectId = $entity->get('parent_project_id');
        $projectId = $entity->get('id');
        if ($projectId === null || $parentProjectId === null || $parentProjectId === '') {
            return true;
        }

        $projectId = (int)$projectId;
        $currentParentId = (int)$parentProjectId;
        $visitedProjectIds = [];

        while ($currentParentId > 0) {
            if ($currentParentId === $projectId || isset($visitedProjectIds[$currentParentId])) {
                return false;
            }

            $visitedProjectIds[$currentParentId] = true;
            $parent = $this->find()
                ->select(['id', 'parent_project_id'])
                ->where(['id' => $currentParentId])
                ->first();
            if ($parent === null || $parent->parent_project_id === null) {
                return true;
            }

            $currentParentId = (int)$parent->parent_project_id;
        }

        return true;
    }

    private function findProjectLevel(int $projectId): ?string
    {
        $project = $this->find()
            ->select(['id', 'organization_level'])
            ->where(['id' => $projectId])
            ->first();

        if ($project === null) {
            return null;
        }

        $level = (string)$project->organization_level;

        return isset(self::ORGANIZATION_LEVEL_RANKS[$level]) ? $level : null;
    }
}
