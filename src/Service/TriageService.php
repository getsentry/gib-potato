<?php
declare(strict_types=1);

namespace App\Service;

use App\Http\Client;
use App\Http\SlackClient;
use App\Model\Entity\TriageAssignment;
use App\Model\Entity\TriageRotation;
use App\Model\Entity\TriageRotationMember;
use App\Model\Entity\User;
use App\Model\Table\TriageAssignmentsTable;
use App\Model\Table\TriageRotationMembersTable;
use App\Model\Table\TriageRotationsTable;
use App\Model\Table\UsersTable;
use Cake\Chronos\Chronos;
use Cake\I18n\Date;
use Cake\ORM\Locator\LocatorAwareTrait;
use function Sentry\captureMessage;
use function Sentry\withScope;

class TriageService
{
    use LocatorAwareTrait;

    public const int TARGET_HOUR = 9;

    protected const int WINDOW_WEEKS = 52;
    protected const string TOPIC_PATTERN = '/^On triage: <@\w+>( \| )?/';
    protected const array TIME_ZONES = [
        'Europe/Vienna' => 'Vienna',
        'America/Toronto' => 'Toronto',
        'America/Los_Angeles' => 'San Francisco',
    ];

    protected readonly SlackClient $slackClient;
    protected readonly GoogleCalendarService $calendarService;
    protected readonly UserService $userService;
    protected readonly TriageRotationsTable $TriageRotations;
    protected readonly TriageRotationMembersTable $TriageRotationMembers;
    protected readonly TriageAssignmentsTable $TriageAssignments;
    protected readonly UsersTable $Users;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->slackClient = new SlackClient();
        $this->calendarService = new GoogleCalendarService();
        $this->userService = new UserService();
        $this->TriageRotations = $this->fetchTable('TriageRotations');
        $this->TriageRotationMembers = $this->fetchTable('TriageRotationMembers');
        $this->TriageAssignments = $this->fetchTable('TriageAssignments');
        $this->Users = $this->fetchTable('Users');
    }

    /**
     * @param string $slackChannelId The channel.
     * @param string $slackUserId The user who saved the modal.
     * @param array $memberSlackUserIds The selected members.
     * @param string $timeZone The selected time zone.
     * @param string $userGroupHandle The handle of the Slack user group to keep in sync, empty for none.
     * @return void
     */
    public function createRotation(
        string $slackChannelId,
        string $slackUserId,
        array $memberSlackUserIds,
        string $timeZone,
        string $userGroupHandle,
    ): void {
        $createdBy = $this->userService->getOrCreateUser($slackUserId);

        if ($this->TriageRotations->exists(['slack_channel_id' => $slackChannelId])) {
            $this->slackClient->postEphemeralBlocks(
                channel: $slackChannelId,
                user: $createdBy->slack_user_id,
                blocks: json_encode($this->getMessageBlocks('This channel already has a triage rotation.', [
                    $this->getButton('triage-edit', 'Edit', 'primary'),
                    $this->getRemoveButton(),
                ])),
            );

            return;
        }

        $userGroupId = $this->findUserGroupId($userGroupHandle);
        if ($userGroupId === false) {
            $this->slackClient->postEphemeral(
                channel: $slackChannelId,
                user: $createdBy->slack_user_id,
                text: $this->getUserGroupNotFoundError($userGroupHandle),
            );

            return;
        }

        $members = $this->getOrCreateUsers($memberSlackUserIds);
        $this->saveRotation($slackChannelId, $createdBy, $members, $timeZone, $userGroupId);
        $linkSent = $this->notifyAddedMembers($slackChannelId, $createdBy, $members);

        $message = 'The triage rotation for <#' . $slackChannelId . '> has been created. '
            . 'The first person will be assigned on ' . $this->getFirstMonday($timeZone)->format('l, M j') . ' '
            . 'at ' . self::TARGET_HOUR . ':00, then every Monday at ' . self::TARGET_HOUR . ':00 (' . $timeZone . ').';
        if ($linkSent) {
            $message .= ' All members have been notified to connect their Google Calendar.';
        }
        $message .= PHP_EOL . '*Members:* ' . $this->mentions($members);
        if ($userGroupId !== null) {
            $message .= PHP_EOL . '*User group:* <!subteam^' . $userGroupId . '>';
        }

        $this->slackClient->postEphemeralBlocks(
            channel: $slackChannelId,
            user: $createdBy->slack_user_id,
            blocks: json_encode($this->getMessageBlocks($message, [
                $this->getButton('triage-assign-now', 'Assign someone now', 'primary'),
                $this->getButton('triage-edit', 'Edit'),
                $this->getRemoveButton(),
            ])),
        );
    }

    /**
     * @param string $slackChannelId The channel.
     * @param string $slackUserId The user who saved the modal.
     * @param array $memberSlackUserIds The selected members.
     * @param string $timeZone The selected time zone.
     * @param string $userGroupHandle The handle of the Slack user group to keep in sync, empty for none.
     * @return void
     */
    public function updateRotation(
        string $slackChannelId,
        string $slackUserId,
        array $memberSlackUserIds,
        string $timeZone,
        string $userGroupHandle,
    ): void {
        $rotation = $this->getRotation($slackChannelId);

        $error = $this->getPermissionError($rotation, $slackUserId);
        if ($error !== null) {
            $this->slackClient->postEphemeral(
                channel: $slackChannelId,
                user: $slackUserId,
                text: $error,
            );

            return;
        }

        $userGroupId = $this->findUserGroupId($userGroupHandle);
        if ($userGroupId === false) {
            $this->slackClient->postEphemeral(
                channel: $slackChannelId,
                user: $slackUserId,
                text: $this->getUserGroupNotFoundError($userGroupHandle),
            );

            return;
        }

        $members = $this->getOrCreateUsers($memberSlackUserIds);
        $addedMembers = $this->updateMembers($rotation, $members);
        $this->notifyAddedMembers($slackChannelId, $rotation->user, $addedMembers);

        $previousUserGroupId = $rotation->slack_usergroup_id;
        $rotation = $this->TriageRotations->patchEntity($rotation, [
            'time_zone' => $timeZone,
            'slack_usergroup_id' => $userGroupId,
        ], [
            'accessibleFields' => [
                'time_zone' => true,
                'slack_usergroup_id' => true,
            ],
        ]);
        $this->TriageRotations->saveOrFail($rotation);

        // Fill a newly set user group with whoever is on triage right now
        if ($userGroupId !== $previousUserGroupId) {
            $assignment = $this->getAssignment($rotation, $this->getCurrentWeekStart($rotation));
            if ($assignment !== null) {
                $this->updateUserGroup($rotation, $assignment->user);
            }
        }

        $this->slackClient->postEphemeral(
            channel: $slackChannelId,
            user: $slackUserId,
            text: 'The triage rotation for <#' . $slackChannelId . '> has been updated.',
        );
    }

    /**
     * @param string $slackChannelId The channel.
     * @param string $slackUserId The user who ran the command.
     * @param string|null $responseUrl The response URL of the message to replace.
     * @return void
     */
    public function removeRotation(string $slackChannelId, string $slackUserId, ?string $responseUrl = null): void
    {
        $rotation = $this->getRotation($slackChannelId);

        $error = $this->getPermissionError($rotation, $slackUserId);
        if ($error !== null) {
            $this->slackClient->postEphemeral(
                channel: $slackChannelId,
                user: $slackUserId,
                text: $error,
            );

            return;
        }

        $this->TriageRotations->deleteOrFail($rotation);
        $this->updateTopic($rotation, null);

        $text = 'The triage rotation for <#' . $slackChannelId . '> has been removed.';

        if ($responseUrl === null) {
            $this->slackClient->postEphemeral(
                channel: $slackChannelId,
                user: $slackUserId,
                text: $text,
            );

            return;
        }

        $this->replaceOriginal($responseUrl, [
            'replace_original' => true,
            'text' => $text,
        ]);
    }

    /**
     * @param string $slackChannelId The channel.
     * @param string $slackUserId The user who ran the command.
     * @return void
     */
    public function sendStatus(string $slackChannelId, string $slackUserId): void
    {
        $rotation = $this->getRotation($slackChannelId);

        if ($rotation === null) {
            $this->slackClient->postEphemeral(
                channel: $slackChannelId,
                user: $slackUserId,
                text: 'This channel doesn\'t have a triage rotation. Add one with `/gibtriage add`.',
            );

            return;
        }

        $this->slackClient->postEphemeralBlocks(
            channel: $slackChannelId,
            user: $slackUserId,
            blocks: json_encode($this->getStatusBlocks($rotation)),
        );
    }

    /**
     * @param string $slackChannelId The channel.
     * @param string $slackUserId The user who ran the command.
     * @param string $viewId The loading modal to replace.
     * @return void
     */
    public function openEditModal(string $slackChannelId, string $slackUserId, string $viewId): void
    {
        $rotation = $this->getRotation($slackChannelId);

        $error = $this->getPermissionError($rotation, $slackUserId);
        if ($error !== null) {
            $this->slackClient->updateView($viewId, $this->getMessageView($error));

            return;
        }

        $this->slackClient->updateView($viewId, $this->getEditView($rotation));
    }

    /**
     * @param string $slackChannelId The channel.
     * @param string $slackUserId The user who ran the command.
     * @param string|null $responseUrl The response URL of the status message to update.
     * @return void
     */
    public function reassign(string $slackChannelId, string $slackUserId, ?string $responseUrl = null): void
    {
        $rotation = $this->getRotation($slackChannelId);

        $error = $this->getPermissionError($rotation, $slackUserId);
        if ($error !== null) {
            $this->slackClient->postEphemeral(
                channel: $slackChannelId,
                user: $slackUserId,
                text: $error,
            );

            return;
        }

        $error = $this->assignWeek($rotation, $this->getCurrentWeekStart($rotation), true);
        if ($error !== null) {
            $this->slackClient->postEphemeral(
                channel: $slackChannelId,
                user: $slackUserId,
                text: $error,
            );

            return;
        }

        if ($responseUrl !== null) {
            $this->replaceOriginal($responseUrl, [
                'replace_original' => true,
                'blocks' => $this->getStatusBlocks($rotation),
            ]);
        }
    }

    /**
     * @param string $slackChannelId The channel.
     * @param string $slackUserId The user who ran the command.
     * @param string $assigneeSlackUserId The member to put on triage.
     * @return void
     */
    public function assignUser(string $slackChannelId, string $slackUserId, string $assigneeSlackUserId): void
    {
        $rotation = $this->getRotation($slackChannelId);

        $error = $this->getPermissionError($rotation, $slackUserId);
        if ($error !== null) {
            $this->slackClient->postEphemeral(
                channel: $slackChannelId,
                user: $slackUserId,
                text: $error,
            );

            return;
        }

        $user = null;
        foreach ($this->getMemberUsers($rotation) as $member) {
            if ($member->slack_user_id === $assigneeSlackUserId) {
                $user = $member;
            }
        }

        if ($user === null) {
            $this->slackClient->postEphemeral(
                channel: $slackChannelId,
                user: $slackUserId,
                text: '<@' . $assigneeSlackUserId . '> isn\'t in the triage rotation.',
            );

            return;
        }

        $this->saveAssignment($rotation, $user, $this->getCurrentWeekStart($rotation));
    }

    /**
     * @param string $slackChannelId The channel.
     * @param string $slackUserId The user who clicked the button.
     * @param string $responseUrl The response URL of the message to replace.
     * @return void
     */
    public function assignNow(string $slackChannelId, string $slackUserId, string $responseUrl): void
    {
        $rotation = $this->getRotation($slackChannelId);

        $error = $this->getPermissionError($rotation, $slackUserId);
        if ($error !== null) {
            $this->slackClient->postEphemeral(
                channel: $slackChannelId,
                user: $slackUserId,
                text: $error,
            );

            return;
        }

        $error = $this->assignWeek($rotation, $this->getCurrentWeekStart($rotation), true);
        if ($error !== null) {
            $this->slackClient->postEphemeral(
                channel: $slackChannelId,
                user: $slackUserId,
                text: $error,
            );

            return;
        }

        $message = 'The triage rotation for <#' . $slackChannelId . '> has been created. '
            . 'A new person will be assigned every Monday at ' . self::TARGET_HOUR . ':00 '
            . '(' . $rotation->time_zone . ').' . PHP_EOL
            . '*Members:* ' . $this->mentions($this->getMemberUsers($rotation));

        $this->replaceOriginal($responseUrl, [
            'replace_original' => true,
            'blocks' => $this->getMessageBlocks($message, [
                $this->getButton('triage-edit', 'Edit'),
                $this->getRemoveButton(),
            ]),
        ]);
    }

    /**
     * @param \App\Model\Entity\TriageRotation $rotation The rotation.
     * @param \Cake\I18n\Date $weekStart The Monday of the week.
     * @param bool $replace Whether to replace the week's assignee.
     * @return string|null Why nobody could be assigned, null otherwise.
     */
    public function assignWeek(TriageRotation $rotation, Date $weekStart, bool $replace = false): ?string
    {
        $current = $this->getAssignment($rotation, $weekStart);
        if ($current !== null && !$replace) {
            return null;
        }

        $members = $this->TriageRotationMembers->find()
            ->where(['triage_rotation_id' => $rotation->id])
            ->contain('Users')
            ->all()
            ->indexBy('user_id')
            ->toArray();

        $outOfOffice = [];
        $unreadable = [];
        foreach ($members as $member) {
            $isOutOfOffice = $this->calendarService->isOutOfOffice($member->user, $weekStart);
            if ($isOutOfOffice === null) {
                $unreadable[] = $member->user;
            } elseif ($isOutOfOffice) {
                $outOfOffice[] = $member->user_id;
            }
        }

        if ($unreadable !== []) {
            foreach ($unreadable as $user) {
                $this->calendarService->sendConnectMessage(
                    $user,
                    'You\'re in the triage rotation in <#' . $rotation->slack_channel_id . '>. '
                        . 'Please connect your Google Calendar.',
                );
            }

            return 'I couldn\'t assign anyone to triage in <#' . $rotation->slack_channel_id . '> this week, because '
                . 'I couldn\'t read the Google Calendar of ' . $this->mentions($unreadable) . '. '
                . 'I sent them a new link.';
        }

        $candidates = [];
        foreach ($members as $userId => $member) {
            if (!in_array($userId, $outOfOffice, true)) {
                $candidates[$userId] = $member;
            }
        }

        // Replacing always picks someone else
        if ($current !== null) {
            unset($candidates[$current->user_id]);
            if ($candidates === []) {
                return 'Nobody else is available for triage in <#' . $rotation->slack_channel_id . '> this week.';
            }
        }

        // Nobody is on triage twice in a row, unless nobody else is available
        $previous = $this->getAssignment($rotation, $weekStart->subWeeks(1));
        if ($previous !== null && count($candidates) > 1) {
            unset($candidates[$previous->user_id]);
        }

        $userId = $this->selectAssignee($this->getCandidateStats($rotation, $candidates, $weekStart));
        if ($userId === null) {
            return 'I couldn\'t assign anyone to triage in <#' . $rotation->slack_channel_id . '> this week, '
                . 'because everyone is out of office.';
        }

        $this->saveAssignment($rotation, $members[$userId]->user, $weekStart);

        return null;
    }

    /**
     * @param \App\Model\Entity\TriageRotation $rotation The rotation.
     * @param string $text The message.
     * @return void
     */
    public function notifyCreator(TriageRotation $rotation, string $text): void
    {
        $createdBy = $this->Users->get($rotation->user_id);

        $this->slackClient->postMessage(
            channel: $createdBy->slack_user_id,
            text: $text,
        );
    }

    /**
     * @param string $slackChannelId The channel.
     * @return \App\Model\Entity\TriageRotation|null
     */
    protected function getRotation(string $slackChannelId): ?TriageRotation
    {
        return $this->TriageRotations->find()
            ->where(['slack_channel_id' => $slackChannelId])
            ->contain(['Users', 'TriageRotationMembers' => ['Users']])
            ->first();
    }

    /**
     * @param \App\Model\Entity\TriageRotation $rotation The rotation.
     * @param \Cake\I18n\Date $weekStart The Monday of the week.
     * @return \App\Model\Entity\TriageAssignment|null
     */
    protected function getAssignment(TriageRotation $rotation, Date $weekStart): ?TriageAssignment
    {
        return $this->TriageAssignments->find()
            ->where([
                'triage_rotation_id' => $rotation->id,
                'week_start' => $weekStart,
            ])
            ->contain('Users')
            ->first();
    }

    /**
     * @param \App\Model\Entity\TriageRotation $rotation The rotation.
     * @return array
     */
    protected function getMemberUsers(TriageRotation $rotation): array
    {
        return array_map(
            fn(TriageRotationMember $member): User => $member->user,
            $rotation->triage_rotation_members,
        );
    }

    /**
     * @param array $slackUserIds The Slack user IDs.
     * @return array
     */
    protected function getOrCreateUsers(array $slackUserIds): array
    {
        $users = [];
        foreach ($slackUserIds as $slackUserId) {
            $users[] = $this->userService->getOrCreateUser($slackUserId);
        }

        return $users;
    }

    /**
     * @param \App\Model\Entity\TriageRotation|null $rotation The rotation.
     * @param string $slackUserId The user who ran the command.
     * @return string|null The error, null if the user can change the rotation.
     */
    protected function getPermissionError(?TriageRotation $rotation, string $slackUserId): ?string
    {
        if ($rotation === null) {
            return 'This channel doesn\'t have a triage rotation. Add one with `/gibtriage add`.';
        }

        if ($rotation->user->slack_user_id !== $slackUserId) {
            return 'Only <@' . $rotation->user->slack_user_id . '> can change this triage rotation.';
        }

        return null;
    }

    /**
     * @param string $slackChannelId The channel.
     * @param \App\Model\Entity\User $createdBy The user who created the rotation.
     * @param array $members The members.
     * @param string $timeZone The time zone.
     * @param string|null $userGroupId The Slack user group to keep in sync.
     * @return void
     */
    protected function saveRotation(
        string $slackChannelId,
        User $createdBy,
        array $members,
        string $timeZone,
        ?string $userGroupId,
    ): void {
        $rotationMembers = [];
        foreach ($members as $member) {
            $rotationMembers[] = ['user_id' => $member->id];
        }

        $rotation = $this->TriageRotations->newEntity([
            'slack_channel_id' => $slackChannelId,
            'time_zone' => $timeZone,
            'slack_usergroup_id' => $userGroupId,
            'user_id' => $createdBy->id,
            'triage_rotation_members' => $rotationMembers,
        ], [
            'accessibleFields' => [
                'slack_channel_id' => true,
                'time_zone' => true,
                'slack_usergroup_id' => true,
                'user_id' => true,
                'triage_rotation_members' => true,
            ],
            'associated' => [
                'TriageRotationMembers' => [
                    'accessibleFields' => [
                        'user_id' => true,
                    ],
                ],
            ],
        ]);
        $this->TriageRotations->saveOrFail($rotation);
    }

    /**
     * @param \App\Model\Entity\TriageRotation $rotation The rotation.
     * @param array $members The new members.
     * @return array The added members.
     */
    protected function updateMembers(TriageRotation $rotation, array $members): array
    {
        $this->TriageRotationMembers->deleteAll([
            'triage_rotation_id' => $rotation->id,
            'user_id NOT IN' => array_map(fn(User $member): string => $member->id, $members),
        ]);

        $currentUserIds = array_map(
            fn(TriageRotationMember $member): string => $member->user_id,
            $rotation->triage_rotation_members,
        );

        $addedMembers = [];
        foreach ($members as $member) {
            if (in_array($member->id, $currentUserIds, true)) {
                continue;
            }

            $rotationMember = $this->TriageRotationMembers->newEntity([
                'triage_rotation_id' => $rotation->id,
                'user_id' => $member->id,
            ], [
                'accessibleFields' => [
                    'triage_rotation_id' => true,
                    'user_id' => true,
                ],
            ]);
            $this->TriageRotationMembers->saveOrFail($rotationMember);

            $addedMembers[] = $member;
        }

        return $addedMembers;
    }

    /**
     * @param \App\Model\Entity\TriageRotation $rotation The rotation.
     * @param \App\Model\Entity\User $user The user on triage.
     * @param \Cake\I18n\Date $weekStart The Monday of the week.
     * @return void
     */
    protected function saveAssignment(TriageRotation $rotation, User $user, Date $weekStart): void
    {
        $assignment = $this->TriageAssignments->findOrCreate([
            'triage_rotation_id' => $rotation->id,
            'week_start' => $weekStart,
        ], function (TriageAssignment $assignment) use ($user): void {
            $assignment->user_id = $user->id;
        });
        $previousUserId = $assignment->user_id;

        $assignment = $this->TriageAssignments->patchEntity($assignment, [
            'user_id' => $user->id,
        ], [
            'accessibleFields' => [
                'user_id' => true,
            ],
        ]);
        $this->TriageAssignments->saveOrFail($assignment);

        $this->updateTopic($rotation, $user);
        $this->updateUserGroup($rotation, $user);
        $this->slackClient->postMessage(
            channel: $user->slack_user_id,
            text: 'You\'re on triage in <#' . $rotation->slack_channel_id . '> this week. :rotating_light:',
        );

        if ($previousUserId !== $user->id) {
            $previousUser = $this->Users->get($previousUserId);

            $this->slackClient->postMessage(
                channel: $previousUser->slack_user_id,
                text: 'You\'re no longer on triage in <#' . $rotation->slack_channel_id . '> this week.',
            );
        }
    }

    /**
     * @param string $slackChannelId The channel.
     * @param \App\Model\Entity\User $addedBy The user who added the members.
     * @param array $members The added members.
     * @return bool Whether a member was asked to connect their Google Calendar.
     */
    protected function notifyAddedMembers(string $slackChannelId, User $addedBy, array $members): bool
    {
        $linkSent = false;
        foreach ($members as $member) {
            if ($member->hasGoogleAccount()) {
                continue;
            }

            $this->calendarService->sendConnectMessage(
                $member,
                '<@' . $addedBy->slack_user_id . '> added you to the triage rotation in <#' . $slackChannelId . '>. '
                    . 'Please connect your Google Calendar.',
            );
            $linkSent = true;
        }

        return $linkSent;
    }

    /**
     * @param \App\Model\Entity\TriageRotation $rotation The rotation.
     * @param \App\Model\Entity\User|null $user The user on triage, null to remove them from the topic.
     * @return void
     */
    protected function updateTopic(TriageRotation $rotation, ?User $user): void
    {
        $conversation = $this->slackClient->getConversation($rotation->slack_channel_id);
        $currentTopic = $conversation['topic']['value'] ?? '';

        // The person on triage always goes first, the rest of the topic is kept
        $topic = preg_replace(self::TOPIC_PATTERN, '', $currentTopic);
        if ($user !== null) {
            $marker = 'On triage: <@' . $user->slack_user_id . '>';
            if ($topic === '') {
                $topic = $marker;
            } else {
                $topic = $marker . ' | ' . $topic;
            }
        }

        if ($topic === $currentTopic) {
            return;
        }

        $this->slackClient->setTopic(
            channel: $rotation->slack_channel_id,
            topic: $topic,
        );
    }

    /**
     * @param \App\Model\Entity\TriageRotation $rotation The rotation.
     * @param \App\Model\Entity\User $user The user on triage.
     * @return void
     */
    protected function updateUserGroup(TriageRotation $rotation, User $user): void
    {
        if ($rotation->slack_usergroup_id === null) {
            return;
        }

        $this->slackClient->updateUserGroupMembers(
            userGroup: $rotation->slack_usergroup_id,
            users: [$user->slack_user_id],
        );
    }

    /**
     * @param string $handle The user group handle, with or without the leading @.
     * @return string|false|null The user group ID, null if no handle was given, false if no user group has the handle.
     */
    protected function findUserGroupId(string $handle): string|false|null
    {
        $handle = ltrim(trim($handle), '@');
        if ($handle === '') {
            return null;
        }

        foreach ($this->slackClient->getUserGroups() as $userGroup) {
            if ($userGroup['handle'] === $handle) {
                return $userGroup['id'];
            }
        }

        return false;
    }

    /**
     * @param string $handle The user group handle that was not found.
     * @return string
     */
    protected function getUserGroupNotFoundError(string $handle): string
    {
        return 'I couldn\'t find the user group `' . trim($handle) . '`. Nothing was saved.';
    }

    /**
     * @param string $responseUrl The response URL.
     * @param array $data The message data.
     * @return void
     */
    protected function replaceOriginal(string $responseUrl, array $data): void
    {
        $client = new Client();
        $response = $client->post($responseUrl, json_encode($data));
        if ($response->isSuccess()) {
            $json = $response->getJson();

            if ($json['ok'] === false) {
                withScope(function ($scope) use ($json, $data, $responseUrl): void {
                    $scope->setContext('Slack API', [
                        'data' => $data,
                        'slack_response' => $json,
                        'response_url' => $responseUrl,
                    ]);
                    captureMessage('Slack API error: RESPONSE_URL');
                });
            }
        }
    }

    /**
     * @param \App\Model\Entity\TriageRotation $rotation The rotation.
     * @return string
     */
    protected function getStatusMessage(TriageRotation $rotation): string
    {
        $members = $this->getMemberUsers($rotation);

        $notConnected = [];
        foreach ($members as $member) {
            if (!$member->hasGoogleAccount()) {
                $notConnected[] = $member;
            }
        }

        $onTriage = 'Nobody';
        $assignment = $this->getAssignment($rotation, $this->getCurrentWeekStart($rotation));
        if ($assignment !== null) {
            $onTriage = '<@' . $assignment->user->slack_user_id . '>';
        }

        $message = '*Triage rotation for <#' . $rotation->slack_channel_id . '>*' . PHP_EOL;
        $message .= '*On triage:* ' . $onTriage . PHP_EOL;
        $message .= '*Members:* ' . $this->mentions($members) . PHP_EOL;
        if ($rotation->slack_usergroup_id !== null) {
            $message .= '*User group:* <!subteam^' . $rotation->slack_usergroup_id . '>' . PHP_EOL;
        }
        if ($notConnected !== []) {
            $message .= '*Google Calendar not connected:* ' . $this->mentions($notConnected) . PHP_EOL;
        }
        $message .= '*Updated:* Every Monday at ' . self::TARGET_HOUR . ':00 (' . $rotation->time_zone . ')' . PHP_EOL;
        $message .= '*Owner:* <@' . $rotation->user->slack_user_id . '>';

        return $message;
    }

    /**
     * @param \App\Model\Entity\TriageRotation $rotation The rotation.
     * @return array
     */
    protected function getStatusBlocks(TriageRotation $rotation): array
    {
        return $this->getMessageBlocks($this->getStatusMessage($rotation), [
            $this->getButton('triage-edit', 'Edit'),
            $this->getButton('triage-assign', 'Assign someone else'),
            $this->getRemoveButton(),
        ]);
    }

    /**
     * @param string $message The message.
     * @param array $buttons The buttons below the message.
     * @return array
     */
    protected function getMessageBlocks(string $message, array $buttons): array
    {
        return [
            [
                'type' => 'section',
                'text' => [
                    'type' => 'mrkdwn',
                    'text' => $message,
                ],
            ],
            [
                'type' => 'actions',
                'elements' => $buttons,
            ],
        ];
    }

    /**
     * @param string $actionId The action ID.
     * @param string $text The button text.
     * @param string|null $style The button style, primary or danger.
     * @return array
     */
    protected function getButton(string $actionId, string $text, ?string $style = null): array
    {
        $button = [
            'type' => 'button',
            'action_id' => $actionId,
            'text' => [
                'type' => 'plain_text',
                'text' => $text,
            ],
        ];
        if ($style !== null) {
            $button['style'] = $style;
        }

        return $button;
    }

    /**
     * @return array
     */
    protected function getRemoveButton(): array
    {
        $button = $this->getButton('triage-remove', 'Remove', 'danger');
        $button['confirm'] = [
            'title' => [
                'type' => 'plain_text',
                'text' => 'Remove triage rotation',
            ],
            'text' => [
                'type' => 'plain_text',
                'text' => 'This removes the rotation and its history.',
            ],
            'confirm' => [
                'type' => 'plain_text',
                'text' => 'Remove',
            ],
            'deny' => [
                'type' => 'plain_text',
                'text' => 'Cancel',
            ],
            'style' => 'danger',
        ];

        return $button;
    }

    /**
     * @param string $message The message.
     * @return array
     */
    protected function getMessageView(string $message): array
    {
        return [
            'type' => 'modal',
            'title' => [
                'type' => 'plain_text',
                'text' => 'Triage Rotation',
            ],
            'blocks' => [
                [
                    'type' => 'section',
                    'text' => [
                        'type' => 'mrkdwn',
                        'text' => $message,
                    ],
                ],
            ],
        ];
    }

    /**
     * @param \App\Model\Entity\TriageRotation $rotation The rotation.
     * @return array
     */
    protected function getEditView(TriageRotation $rotation): array
    {
        $timeZoneOptions = [];
        foreach (self::TIME_ZONES as $timeZone => $name) {
            $timeZoneOptions[$timeZone] = [
                'text' => [
                    'type' => 'plain_text',
                    'text' => $name,
                ],
                'value' => $timeZone,
            ];
        }

        $userGroupElement = [
            'type' => 'plain_text_input',
            'action_id' => 'user_group',
            'placeholder' => [
                'type' => 'plain_text',
                'text' => '@team-triage',
            ],
        ];
        $userGroupHandle = $this->getUserGroupHandle($rotation);
        if ($userGroupHandle !== null) {
            $userGroupElement['initial_value'] = $userGroupHandle;
        }

        return [
            'type' => 'modal',
            'callback_id' => 'triage_edit',
            'private_metadata' => $rotation->slack_channel_id,
            'title' => [
                'type' => 'plain_text',
                'text' => 'Triage Rotation',
            ],
            'submit' => [
                'type' => 'plain_text',
                'text' => 'Save',
            ],
            'blocks' => [
                [
                    'type' => 'section',
                    'text' => [
                        'type' => 'mrkdwn',
                        'text' => 'Weekly triage rotation for <#' . $rotation->slack_channel_id . '>.',
                    ],
                ],
                [
                    'type' => 'input',
                    'block_id' => 'members',
                    'label' => [
                        'type' => 'plain_text',
                        'text' => 'Members',
                    ],
                    'element' => [
                        'type' => 'multi_users_select',
                        'action_id' => 'members',
                        'placeholder' => [
                            'type' => 'plain_text',
                            'text' => 'Select people',
                        ],
                        'initial_users' => array_map(
                            fn(User $member): string => $member->slack_user_id,
                            $this->getMemberUsers($rotation),
                        ),
                    ],
                ],
                [
                    'type' => 'input',
                    'block_id' => 'time_zone',
                    'label' => [
                        'type' => 'plain_text',
                        'text' => 'Time zone',
                    ],
                    'element' => [
                        'type' => 'static_select',
                        'action_id' => 'time_zone',
                        'placeholder' => [
                            'type' => 'plain_text',
                            'text' => 'Select time zone',
                        ],
                        'options' => array_values($timeZoneOptions),
                        'initial_option' => $timeZoneOptions[$rotation->time_zone],
                    ],
                ],
                [
                    'type' => 'input',
                    'block_id' => 'user_group',
                    'optional' => true,
                    'label' => [
                        'type' => 'plain_text',
                        'text' => 'User group',
                    ],
                    'hint' => [
                        'type' => 'plain_text',
                        'text' => 'The members of this Slack user group are replaced with whoever is on triage.',
                    ],
                    'element' => $userGroupElement,
                ],
            ],
        ];
    }

    /**
     * @param \App\Model\Entity\TriageRotation $rotation The rotation.
     * @return string|null The handle of the rotation's user group, null for none.
     */
    protected function getUserGroupHandle(TriageRotation $rotation): ?string
    {
        if ($rotation->slack_usergroup_id === null) {
            return null;
        }

        foreach ($this->slackClient->getUserGroups() as $userGroup) {
            if ($userGroup['id'] === $rotation->slack_usergroup_id) {
                return '@' . $userGroup['handle'];
            }
        }

        return null;
    }

    /**
     * @param \App\Model\Entity\TriageRotation $rotation The rotation.
     * @param array $candidates The candidates.
     * @param \Cake\I18n\Date $weekStart The Monday of the week.
     * @return array
     */
    protected function getCandidateStats(TriageRotation $rotation, array $candidates, Date $weekStart): array
    {
        $windowStart = $weekStart->subWeeks(self::WINDOW_WEEKS - 1);

        $stats = [];
        foreach ($candidates as $candidate) {
            $from = $this->weekStart($candidate->created->setTimezone($rotation->time_zone));
            if ($from->lessThan($windowStart)) {
                $from = $windowStart;
            }

            $assignments = $this->TriageAssignments->find()
                ->where([
                    'triage_rotation_id' => $rotation->id,
                    'user_id' => $candidate->user_id,
                    'week_start >=' => $from,
                    'week_start <' => $weekStart,
                ])
                ->orderBy(['week_start' => 'DESC'])
                ->all();

            $stats[] = [
                'user_id' => $candidate->user_id,
                'member_weeks' => intdiv($from->diffInDays($weekStart), 7) + 1,
                'assigned_weeks' => $assignments->count(),
                'last_week_start' => $assignments->first()?->week_start,
                'created' => $candidate->created,
            ];
        }

        return $stats;
    }

    /**
     * @param array $stats The candidate stats.
     * @return string|null
     */
    protected function selectAssignee(array $stats): ?string
    {
        if ($stats === []) {
            return null;
        }

        usort($stats, function (array $a, array $b): int {
            $share = $a['assigned_weeks'] * $b['member_weeks'] <=> $b['assigned_weeks'] * $a['member_weeks'];
            if ($share !== 0) {
                return $share;
            }

            $waited = $a['last_week_start']?->toDateString() <=> $b['last_week_start']?->toDateString();
            if ($waited !== 0) {
                return $waited;
            }

            return $a['created'] <=> $b['created'];
        });

        return $stats[0]['user_id'];
    }

    /**
     * @param string $timeZone The rotation's time zone.
     * @return \Cake\Chronos\Chronos
     */
    protected function getFirstMonday(string $timeZone): Chronos
    {
        $localNow = new Chronos(timezone: $timeZone);

        if ($localNow->isMonday() && $localNow->hour < self::TARGET_HOUR) {
            return $localNow;
        }

        return $localNow->next(Chronos::MONDAY);
    }

    /**
     * @param \App\Model\Entity\TriageRotation $rotation The rotation.
     * @return \Cake\I18n\Date
     */
    public function getCurrentWeekStart(TriageRotation $rotation): Date
    {
        return $this->weekStart(new Chronos(timezone: $rotation->time_zone));
    }

    /**
     * @param \Cake\Chronos\Chronos $localTime A time in the rotation's time zone.
     * @return \Cake\I18n\Date
     */
    protected function weekStart(Chronos $localTime): Date
    {
        return new Date($localTime->startOfWeek());
    }

    /**
     * @param array $users The users.
     * @return string
     */
    protected function mentions(array $users): string
    {
        return implode(', ', array_map(fn(User $user): string => '<@' . $user->slack_user_id . '>', $users));
    }
}
