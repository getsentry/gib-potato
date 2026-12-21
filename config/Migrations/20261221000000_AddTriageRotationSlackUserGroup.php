<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class AddTriageRotationSlackUserGroup extends BaseMigration
{
    /**
     * Up Method.
     *
     * @return void
     */
    public function up(): void
    {
        $this->table('triage_rotations')
            ->addColumn('slack_usergroup_id', 'string', [
                'after' => 'time_zone',
                'default' => null,
                'limit' => 255,
                'null' => true,
            ])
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
            ->removeColumn('slack_usergroup_id')
            ->update();
    }
}
