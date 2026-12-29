<?php
declare(strict_types=1);

namespace App\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture;

/**
 * GoogleAccountsFixture
 */
class GoogleAccountsFixture extends TestFixture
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
                'user_id' => '00000000-0000-0000-0000-000000000001',
                'refresh_token' => 'refresh-token-1',
                'created' => '2026-08-03 08:00:00',
                'modified' => '2026-08-03 08:00:00',
            ],
            [
                'user_id' => '00000000-0000-0000-0000-000000000002',
                'refresh_token' => 'refresh-token-2',
                'created' => '2026-08-03 08:00:00',
                'modified' => '2026-08-03 08:00:00',
            ],
            [
                'user_id' => '00000000-0000-0000-0000-000000000003',
                'refresh_token' => 'refresh-token-3',
                'created' => '2026-08-03 08:00:00',
                'modified' => '2026-08-03 08:00:00',
            ],
            [
                'user_id' => '00000000-0000-0000-0000-000000000004',
                'refresh_token' => 'refresh-token-4',
                'created' => '2026-08-03 08:00:00',
                'modified' => '2026-08-03 08:00:00',
            ],
        ];
        parent::init();
    }
}
