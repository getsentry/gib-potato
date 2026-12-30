<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service;

use App\Service\TriageService;
use App\Test\TestCase\FactoryTrait;
use Cake\Chronos\Chronos;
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

    /**
     * tearDown method
     *
     * @return void
     */
    protected function tearDown(): void
    {
        Chronos::setTestNow();

        parent::tearDown();
    }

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
            $weekStart = $monday->addWeeks($week);
            Chronos::setTestNow(new Chronos($weekStart->toDateString() . ' 09:00:00', 'Europe/Vienna'));

            $this->assertNull($triageService->assignWeek($rotation, $weekStart));
        }

        // The fourth member joined on 2026-10-05
        $assignees = $this->fetchTable('TriageAssignments')->find()
            ->where(['week_start >=' => new Date('2026-10-05')])
            ->orderBy(['week_start' => 'ASC'])
            ->all()
            ->extract('user_id')
            ->toList();

        $this->assertCount(16, $assignees);
        $this->assertSame([4, 4, 4, 4], array_values(array_count_values($assignees)));
        foreach (array_slice($assignees, 1) as $week => $assignee) {
            $this->assertNotSame($assignees[$week], $assignee);
        }
    }

    public function testAssignWeekEveryoneOutOfOffice(): void
    {
        $this->mockSlackClientPostMessage();
        $this->mockSlackClientGetConversation();
        $this->mockSlackClientSetTopic();
        $this->mockOutOfOffice([
            1 => ['2026-11-02T00:00:00+01:00', '2026-11-07T00:00:00+01:00'],
            2 => ['2026-11-02T00:00:00-05:00', '2026-11-05T00:00:00-05:00'],
            // Works on Monday and from Wednesday on
            3 => ['2026-11-02T17:00:00-08:00', '2026-11-04T09:00:00-08:00'],
            4 => ['2026-11-05T00:00:00+00:00', '2026-11-09T00:00:00+00:00'],
        ]);

        $rotation = $this->fetchTable('TriageRotations')->get(1);
        $weekStart = new Date('2026-11-02');
        Chronos::setTestNow(new Chronos('2026-11-02 09:00:00', 'Europe/Vienna'));

        $triageService = new TriageService();

        $this->assertNull($triageService->assignWeek($rotation, $weekStart));
        $this->assertSame('00000000-0000-0000-0000-000000000003', $this->getAssignee($weekStart));

        // Replacing picks whoever works the most days of the others
        $this->assertNull($triageService->assignWeek($rotation, $weekStart, true));
        $this->assertSame('00000000-0000-0000-0000-000000000004', $this->getAssignee($weekStart));
    }

    public function testAssignWeekEveryoneOutOfOfficeAllWeek(): void
    {
        $topics = [];
        $this->mockSlackClientGetConversation('On triage: <@U1111> | Some topic');
        $this->mockClientPost(
            'https://slack.com/api/conversations.setTopic',
            $this->newClientResponse(200, [], json_encode(['ok' => true])),
            ['match' => function ($request) use (&$topics): bool {
                parse_str((string)$request->getBody(), $body);
                $topics[] = $body['topic'];

                return true;
            }],
        );
        $this->mockOutOfOffice([
            1 => ['2026-11-02T00:00:00+01:00', '2026-11-07T00:00:00+01:00'],
            2 => ['2026-11-02T00:00:00-05:00', '2026-11-07T00:00:00-05:00'],
            3 => ['2026-11-02T00:00:00-08:00', '2026-11-07T00:00:00-08:00'],
            4 => ['2026-11-02T00:00:00+00:00', '2026-11-07T00:00:00+00:00'],
        ]);

        $rotation = $this->fetchTable('TriageRotations')->get(1);
        $weekStart = new Date('2026-11-02');
        Chronos::setTestNow(new Chronos('2026-11-02 09:00:00', 'Europe/Vienna'));

        $triageService = new TriageService();

        $this->assertNotNull($triageService->assignWeek($rotation, $weekStart));
        $this->assertNull($this->getAssignee($weekStart));
        $this->assertSame(['Some topic'], $topics);
    }

    public function testAssignWeekUnreadableCalendar(): void
    {
        $topics = [];
        $this->mockSlackClientPostMessage();
        $this->mockSlackClientGetConversation('On triage: <@U1111> | Some topic');
        $this->mockClientPost(
            'https://slack.com/api/conversations.setTopic',
            $this->newClientResponse(200, [], json_encode(['ok' => true])),
            ['match' => function ($request) use (&$topics): bool {
                parse_str((string)$request->getBody(), $body);
                $topics[] = $body['topic'];

                return true;
            }],
        );
        $this->fetchTable('GoogleAccounts')->deleteAll([]);

        $rotation = $this->fetchTable('TriageRotations')->get(1);

        $triageService = new TriageService();

        // Someone is on triage this week and stays in the topic
        $this->assertNotNull($triageService->assignWeek($rotation, new Date('2026-10-26'), true));
        $this->assertSame([], $topics);

        $this->assertNotNull($triageService->assignWeek($rotation, new Date('2026-11-02')));
        $this->assertSame(['Some topic'], $topics);
    }

    protected function mockOutOfOffice(array $events): void
    {
        // The access token tells the calendar mock whose calendar is read
        foreach ($events as $user => [$start, $end]) {
            $this->mockClientPost(
                'https://oauth2.googleapis.com/token',
                $this->newClientResponse(200, [], json_encode(['access_token' => 'access-token-' . $user])),
                ['match' => function ($request) use ($user): bool {
                    parse_str((string)$request->getBody(), $body);

                    return $body['refresh_token'] === 'refresh-token-' . $user;
                }],
            );
            $this->mockClientGet(
                'https://www.googleapis.com/calendar/v3/calendars/primary/events/*',
                $this->newClientResponse(200, [], json_encode(['items' => [
                    [
                        'start' => ['dateTime' => $start],
                        'end' => ['dateTime' => $end],
                    ],
                ]])),
                ['match' => function ($request) use ($user): bool {
                    return $request->getHeaderLine('Authorization') === 'Bearer access-token-' . $user;
                }],
            );
        }
    }

    protected function getAssignee(Date $weekStart): ?string
    {
        return $this->fetchTable('TriageAssignments')->find()
            ->where(['triage_rotation_id' => 1, 'week_start' => $weekStart])
            ->first()?->user_id;
    }

    public function testAssignYear(): void
    {
        // Four members from the start of the year, one joins in May, one leaves in July, one joins in September
        $members = [
            '00000000-0000-0000-0000-000000000001' => ['joined' => '2027-01-01', 'left' => null],
            '00000000-0000-0000-0000-000000000002' => ['joined' => '2027-01-01', 'left' => '2027-07-05'],
            '00000000-0000-0000-0000-000000000003' => ['joined' => '2027-01-01', 'left' => null],
            '00000000-0000-0000-0000-000000000004' => ['joined' => '2027-01-01', 'left' => null],
            '00000000-0000-0000-0000-000000000005' => ['joined' => '2027-05-03', 'left' => null],
            '00000000-0000-0000-0000-000000000006' => ['joined' => '2027-09-06', 'left' => null],
        ];

        // 25 days of vacation (prorated for joiners) plus a few sick days, as full days out of office
        $daysOff = [
            '00000000-0000-0000-0000-000000000001' => [
                ['2027-02-15', '2027-02-19'], ['2027-03-10', '2027-03-10'], ['2027-05-06', '2027-05-07'],
                ['2027-07-26', '2027-08-06'], ['2027-10-25', '2027-10-26'], ['2027-11-17', '2027-11-18'],
                ['2027-12-24', '2027-12-31'],
            ],
            '00000000-0000-0000-0000-000000000002' => [
                ['2027-01-20', '2027-01-20'], ['2027-03-15', '2027-03-19'], ['2027-05-24', '2027-05-24'],
            ],
            '00000000-0000-0000-0000-000000000003' => [
                ['2027-02-02', '2027-02-02'], ['2027-04-05', '2027-04-09'], ['2027-06-14', '2027-06-25'],
                ['2027-08-16', '2027-08-16'], ['2027-09-03', '2027-09-03'], ['2027-10-12', '2027-10-13'],
                ['2027-11-24', '2027-11-26'], ['2027-12-27', '2027-12-31'],
            ],
            '00000000-0000-0000-0000-000000000004' => [
                ['2027-01-04', '2027-01-08'], ['2027-03-29', '2027-04-02'], ['2027-06-07', '2027-06-07'],
                ['2027-08-09', '2027-08-20'], ['2027-10-04', '2027-10-08'],
            ],
            '00000000-0000-0000-0000-000000000005' => [
                ['2027-06-28', '2027-07-02'], ['2027-08-23', '2027-09-03'], ['2027-11-03', '2027-11-03'],
                ['2027-12-30', '2027-12-31'],
            ],
            '00000000-0000-0000-0000-000000000006' => [
                ['2027-10-18', '2027-10-22'], ['2027-12-27', '2027-12-29'],
            ],
        ];

        $this->fetchTable('Users')->insertQuery()
            ->insert(['id', 'status', 'role', 'slack_user_id', 'slack_name', 'slack_picture', 'slack_is_bot',
                'slack_time_zone', 'created', 'modified'])
            ->values([
                'id' => '00000000-0000-0000-0000-000000000005', 'status' => 'active', 'role' => 'user',
                'slack_user_id' => 'U5555', 'slack_name' => 'User U5555',
                'slack_picture' => 'https://example.com/U5555.jpg', 'slack_is_bot' => false,
                'slack_time_zone' => 'Europe/Vienna', 'created' => '2027-05-03 08:00:00',
                'modified' => '2027-05-03 08:00:00',
            ])
            ->values([
                'id' => '00000000-0000-0000-0000-000000000006', 'status' => 'active', 'role' => 'user',
                'slack_user_id' => 'U6666', 'slack_name' => 'User U6666',
                'slack_picture' => 'https://example.com/U6666.jpg', 'slack_is_bot' => false,
                'slack_time_zone' => 'America/Toronto', 'created' => '2027-09-06 08:00:00',
                'modified' => '2027-09-06 08:00:00',
            ])
            ->execute();
        $this->fetchTable('GoogleAccounts')->insertQuery()
            ->insert(['user_id', 'refresh_token', 'created', 'modified'])
            ->values([
                'user_id' => '00000000-0000-0000-0000-000000000005', 'refresh_token' => 'refresh-token-5',
                'created' => '2027-05-03 08:00:00', 'modified' => '2027-05-03 08:00:00',
            ])
            ->values([
                'user_id' => '00000000-0000-0000-0000-000000000006', 'refresh_token' => 'refresh-token-6',
                'created' => '2027-09-06 08:00:00', 'modified' => '2027-09-06 08:00:00',
            ])
            ->execute();
        $this->fetchTable('TriageRotations')->insertQuery()
            ->insert(['id', 'slack_channel_id', 'time_zone', 'user_id', 'created', 'modified'])
            ->values([
                'id' => 2, 'slack_channel_id' => 'C456', 'time_zone' => 'Europe/Vienna',
                'user_id' => '00000000-0000-0000-0000-000000000001',
                'created' => '2027-01-01 08:00:00', 'modified' => '2027-01-01 08:00:00',
            ])
            ->execute();

        $this->mockSlackClientPostMessage();
        $this->mockSlackClientGetConversation();
        $this->mockSlackClientSetTopic();

        // The access token tells the calendar mock whose calendar is read
        for ($user = 1; $user <= 6; $user++) {
            $this->mockClientPost(
                'https://oauth2.googleapis.com/token',
                $this->newClientResponse(200, [], json_encode(['access_token' => 'access-token-' . $user])),
                ['match' => function ($request) use ($user): bool {
                    parse_str((string)$request->getBody(), $body);

                    return $body['refresh_token'] === 'refresh-token-' . $user;
                }],
            );
        }

        $isOutOfOffice = function ($request) use ($daysOff): bool {
            parse_str($request->getUri()->getQuery(), $query);
            $user = substr($request->getHeaderLine('Authorization'), strlen('Bearer access-token-'));
            $monday = new Date(substr($query['timeMin'], 0, 10));

            foreach ($daysOff['00000000-0000-0000-0000-00000000000' . $user] as [$from, $to]) {
                if ($from <= $monday->addDays(4)->toDateString() && $to >= $monday->toDateString()) {
                    return true;
                }
            }

            return false;
        };
        $this->mockClientGet(
            'https://www.googleapis.com/calendar/v3/calendars/primary/events/*',
            $this->newClientResponse(200, [], json_encode(['items' => [
                [
                    'start' => ['dateTime' => '2027-01-01T00:00:00+01:00'],
                    'end' => ['dateTime' => '2028-01-03T00:00:00+01:00'],
                ],
            ]])),
            ['match' => $isOutOfOffice],
        );
        $this->mockClientGet(
            'https://www.googleapis.com/calendar/v3/calendars/primary/events/*',
            $this->newClientResponse(200, [], json_encode(['items' => []])),
            ['match' => fn($request): bool => !$isOutOfOffice($request)],
        );

        $rotationsTable = $this->fetchTable('TriageRotations');
        $rotationMembersTable = $this->fetchTable('TriageRotationMembers');
        $triageService = new TriageService();

        $errors = [];
        $monday = new Date('2027-01-04');
        for ($week = 0; $week < 52; $week++) {
            $weekStart = $monday->addWeeks($week);

            foreach ($members as $userId => $member) {
                if (
                    $member['joined'] > $monday->addWeeks($week - 1)->toDateString()
                    && $member['joined'] <= $weekStart->toDateString()
                ) {
                    $rotationMembersTable->insertQuery()
                        ->insert(['triage_rotation_id', 'user_id', 'created', 'modified'])
                        ->values([
                            'triage_rotation_id' => 2, 'user_id' => $userId,
                            'created' => $member['joined'] . ' 08:00:00', 'modified' => $member['joined'] . ' 08:00:00',
                        ])
                        ->execute();
                }
                if ($member['left'] === $weekStart->toDateString()) {
                    $rotationMembersTable->deleteAll(['triage_rotation_id' => 2, 'user_id' => $userId]);
                }
            }

            Chronos::setTestNow(new Chronos($weekStart->toDateString() . ' 09:00:00', 'Europe/Vienna'));

            $error = $triageService->assignWeek($rotationsTable->get(2), $weekStart);
            if ($error !== null) {
                $errors[$weekStart->toDateString()] = $error;
            }
        }

        $assignees = $this->fetchTable('TriageAssignments')->find()
            ->where(['triage_rotation_id' => 2])
            ->orderBy(['week_start' => 'ASC'])
            ->all()
            ->combine(fn($assignment) => $assignment->week_start->toDateString(), 'user_id')
            ->toArray();

        $this->assertSame([], $errors);
        $this->assertCount(52, $assignees);

        $previous = null;
        foreach ($assignees as $weekStart => $userId) {
            // Nobody is on triage twice in a row
            $this->assertNotSame($previous, $userId, $weekStart);
            $previous = $userId;

            // Only members are assigned
            $this->assertGreaterThanOrEqual($members[$userId]['joined'], $weekStart);
            if ($members[$userId]['left'] !== null) {
                $this->assertLessThan($members[$userId]['left'], $weekStart);
            }

            // Nobody is assigned in a week they are out of office
            $weekEnd = (new Date($weekStart))->addDays(4)->toDateString();
            foreach ($daysOff[$userId] as [$from, $to]) {
                $this->assertFalse($from <= $weekEnd && $to >= $weekStart, $weekStart);
            }
        }

        // Everyone does their share of the weeks they were a member, within a week
        $memberWeeks = [];
        foreach ($members as $userId => $member) {
            $end = $member['left'] ?? '2028-01-03';
            $memberWeeks[$userId] = intdiv((new Date($member['joined']))->startOfWeek()->diffInDays(new Date($end)), 7);
        }
        $counts = array_count_values($assignees);
        foreach ($memberWeeks as $userId => $weeks) {
            $share = 52 * $weeks / array_sum($memberWeeks);
            $this->assertEqualsWithDelta($share, $counts[$userId] ?? 0, 1, $userId);
        }
    }
}
