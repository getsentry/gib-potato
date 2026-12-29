<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class AddTriageRotations extends BaseMigration
{
    /**
     * Up Method.
     *
     * @return void
     */
    public function up(): void
    {
        $this->table('triage_rotations')
            ->addColumn('slack_channel_id', 'string', [
                'default' => null,
                'limit' => 255,
                'null' => false,
            ])
            ->addColumn('time_zone', 'string', [
                'default' => null,
                'limit' => 255,
                'null' => false,
            ])
            ->addColumn('user_id', 'uuid', [
                'default' => null,
                'limit' => null,
                'null' => false,
            ])
            ->addColumn('created', 'datetime', [
                'default' => null,
                'limit' => null,
                'null' => true,
            ])
            ->addColumn('modified', 'datetime', [
                'default' => null,
                'limit' => null,
                'null' => true,
            ])
            ->addIndex(
                [
                    'slack_channel_id',
                ],
                ['unique' => true],
            )
            ->addIndex(
                [
                    'user_id',
                ],
            )
            ->create();

        $this->table('triage_rotation_members')
            ->addColumn('triage_rotation_id', 'integer', [
                'default' => null,
                'limit' => null,
                'null' => false,
            ])
            ->addColumn('user_id', 'uuid', [
                'default' => null,
                'limit' => null,
                'null' => false,
            ])
            ->addColumn('created', 'datetime', [
                'default' => null,
                'limit' => null,
                'null' => true,
            ])
            ->addColumn('modified', 'datetime', [
                'default' => null,
                'limit' => null,
                'null' => true,
            ])
            ->addIndex(
                [
                    'triage_rotation_id',
                    'user_id',
                ],
                ['unique' => true],
            )
            ->addIndex(
                [
                    'user_id',
                ],
            )
            ->create();

        $this->table('triage_assignments')
            ->addColumn('triage_rotation_id', 'integer', [
                'default' => null,
                'limit' => null,
                'null' => false,
            ])
            ->addColumn('user_id', 'uuid', [
                'default' => null,
                'limit' => null,
                'null' => false,
            ])
            ->addColumn('week_start', 'date', [
                'default' => null,
                'limit' => null,
                'null' => false,
            ])
            ->addColumn('created', 'datetime', [
                'default' => null,
                'limit' => null,
                'null' => true,
            ])
            ->addColumn('modified', 'datetime', [
                'default' => null,
                'limit' => null,
                'null' => true,
            ])
            ->addIndex(
                [
                    'triage_rotation_id',
                    'week_start',
                ],
                ['unique' => true],
            )
            ->addIndex(
                [
                    'user_id',
                ],
            )
            ->create();

        $this->table('google_accounts')
            ->addColumn('user_id', 'uuid', [
                'default' => null,
                'limit' => null,
                'null' => false,
            ])
            ->addColumn('refresh_token', 'text', [
                'default' => null,
                'limit' => null,
                'null' => false,
            ])
            ->addColumn('created', 'datetime', [
                'default' => null,
                'limit' => null,
                'null' => true,
            ])
            ->addColumn('modified', 'datetime', [
                'default' => null,
                'limit' => null,
                'null' => true,
            ])
            ->addIndex(
                [
                    'user_id',
                ],
                ['unique' => true],
            )
            ->create();

        $this->table('triage_rotations')
            ->addForeignKey(
                'user_id',
                'users',
                'id',
                [
                    'update' => 'NO_ACTION',
                    'delete' => 'NO_ACTION',
                ],
            )
            ->update();

        $this->table('triage_rotation_members')
            ->addForeignKey(
                'triage_rotation_id',
                'triage_rotations',
                'id',
                [
                    'update' => 'NO_ACTION',
                    'delete' => 'NO_ACTION',
                ],
            )
            ->addForeignKey(
                'user_id',
                'users',
                'id',
                [
                    'update' => 'NO_ACTION',
                    'delete' => 'NO_ACTION',
                ],
            )
            ->update();

        $this->table('triage_assignments')
            ->addForeignKey(
                'triage_rotation_id',
                'triage_rotations',
                'id',
                [
                    'update' => 'NO_ACTION',
                    'delete' => 'NO_ACTION',
                ],
            )
            ->addForeignKey(
                'user_id',
                'users',
                'id',
                [
                    'update' => 'NO_ACTION',
                    'delete' => 'NO_ACTION',
                ],
            )
            ->update();

        $this->table('google_accounts')
            ->addForeignKey(
                'user_id',
                'users',
                'id',
                [
                    'update' => 'NO_ACTION',
                    'delete' => 'NO_ACTION',
                ],
            )
            ->update();
    }

    /**
     * Down Method.
     *
     * @return void
     */
    public function down(): void
    {
        $this->table('triage_rotations')
            ->dropForeignKey(
                'user_id',
            )->save();

        $this->table('triage_rotation_members')
            ->dropForeignKey(
                'triage_rotation_id',
            )
            ->dropForeignKey(
                'user_id',
            )->save();

        $this->table('triage_assignments')
            ->dropForeignKey(
                'triage_rotation_id',
            )
            ->dropForeignKey(
                'user_id',
            )->save();

        $this->table('google_accounts')
            ->dropForeignKey(
                'user_id',
            )->save();

        $this->table('triage_rotations')->drop()->save();
        $this->table('triage_rotation_members')->drop()->save();
        $this->table('triage_assignments')->drop()->save();
        $this->table('google_accounts')->drop()->save();
    }
}
