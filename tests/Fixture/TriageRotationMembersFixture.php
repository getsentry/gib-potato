<?php
declare(strict_types=1);

namespace App\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture;

/**
 * TriageRotationMembersFixture
 */
class TriageRotationMembersFixture extends TestFixture
{
    /**
     * Init method
     *
     * @return void
     */
    public function init(): void
    {
        $this->records = [
            [
                'triage_rotation_id' => 1,
                'user_id' => '00000000-0000-0000-0000-000000000001',
                'created' => '2026-08-03 08:00:00',
                'modified' => '2026-08-03 08:00:00',
            ],
            [
                'triage_rotation_id' => 1,
                'user_id' => '00000000-0000-0000-0000-000000000002',
                'created' => '2026-08-03 08:00:00',
                'modified' => '2026-08-03 08:00:00',
            ],
            [
                'triage_rotation_id' => 1,
                'user_id' => '00000000-0000-0000-0000-000000000003',
                'created' => '2026-08-03 08:00:00',
                'modified' => '2026-08-03 08:00:00',
            ],
            [
                'triage_rotation_id' => 1,
                'user_id' => '00000000-0000-0000-0000-000000000004',
                'created' => '2026-10-05 08:00:00',
                'modified' => '2026-10-05 08:00:00',
            ],
        ];
        parent::init();
    }
}
