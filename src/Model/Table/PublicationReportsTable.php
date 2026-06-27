<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * PublicationReports Model
 *
 * @property \App\Model\Table\ProjectsTable&\Cake\ORM\Association\BelongsTo $RootProjects
 * @property \App\Model\Table\ProjectsTable&\Cake\ORM\Association\BelongsTo $Projects
 * @property \App\Model\Table\ProjectVersionsTable&\Cake\ORM\Association\BelongsTo $ProjectVersions
 * @property \App\Model\Table\PublicationReportItemsTable&\Cake\ORM\Association\HasMany $PublicationReportItems
 * @method \App\Model\Entity\PublicationReport newEmptyEntity()
 * @method \App\Model\Entity\PublicationReport newEntity(array $data, array $options = [])
 * @method array<\App\Model\Entity\PublicationReport> newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\PublicationReport get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\PublicationReport findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \App\Model\Entity\PublicationReport patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\App\Model\Entity\PublicationReport> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\PublicationReport|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\PublicationReport saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\App\Model\Entity\PublicationReport>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\PublicationReport>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\PublicationReport>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\PublicationReport> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\PublicationReport>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\PublicationReport>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\PublicationReport>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\PublicationReport> deleteManyOrFail(iterable $entities, array $options = [])
 */
class PublicationReportsTable extends Table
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

        $this->setTable('publication_reports');
        $this->setDisplayField('title');
        $this->setPrimaryKey('id');

        $this->belongsTo('RootProjects', [
            'foreignKey' => 'root_project_id',
            'className' => 'Projects',
            'joinType' => 'INNER',
        ]);
        $this->belongsTo('Projects', [
            'foreignKey' => 'project_id',
            'joinType' => 'INNER',
        ]);
        $this->belongsTo('ProjectVersions', [
            'foreignKey' => 'project_version_id',
            'joinType' => 'INNER',
        ]);
        $this->hasMany('PublicationReportItems', [
            'foreignKey' => 'publication_report_id',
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
            ->notEmptyString('root_project_id');

        $validator
            ->notEmptyString('project_id');

        $validator
            ->notEmptyString('project_version_id');

        $validator
            ->scalar('title')
            ->maxLength('title', 255)
            ->requirePresence('title', 'create')
            ->notEmptyString('title');

        $validator
            ->scalar('summary')
            ->allowEmptyString('summary');

        $validator
            ->scalar('comment')
            ->allowEmptyString('comment');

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
        $rules->add($rules->existsIn(['root_project_id'], 'RootProjects'), ['errorField' => 'root_project_id']);
        $rules->add($rules->existsIn(['project_id'], 'Projects'), ['errorField' => 'project_id']);
        $rules->add($rules->existsIn(['project_version_id'], 'ProjectVersions'), ['errorField' => 'project_version_id']);

        return $rules;
    }
}
