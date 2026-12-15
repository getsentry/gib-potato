<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * Progression Model
 *
 * @property \App\Model\Table\UsersTable&\Cake\ORM\Association\HasMany $Users
 * @method \App\Model\Entity\Progression newEmptyEntity()
 * @method \App\Model\Entity\Progression newEntity(array $data, array $options = [])
 * @method array<\App\Model\Entity\Progression> newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\Progression get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\Progression findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \App\Model\Entity\Progression patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\App\Model\Entity\Progression> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\Progression|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\Progression saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\App\Model\Entity\Progression>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Progression>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Progression>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Progression> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Progression>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Progression>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Progression>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Progression> deleteManyOrFail(iterable $entities, array $options = [])
 * @mixin \Cake\ORM\Behavior\TimestampBehavior
 */
class ProgressionTable extends Table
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

        $this->setTable('progression');
        $this->setDisplayField('name');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->hasMany('Users', [
            'foreignKey' => 'progression_id',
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
            ->scalar('name')
            ->maxLength('name', 255)
            ->allowEmptyString('name');

        $validator
            ->integer('sent_threshold')
            ->requirePresence('sent_threshold', 'create')
            ->notEmptyString('sent_threshold');

        $validator
            ->integer('received_threshold')
            ->requirePresence('received_threshold', 'create')
            ->notEmptyString('received_threshold');

        $validator
            ->scalar('operator')
            ->maxLength('operator', 255)
            ->requirePresence('operator', 'create')
            ->notEmptyString('operator');

        return $validator;
    }
}
