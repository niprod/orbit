<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * PublicationReportItems Model
 *
 * @property \App\Model\Table\PublicationReportsTable&\Cake\ORM\Association\BelongsTo $PublicationReports
 * @method \App\Model\Entity\PublicationReportItem newEmptyEntity()
 * @method \App\Model\Entity\PublicationReportItem newEntity(array $data, array $options = [])
 * @method array<\App\Model\Entity\PublicationReportItem> newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\PublicationReportItem get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\PublicationReportItem findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \App\Model\Entity\PublicationReportItem patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\App\Model\Entity\PublicationReportItem> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\PublicationReportItem|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\PublicationReportItem saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\App\Model\Entity\PublicationReportItem>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\PublicationReportItem>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\PublicationReportItem>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\PublicationReportItem> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\PublicationReportItem>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\PublicationReportItem>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\PublicationReportItem>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\PublicationReportItem> deleteManyOrFail(iterable $entities, array $options = [])
 */
class PublicationReportItemsTable extends Table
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

        $this->setTable('publication_report_items');
        $this->setDisplayField('type');
        $this->setPrimaryKey('id');

        $this->belongsTo('PublicationReports', [
            'foreignKey' => 'publication_report_id',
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
            ->notEmptyString('publication_report_id');

        $validator
            ->scalar('type')
            ->requirePresence('type', 'create')
            ->notEmptyString('type');

        $validator
            ->scalar('severity')
            ->requirePresence('severity', 'create')
            ->notEmptyString('severity');

        $validator
            ->scalar('message')
            ->requirePresence('message', 'create')
            ->notEmptyString('message');

        $validator
            ->allowEmptyString('related_project_id');

        $validator
            ->allowEmptyString('related_activity_id');

        $validator
            ->scalar('related_milestone_stable_key')
            ->maxLength('related_milestone_stable_key', 191)
            ->allowEmptyString('related_milestone_stable_key');

        $validator
            ->allowEmptyDateTime('created_at');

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
        $rules->add($rules->existsIn(['publication_report_id'], 'PublicationReports'), ['errorField' => 'publication_report_id']);

        return $rules;
    }
}
