<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * TriageAssignments Model
 *
 * @property \App\Model\Table\TriageRotationsTable&\Cake\ORM\Association\BelongsTo $TriageRotations
 * @property \App\Model\Table\UsersTable&\Cake\ORM\Association\BelongsTo $Users
 * @method \App\Model\Entity\TriageAssignment newEmptyEntity()
 * @method \App\Model\Entity\TriageAssignment newEntity(array $data, array $options = [])
 * @method array<\App\Model\Entity\TriageAssignment> newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\TriageAssignment get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\TriageAssignment findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \App\Model\Entity\TriageAssignment patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\App\Model\Entity\TriageAssignment> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\TriageAssignment|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\TriageAssignment saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\App\Model\Entity\TriageAssignment>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\TriageAssignment>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\TriageAssignment>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\TriageAssignment> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\TriageAssignment>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\TriageAssignment>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\TriageAssignment>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\TriageAssignment> deleteManyOrFail(iterable $entities, array $options = [])
 * @mixin \Cake\ORM\Behavior\TimestampBehavior
 */
class TriageAssignmentsTable extends Table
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

        $this->setTable('triage_assignments');
        $this->setDisplayField('id');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->belongsTo('TriageRotations', [
            'foreignKey' => 'triage_rotation_id',
            'joinType' => 'INNER',
        ]);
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
            ->integer('triage_rotation_id')
            ->notEmptyString('triage_rotation_id');

        $validator
            ->uuid('user_id')
            ->notEmptyString('user_id');

        $validator
            ->date('week_start')
            ->notEmptyDate('week_start');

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
        $rules->add($rules->isUnique(['triage_rotation_id', 'week_start']), ['errorField' => 'week_start']);
        $rules->add($rules->existsIn('triage_rotation_id', 'TriageRotations'), ['errorField' => 'triage_rotation_id']);
        $rules->add($rules->existsIn('user_id', 'Users'), ['errorField' => 'user_id']);

        return $rules;
    }
}
