<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class WebauthnCredentialsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('webauthn_credentials');
        $this->setPrimaryKey('id');
        $this->belongsTo('Users', ['foreignKey' => 'user_id', 'joinType' => 'INNER']);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->integer('user_id')
            ->requirePresence('user_id', 'create')
            ->notEmptyString('user_id');
        $validator
            ->scalar('credential_id')
            ->requirePresence('credential_id', 'create')
            ->notEmptyString('credential_id');
        $validator
            ->scalar('credential_data')
            ->requirePresence('credential_data', 'create')
            ->notEmptyString('credential_data');
        $validator
            ->scalar('label')
            ->maxLength('label', 120)
            ->notEmptyString('label');

        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->isUnique(['credential_id']), ['errorField' => 'credential_id']);
        $rules->add($rules->existsIn(['user_id'], 'Users'), ['errorField' => 'user_id']);

        return $rules;
    }
}
