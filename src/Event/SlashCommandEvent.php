<?php
declare(strict_types=1);

namespace App\Event;

use App\Model\Entity\Poll;
use App\Service\PollService;
use App\Service\TriageService;
use App\Service\UserService;

class SlashCommandEvent extends AbstractEvent
{
    protected readonly string $user;
    protected readonly string $command;
    protected readonly string $channel;
    protected readonly string $text;
    protected readonly string $viewId;

    /**
     * Constructor
     *
     * @param array $event Event data.
     */
    public function __construct(array $event)
    {
        parent::__construct();

        $this->type = self::TYPE_SLASH_COMMAND;
        $this->user = $event['user'];
        $this->command = $event['command'];
        $this->channel = $event['channel'];
        $this->text = $event['text'];
        $this->viewId = $event['view_id'] ?? '';
    }

    /**
     * @inheritDoc
     */
    public function process(): void
    {
        if ($this->command === '/gibopinion') {
            $this->createPoll();
        }

        if ($this->command === '/gibtriage') {
            $this->triage();
        }
    }

    /**
     * @return void
     */
    protected function createPoll(): void
    {
        $userService = new UserService();
        $pollService = new PollService();

        $pollsTable = $this->fetchTable('Polls');
        $pollOptionsTable = $this->fetchTable('PollOptions');

        preg_match_all('/(\“|\")(.*?)(\”|\")/', $this->text, $matches);

        $title = '';
        $options = [];

        foreach ($matches[2] as $key => $match) {
            if ($key === 0) {
                $title = $match;
                continue;
            }
            $options[] = $match;
        }

        if ($title === '') {
            $this->slackClient->postEphemeral(
                channel: $this->channel,
                user: $this->user,
                text: 'You need to specify a title. For example: `/gibopinion "Title" "Option 1" "Option 2" ...`',
            );

            return;
        }
        if (count($options) < 2) {
            $this->slackClient->postEphemeral(
                channel: $this->channel,
                user: $this->user,
                text: 'You need to specify at least two options.'
                    . 'For example: `/gibopinion "Title" "Option 1" "Option 2" ...`',
            );

            return;
        }
        if (count($options) > 9) {
            $this->slackClient->postEphemeral(
                channel: $this->channel,
                user: $this->user,
                text: 'You can specify a maximum of 9 options.',
            );

            return;
        }

        $poll = $pollsTable->newEntity([
            'user_id' => $userService->getOrCreateUser($this->user)->id,
            'title' => $title,
            'type' => str_contains($this->text, '--single') ? Poll::TYPE_SINGLE : Poll::TYPE_MULTIPLE,
            'status' => Poll::STATUS_ACTIVE,
            'anonymous' => str_contains($this->text, '--anonymous'),
        ], [
            'accessibleFields' => [
                'user_id' => true,
                'title' => true,
                'type' => true,
                'status' => true,
                'anonymous' => true,
            ],
        ]);
        $pollsTable->saveOrFail($poll);

        foreach ($options as $option) {
            $pollOption = $pollOptionsTable->newEntity([
                'poll_id' => $poll->id,
                'title' => $option,
            ], [
                'accessibleFields' => [
                    'poll_id' => true,
                    'title' => true,
                ],
            ]);
            $pollOptionsTable->saveOrFail($pollOption);
        }

        $poll = $pollsTable->find()
            ->where(['Polls.id' => $poll->id])
            ->contain([
                'PollOptions' => [
                    'PollResponses' => [
                        'Users',
                    ],
                ],
                'Users',
            ])
            ->firstOrFail();

        $pollService->createPoll($poll, $this->channel);
    }

    /**
     * @return void
     */
    protected function triage(): void
    {
        $triageService = new TriageService();

        match (explode(' ', $this->text)[0]) {
            '', 'help' => $this->sendTriageHelp(),
            'status' => $triageService->sendStatus($this->channel, $this->user),
            'edit' => $triageService->openEditModal($this->channel, $this->user, $this->viewId),
            'assign' => $this->assignTriage($triageService),
            'remove' => $triageService->removeRotation($this->channel, $this->user),
            default => $this->slackClient->postEphemeral(
                channel: $this->channel,
                user: $this->user,
                text: 'Unknown command: `/gibtriage ' . $this->text . '`. Try `/gibtriage help`.',
            ),
        };
    }

    /**
     * @param \App\Service\TriageService $triageService The triage service.
     * @return void
     */
    protected function assignTriage(TriageService $triageService): void
    {
        if ($this->text === 'assign') {
            $triageService->reassign($this->channel, $this->user);

            return;
        }

        if (!preg_match('/^assign <@(\w+)/', $this->text, $matches)) {
            $this->slackClient->postEphemeral(
                channel: $this->channel,
                user: $this->user,
                text: 'Mention someone to assign, for example `/gibtriage assign @someone`.',
            );

            return;
        }

        $triageService->assignUser($this->channel, $this->user, $matches[1]);
    }

    /**
     * @return void
     */
    protected function sendTriageHelp(): void
    {
        $message = 'Usage: `/gibtriage <command>`' . PHP_EOL;
        $message .= PHP_EOL;
        $message .= 'Available commands:' . PHP_EOL;
        $message .= '`help` - Show this help' . PHP_EOL;
        $message .= '`add` - Add a triage rotation to this channel' . PHP_EOL;
        $message .= '`status` - Show who\'s on triage and who\'s in the rotation' . PHP_EOL;
        $message .= '`edit` - Change the members, time zone and user group' . PHP_EOL;
        $message .= '`assign` - Pick someone else for this week' . PHP_EOL;
        $message .= '`assign @someone` - Put someone on triage this week' . PHP_EOL;
        $message .= '`remove` - Remove the triage rotation';

        $this->slackClient->postEphemeral(
            channel: $this->channel,
            user: $this->user,
            text: $message,
        );
    }
}
