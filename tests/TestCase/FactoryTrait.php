<?php
declare(strict_types=1);

namespace App\Test\TestCase;

use ArrayObject;
use Cake\Http\TestSuite\HttpClientTrait;
use Cake\ORM\Locator\LocatorAwareTrait;

trait FactoryTrait
{
    use LocatorAwareTrait;
    use HttpClientTrait;

    protected function login(string $userId = '00000000-0000-0000-0000-000000000001'): void
    {
        $user = $this->fetchTable('Users')->get($userId);
        $this->session([
            'Auth' => $user,
        ]);
    }

    protected function usePotalToken(): void
    {
        $this->configRequest([
            'headers' => [
                'Authorization' => env('POTAL_TOKEN'),
            ],
        ]);
    }

    public function mockSlackClientGetUser(string $userId): void
    {
        $this->mockClientGet(
            'https://slack.com/api/users.info?user=' . $userId,
            $this->newClientResponse(200, [], json_encode([
                'ok' => true,
                'user' => [
                    'id' => $userId,
                    'deleted' => false,
                    'real_name' => 'User ' . $userId,
                    'profile' => [
                        'image_72' => 'https://example.com/' . $userId . '.jpg',
                    ],
                    'is_bot' => false,
                ],
            ])),
        );
    }

    public function mockSlackClientPostMessage(): void
    {
        $this->mockClientPost(
            'https://slack.com/api/chat.postMessage',
            $this->newClientResponse(200, [], json_encode([
                'ok' => true,
            ])),
        );
    }

    public function mockSlackClientGetConversation(): void
    {
        $this->mockClientGet(
            'https://slack.com/api/conversations.info/*',
            $this->newClientResponse(200, [], json_encode([
                'ok' => true,
                'channel' => [
                    'topic' => [
                        'value' => '',
                    ],
                ],
            ])),
        );
    }

    public function mockSlackClientSetTopic(): void
    {
        $this->mockClientPost(
            'https://slack.com/api/conversations.setTopic',
            $this->newClientResponse(200, [], json_encode([
                'ok' => true,
            ])),
        );
    }

    public function mockSlackClientPostEphemeral(): void
    {
        $this->mockClientPost(
            'https://slack.com/api/chat.postEphemeral',
            $this->newClientResponse(200, [], json_encode([
                'ok' => true,
            ])),
        );
    }

    public function mockSlackClientGetUserGroups(array $userGroups): void
    {
        $this->mockClientGet(
            'https://slack.com/api/usergroups.list',
            $this->newClientResponse(200, [], json_encode([
                'ok' => true,
                'usergroups' => $userGroups,
            ])),
        );
    }

    /**
     * @return \ArrayObject<int, array> The bodies of the requests, filled in as they are sent.
     */
    public function mockSlackClientUpdateUserGroupMembers(): ArrayObject
    {
        $requests = new ArrayObject();
        $this->mockClientPost(
            'https://slack.com/api/usergroups.users.update',
            $this->newClientResponse(200, [], json_encode([
                'ok' => true,
            ])),
            ['match' => function ($request) use ($requests): bool {
                parse_str((string)$request->getBody(), $body);
                $requests[] = $body;

                return true;
            }],
        );

        return $requests;
    }

    public function mockSlackClientPublishView(): void
    {
        $this->mockClientPost(
            'https://slack.com/api/views.publish',
            $this->newClientResponse(200, [], json_encode([
                'ok' => true,
            ])),
        );
    }
}
