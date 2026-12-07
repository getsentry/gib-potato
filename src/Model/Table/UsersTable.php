<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * Users Model
 *
 * @property \App\Model\Table\MessagesTable&\Cake\ORM\Association\HasMany $MessagesSent
 * @property \App\Model\Table\MessagesTable&\Cake\ORM\Association\HasMany $MessagesReceived
 * @property \App\Model\Table\PollsTable&\Cake\ORM\Association\HasMany $Polls
 * @property \App\Model\Table\PollResponsesTable&\Cake\ORM\Association\HasMany $PollResponses
 * @property \App\Model\Table\ProgressionTable&\Cake\ORM\Association\BelongsTo $Progression
 * @property \App\Model\Table\PurchasesTable&\Cake\ORM\Association\HasMany $Purchases
 * @property \App\Model\Table\ApiTokensTable&\Cake\ORM\Association\HasOne $ApiTokens
 * @method \App\Model\Entity\User newEmptyEntity()
 * @method \App\Model\Entity\User newEntity(array $data, array $options = [])
 * @method array<\App\Model\Entity\User> newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\User get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\User findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \App\Model\Entity\User patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\App\Model\Entity\User> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\User|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\User saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\App\Model\Entity\User>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\User>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\User>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\User> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\User>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\User>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\User>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\User> deleteManyOrFail(iterable $entities, array $options = [])
 * @mixin \Cake\ORM\Behavior\TimestampBehavior
 */
class UsersTable extends Table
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

        $this->setTable('users');
        $this->setDisplayField('id');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->getSchema()->setColumnType('notifications', 'json');

        $this->hasMany('MessagesSent', [
            'className' => 'Messages',
        ])
            ->setForeignKey('sender_user_id');
        $this->hasMany('MessagesReceived', [
            'className' => 'Messages',
        ])
            ->setForeignKey('receiver_user_id');

        $this->hasMany('Polls')
            ->setForeignKey('user_id');
        $this->hasMany('PollResponses')
            ->setForeignKey('user_id');

        $this->belongsTo('Progression', [
            'className' => 'Progression',
        ])
            ->setForeignKey('progression_id');

        $this->hasMany('Purchases')
            ->setForeignKey('user_id');

        $this->hasOne('ApiTokens')
            ->setForeignKey('user_id');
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
            ->integer('progression_id')
            ->allowEmptyString('progression_id');

        $validator
            ->scalar('status')
            ->maxLength('status', 255)
            ->requirePresence('status', 'create')
            ->notEmptyString('status');

        $validator
            ->scalar('role')
            ->maxLength('role', 255)
            ->requirePresence('role', 'create')
            ->notEmptyString('role');

        $validator
            ->scalar('slack_user_id')
            ->maxLength('slack_user_id', 255)
            ->requirePresence('slack_user_id', 'create')
            ->notEmptyString('slack_user_id')
            ->add('slack_user_id', 'unique', ['rule' => 'validateUnique', 'provider' => 'table']);

        $validator
            ->scalar('slack_name')
            ->maxLength('slack_name', 255)
            ->requirePresence('slack_name', 'create')
            ->notEmptyString('slack_name');

        $validator
            ->email('slack_email')
            ->allowEmptyString('slack_email');

        $validator
            ->scalar('slack_picture')
            ->maxLength('slack_picture', 255)
            ->requirePresence('slack_picture', 'create')
            ->notEmptyString('slack_picture');

        $validator
            ->boolean('slack_is_bot')
            ->allowEmptyString('slack_is_bot');

        $validator
            ->allowEmptyString('notifications');

        $validator
            ->integer('birthday_day')
            ->range('birthday_day', [1, 31])
            ->allowEmptyString('birthday_day');

        $validator
            ->integer('birthday_month')
            ->range('birthday_month', [1, 12])
            ->allowEmptyString('birthday_month');

        $validator
            ->scalar('hub')
            ->maxLength('hub', 255)
            ->inList('hub', ['sfo', 'yyz', 'vie', 'ams'])
            ->allowEmptyString('hub');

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
        $rules->add($rules->isUnique(['slack_user_id']), ['errorField' => 'slack_user_id']);

        $rules->add($rules->existsIn('progression_id', 'Progression'), ['errorField' => 'progression_id']);

        return $rules;
    }
}
