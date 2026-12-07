<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service;

use App\Service\TriageService;
use App\Test\TestCase\FactoryTrait;
use Cake\I18n\Date;
use Cake\TestSuite\TestCase;

/**
 * App\Service\TriageService Test Case
 */
class TriageServiceTest extends TestCase
{
    use FactoryTrait;

    /**
     * Fixtures
     *
     * @var array<string>
     */
    protected array $fixtures = [
        'app.Users',
        'app.TriageRotations',
        'app.TriageRotationMembers',
        'app.TriageAssignments',
        'app.GoogleAccounts',
    ];

    public function testAssignWeek(): void
    {
        $this->mockSlackClientPostMessage();
        $this->mockSlackClientGetConversation();
        $this->mockSlackClientSetTopic();
        $this->mockClientPost(
            'https://oauth2.googleapis.com/token',
            $this->newClientResponse(200, [], json_encode(['access_token' => 'access-token'])),
        );
        $this->mockClientGet(
            'https://www.googleapis.com/calendar/v3/calendars/primary/events/*',
            $this->newClientResponse(200, [], json_encode(['items' => []])),
        );

        $rotation = $this->fetchTable('TriageRotations')->get(1);
        $monday = new Date('2026-11-02');

        $triageService = new TriageService();
        for ($week = 0; $week < 12; $week++) {
            $triageService->assignWeek($rotation, $monday->addWeeks($week));
        }

        // The fourth member joined on 2026-10-05
        $assignees = $this->fetchTable('TriageAssignments')->find()
            ->where(['week_start >=' => new Date('2026-10-05')])
            ->orderBy(['week_start' => 'ASC'])
            ->all()
            ->extract('user_id')
            ->toList();

        $this->assertSame([4, 4, 4, 4], array_values(array_count_values($assignees)));
        foreach (array_slice($assignees, 1) as $week => $assignee) {
            $this->assertNotSame($assignees[$week], $assignee);
        }
    }
}
