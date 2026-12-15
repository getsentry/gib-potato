<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * TriageRotations Model
 *
 * @property \App\Model\Table\UsersTable&\Cake\ORM\Association\BelongsTo $Users
 * @property \App\Model\Table\TriageRotationMembersTable&\Cake\ORM\Association\HasMany $TriageRotationMembers
 * @property \App\Model\Table\TriageAssignmentsTable&\Cake\ORM\Association\HasMany $TriageAssignments
 * @method \App\Model\Entity\TriageRotation newEmptyEntity()
 * @method \App\Model\Entity\TriageRotation newEntity(array $data, array $options = [])
 * @method array<\App\Model\Entity\TriageRotation> newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\TriageRotation get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\TriageRotation findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \App\Model\Entity\TriageRotation patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\App\Model\Entity\TriageRotation> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\TriageRotation|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\TriageRotation saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\App\Model\Entity\TriageRotation>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\TriageRotation>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\TriageRotation>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\TriageRotation> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\TriageRotation>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\TriageRotation>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\TriageRotation>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\TriageRotation> deleteManyOrFail(iterable $entities, array $options = [])
 * @mixin \Cake\ORM\Behavior\TimestampBehavior
 */
class TriageRotationsTable extends Table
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

        $this->setTable('triage_rotations');
        $this->setDisplayField('id');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->belongsTo('Users', [
            'foreignKey' => 'user_id',
            'joinType' => 'INNER',
        ]);
        $this->hasMany('TriageRotationMembers', [
            'foreignKey' => 'triage_rotation_id',
            'dependent' => true,
            'cascadeCallbacks' => true,
        ]);
        $this->hasMany('TriageAssignments', [
            'foreignKey' => 'triage_rotation_id',
            'dependent' => true,
            'cascadeCallbacks' => true,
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
            ->scalar('slack_channel_id')
            ->notEmptyString('slack_channel_id');

        $validator
            ->inList('time_zone', ['Europe/Vienna', 'America/Toronto', 'America/Los_Angeles'])
            ->notEmptyString('time_zone');

        $validator
            ->uuid('user_id')
            ->notEmptyString('user_id');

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
        $rules->add($rules->isUnique(['slack_channel_id']), ['errorField' => 'slack_channel_id']);
        $rules->add($rules->existsIn('user_id', 'Users'), ['errorField' => 'user_id']);

        return $rules;
    }
}
