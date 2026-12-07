<?php
declare(strict_types=1);

namespace App\Service;

use App\Http\GoogleClient;
use App\Http\SlackClient;
use App\Model\Entity\GoogleAccount;
use App\Model\Entity\User;
use App\Model\Table\GoogleAccountsTable;
use App\Model\Table\UsersTable;
use Cake\Chronos\Chronos;
use Cake\I18n\Date;
use Cake\ORM\Locator\LocatorAwareTrait;
use Cake\Utility\Security;
use RuntimeException;
use Sentry\SentrySdk;
use Sentry\State\Scope;
use Throwable;
use function Sentry\captureException;

class GoogleCalendarService
{
    use LocatorAwareTrait;

    protected GoogleClient $googleClient;
    protected SlackClient $slackClient;
    protected GoogleAccountsTable $GoogleAccounts;
    protected UsersTable $Users;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->googleClient = new GoogleClient();
        $this->slackClient = new SlackClient();

        $this->GoogleAccounts = $this->fetchTable('GoogleAccounts');
        $this->Users = $this->fetchTable('Users');
    }

    /**
     * @param string $state The state Google sent back.
     * @param string $code The authorization code.
     * @return bool
     */
    public function connect(string $state, string $code): bool
    {
        try {
            [$userId] = explode('.', $state);
            if (!Security::constantEquals($this->getState($userId), $state)) {
                throw new RuntimeException('Google Calendar state is invalid');
            }
            $user = $this->Users->get($userId);

            SentrySdk::getCurrentHub()->configureScope(function (Scope $scope) use ($user): void {
                $scope->setUser(['id' => $user->id, 'username' => $user->slack_name]);
            });

            $token = $this->googleClient->exchangeCode($code);
            if (!isset($token['refresh_token'])) {
                throw new RuntimeException('Google did not return a refresh token');
            }
            if (!$token['scopes_granted']) {
                throw new RuntimeException('Google Calendar access was not granted');
            }
            if ($token['email'] !== $user->slack_email) {
                throw new RuntimeException('Google account does not match the Slack user');
            }

            $googleAccount = $this->GoogleAccounts->findOrCreate(
                ['user_id' => $user->id],
                function (GoogleAccount $googleAccount) use ($token): void {
                    $googleAccount->refresh_token = $token['refresh_token'];
                },
            );
            $googleAccount = $this->GoogleAccounts->patchEntity($googleAccount, [
                'refresh_token' => $token['refresh_token'],
            ], [
                'accessibleFields' => [
                    'refresh_token' => true,
                ],
            ]);
            $this->GoogleAccounts->saveOrFail($googleAccount);

            $this->slackClient->postMessage(
                channel: $user->slack_user_id,
                text: 'Your Google Calendar is connected :white_check_mark:',
            );
        } catch (Throwable $e) {
            captureException($e);

            return false;
        }

        return true;
    }

    /**
     * @param \App\Model\Entity\User $user The user.
     * @param \Cake\I18n\Date $weekStart The Monday of the week.
     * @return bool|null Null if the calendar couldn't be read.
     */
    public function isOutOfOffice(User $user, Date $weekStart): ?bool
    {
        $googleAccount = $this->GoogleAccounts->findByUserId($user->id)->first();
        if ($googleAccount === null) {
            return null;
        }

        $token = $this->googleClient->refreshAccessToken($googleAccount->refresh_token);
        if (!isset($token['access_token'])) {
            return null;
        }

        $start = new Chronos($weekStart->toDateString(), $user->slack_time_zone);
        $end = $start->addDays(5);
        $events = $this->googleClient->getOutOfOfficeEvents($token['access_token'], $start, $end);
        if ($events === null) {
            return null;
        }

        // Only a full day out of office between Monday and Friday counts, all-day events use date instead of dateTime
        foreach ($events as $event) {
            $eventStart = new Chronos($event['start']['dateTime'] ?? $event['start']['date'], $start->getTimezone());
            if ($eventStart->lessThan($start)) {
                $eventStart = $start;
            }

            $eventEnd = new Chronos($event['end']['dateTime'] ?? $event['end']['date'], $start->getTimezone());
            if ($eventEnd->greaterThan($end)) {
                $eventEnd = $end;
            }

            if ($eventStart->diffInHours($eventEnd) >= 24) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param \App\Model\Entity\User $user The user.
     * @param string $text The message above the button.
     * @return void
     */
    public function sendConnectMessage(User $user, string $text): void
    {
        $state = $this->getState($user->id);

        $blocks = [
            [
                'type' => 'section',
                'text' => [
                    'type' => 'mrkdwn',
                    'text' => $text,
                ],
            ],
            [
                'type' => 'actions',
                'elements' => [
                    [
                        'type' => 'button',
                        'text' => [
                            'type' => 'plain_text',
                            'text' => 'Connect Google Calendar',
                        ],
                        'url' => $this->googleClient->getAuthorizationUrl($state, $user->slack_email),
                        'style' => 'primary',
                    ],
                ],
            ],
        ];

        $this->slackClient->postBlocks(
            channel: $user->slack_user_id,
            blocks: json_encode($blocks),
        );
    }

    /**
     * @param string $userId The user ID.
     * @return string
     */
    protected function getState(string $userId): string
    {
        return $userId . '.' . Security::hash($userId, null, true);
    }
}
