<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * ProjectVersions Model
 *
 * @property \App\Model\Table\ProjectsTable&\Cake\ORM\Association\BelongsTo $Projects
 * @property \App\Model\Table\ActivitiesTable&\Cake\ORM\Association\HasMany $Activities
 * @property \App\Model\Table\MilestonesTable&\Cake\ORM\Association\HasMany $Milestones
 * @property \App\Model\Table\PublicationReportsTable&\Cake\ORM\Association\HasMany $PublicationReports
 * @method \App\Model\Entity\ProjectVersion newEmptyEntity()
 * @method \App\Model\Entity\ProjectVersion newEntity(array $data, array $options = [])
 * @method array<\App\Model\Entity\ProjectVersion> newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\ProjectVersion get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\ProjectVersion findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \App\Model\Entity\ProjectVersion patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\App\Model\Entity\ProjectVersion> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\ProjectVersion|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\ProjectVersion saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\App\Model\Entity\ProjectVersion>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\ProjectVersion>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\ProjectVersion>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\ProjectVersion> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\ProjectVersion>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\ProjectVersion>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\ProjectVersion>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\ProjectVersion> deleteManyOrFail(iterable $entities, array $options = [])
 */
class ProjectVersionsTable extends Table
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

        $this->setTable('project_versions');
        $this->setDisplayField('name');
        $this->setPrimaryKey('id');

        $this->belongsTo('Projects', [
            'foreignKey' => 'project_id',
            'joinType' => 'INNER',
        ]);
        $this->hasMany('Activities', [
            'foreignKey' => 'project_version_id',
        ]);
        $this->hasMany('Milestones', [
            'foreignKey' => 'project_version_id',
        ]);
        $this->hasMany('PublicationReports', [
            'foreignKey' => 'project_version_id',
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
            ->scalar('name')
            ->maxLength('name', 255)
            ->requirePresence('name', 'create')
            ->notEmptyString('name');

        $validator
            ->scalar('status')
            ->notEmptyString('status')
            ->inList('status', ['draft', 'published', 'archived']);

        $validator
            ->dateTime('published_at')
            ->allowEmptyDateTime('published_at');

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
        $rules->add($rules->existsIn(['project_id'], 'Projects'), ['errorField' => 'project_id']);

        return $rules;
    }
}
