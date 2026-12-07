<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * GoogleAccounts Model
 *
 * @property \App\Model\Table\UsersTable&\Cake\ORM\Association\BelongsTo $Users
 * @method \App\Model\Entity\GoogleAccount newEmptyEntity()
 * @method \App\Model\Entity\GoogleAccount newEntity(array $data, array $options = [])
 * @method array<\App\Model\Entity\GoogleAccount> newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\GoogleAccount get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\GoogleAccount findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \App\Model\Entity\GoogleAccount patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\App\Model\Entity\GoogleAccount> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\GoogleAccount|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\GoogleAccount saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\App\Model\Entity\GoogleAccount>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\GoogleAccount>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\GoogleAccount>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\GoogleAccount> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\GoogleAccount>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\GoogleAccount>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\GoogleAccount>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\GoogleAccount> deleteManyOrFail(iterable $entities, array $options = [])
 * @mixin \Cake\ORM\Behavior\TimestampBehavior
 */
class GoogleAccountsTable extends Table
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

        $this->setTable('google_accounts');
        $this->setDisplayField('id');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->belongsTo('Users', [
            'foreignKey' => 'user_id',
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
            ->uuid('user_id')
            ->notEmptyString('user_id');

        $validator
            ->scalar('refresh_token')
            ->notEmptyString('refresh_token');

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
        $rules->add($rules->existsIn('user_id', 'Users'), ['errorField' => 'user_id']);

        return $rules;
    }
}
