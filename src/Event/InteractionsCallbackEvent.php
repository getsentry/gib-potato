<?php
declare(strict_types=1);

namespace App\Event;

use App\Model\Entity\Poll;
use App\Model\Table\PollOptionsTable;
use App\Model\Table\PollResponsesTable;
use App\Model\Table\PollsTable;
use App\Service\PollService;
use App\Service\TriageService;
use App\Service\UserService;

class InteractionsCallbackEvent extends AbstractEvent
{
    protected readonly string $user;
    protected readonly string $channel;
    protected readonly string $actionId;
    protected readonly string $responseUrl;
    protected readonly string $triggerId;
    protected readonly string $viewId;
    protected readonly ?string $value;
    protected readonly ?string $selectOptionValue;

    protected readonly UserService $userService;
    protected readonly PollService $pollService;
    protected readonly TriageService $triageService;

    protected readonly PollsTable $pollsTable;
    protected readonly PollOptionsTable $pollOptionsTable;
    protected readonly PollResponsesTable $pollResponsesTable;

    /**
     * Constructor
     *
     * @param array $event Event data.
     */
    public function __construct(array $event)
    {
        parent::__construct();

        $this->type = self::TYPE_INTERACTIONS_CALLBACK;
        $this->user = $event['user'];
        $this->channel = $event['channel'] ?? '';
        $this->actionId = $event['action_id'];
        $this->responseUrl = $event['response_url'];
        $this->triggerId = $event['trigger_id'];
        $this->viewId = $event['view_id'] ?? '';

        $this->value = $event['value'] ?? null;
        $this->selectOptionValue = $event['select_option_value'] ?? null;

        $this->userService = new UserService();
        $this->pollService = new PollService();
        $this->triageService = new TriageService();

        $this->pollsTable = $this->fetchTable('Polls');
        $this->pollOptionsTable = $this->fetchTable('PollOptions');
        $this->pollResponsesTable = $this->fetchTable('PollResponses');
    }

    /**
     * @inheritDoc
     */
    public function process(): void
    {
        if ($this->value === 'poll-vote') {
            $this->vote();

            return;
        }

        if ($this->selectOptionValue === 'poll-close') {
            $this->close();

            return;
        }

        if ($this->selectOptionValue === 'poll-reopen') {
            $this->reopen();

            return;
        }

        if ($this->selectOptionValue === 'poll-delete') {
            $this->delete();

            return;
        }

        if ($this->actionId === 'triage-assign-now') {
            $this->triageService->assignNow($this->channel, $this->user, $this->responseUrl);

            return;
        }

        if ($this->actionId === 'triage-edit') {
            $this->triageService->openEditModal($this->channel, $this->user, $this->viewId);

            return;
        }

        if ($this->actionId === 'triage-assign') {
            $this->triageService->reassign($this->channel, $this->user, $this->responseUrl);

            return;
        }

        if ($this->actionId === 'triage-remove') {
            $this->triageService->removeRotation($this->channel, $this->user, $this->responseUrl);

            return;
        }
    }

    /**
     * @return void
     */
    protected function vote(): void
    {
        $pollOption = $this->pollOptionsTable->find()
            ->where([
                'id' => $this->actionId,
            ])
            ->firstOrFail();

        $userId = $this->userService->getOrCreateUser($this->user)->id;

        $existingPollResponse = $this->pollResponsesTable->find()
            ->where([
                'user_id' => $userId,
                'poll_option_id' => $pollOption->id,
            ])
            ->first();

        if (empty($existingPollResponse)) {
            $poll = $this->pollsTable->get($pollOption->poll_id);

            if ($poll->type === Poll::TYPE_SINGLE) {
                $otherOptionIds = $this->pollOptionsTable->find()
                    ->where(['poll_id' => $pollOption->poll_id])
                    ->all()
                    ->extract('id')
                    ->toList();

                $this->pollResponsesTable->deleteAll([
                    'user_id' => $userId,
                    'poll_option_id IN' => $otherOptionIds,
                ]);
            }

            $pollResponse = $this->pollResponsesTable->newEntity([
                'user_id' => $userId,
                'poll_option_id' => $pollOption->id,
            ], [
                'accessibleFields' => [
                    'user_id' => true,
                    'poll_option_id' => true,
                ],
            ]);
            $this->pollResponsesTable->saveOrFail($pollResponse);
        } else {
            $this->pollResponsesTable->deleteOrFail($existingPollResponse);
        }

        $poll = $this->pollsTable->find()
            ->where(['Polls.id' => $pollOption->poll_id])
            ->contain([
                'PollOptions' => [
                    'PollResponses' => [
                        'Users',
                    ],
                ],
                'Users',
            ])
            ->firstOrFail();

        $this->pollService->updatePoll($poll, $this->responseUrl);
    }

    /**
     * @return void
     */
    protected function close(): void
    {
        $poll = $this->pollsTable->find()
            ->where(['id' => $this->actionId])
            ->firstOrFail();

        if ($poll->user_id !== $this->userService->getOrCreateUser($this->user)->id) {
            $this->pollService->triggerPollModal($this->triggerId);

            return;
        }

        $poll = $this->pollsTable->patchEntity($poll, [
            'status' => Poll::STATUS_CLOSED,
        ], [
            'accessibleFields' => [
                'status' => true,
            ],
        ]);
        $this->pollsTable->saveOrFail($poll);

        $poll = $this->pollsTable->find()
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

        $this->pollService->updatePoll($poll, $this->responseUrl);
    }

    /**
     * @return void
     */
    protected function reopen(): void
    {
        $poll = $this->pollsTable->find()
            ->where(['id' => $this->actionId])
            ->firstOrFail();

        if ($poll->user_id !== $this->userService->getOrCreateUser($this->user)->id) {
            $this->pollService->triggerPollModal($this->triggerId);

            return;
        }

        $poll = $this->pollsTable->patchEntity($poll, [
            'status' => Poll::STATUS_ACTIVE,
        ], [
            'accessibleFields' => [
                'status' => true,
            ],
        ]);
        $this->pollsTable->saveOrFail($poll);

        $poll = $this->pollsTable->find()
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

        $this->pollService->updatePoll($poll, $this->responseUrl);
    }

    /**
     * @return void
     */
    protected function delete(): void
    {
        $poll = $this->pollsTable->find()
            ->where(['id' => $this->actionId])
            ->firstOrFail();

        if ($poll->user_id !== $this->userService->getOrCreateUser($this->user)->id) {
            $this->pollService->triggerPollModal($this->triggerId);

            return;
        }

        $this->pollsTable->deleteOrFail($poll);

        $this->pollService->deletePoll($poll, $this->responseUrl);
    }
}
