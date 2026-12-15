<?php
declare(strict_types=1);

namespace App\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture;

/**
 * TriageRotationsFixture
 */
class TriageRotationsFixture extends TestFixture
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
                'slack_channel_id' => 'C123',
                'time_zone' => 'Europe/Vienna',
                'user_id' => '00000000-0000-0000-0000-000000000001',
                'created' => '2026-08-03 08:00:00',
                'modified' => '2026-08-03 08:00:00',
            ],
        ];
        parent::init();
    }
}
