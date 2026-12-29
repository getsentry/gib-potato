<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\I18n\DateTime;
use Cake\ORM\Entity;
use Cake\ORM\Locator\LocatorAwareTrait;

/**
 * User Entity
 *
 * @property string $id
 * @property int|null $progression_id
 * @property string $status
 * @property string $role
 * @property string $slack_user_id
 * @property string $slack_name
 * @property string|null $slack_email
 * @property string $slack_picture
 * @property string|null $slack_time_zone
 * @property bool|null $slack_is_bot
 * @property int|null $birthday_day
 * @property int|null $birthday_month
 * @property string|null $hub
 * @property array|null $notifications
 * @property \Cake\I18n\DateTime|null $created
 * @property \Cake\I18n\DateTime|null $modified
 *
 * @property \App\Model\Entity\Message[] $messages_sent
 * @property \App\Model\Entity\Message[] $messages_received
 * @property \App\Model\Entity\Poll[] $polls
 * @property \App\Model\Entity\PollResponse[] $poll_responses
 * @property \App\Model\Entity\Progression $progression
 * @property \App\Model\Entity\Purchase[] $purchases
 * @property \App\Model\Entity\ApiToken $api_token
 */
class User extends Entity
{
    use LocatorAwareTrait;

    /**
     * Fields that can be mass assigned using newEntity() or patchEntity().
     *
     * Note that when '*' is set to true, this allows all unspecified fields to
     * be mass assigned. For security purposes, it is advised to set '*' to false
     * (or remove it), and explicitly make individual fields accessible as needed.
     *
     * @var array<string, bool>
     */
    protected array $_accessible = [
        '*' => false,
    ];

    public const string STATUS_ACTIVE = 'active';
    public const string STATUS_DELETED = 'deleted';

    public const string ROLE_ROOT = 'root';
    public const string ROLE_ADMIN = 'admin';
    public const string ROLE_USER = 'user';
    public const string ROLE_SERVICE = 'service';

    /**
     * @param array<string, bool>|null $notifications The user's notification settings.
     * @return array<string, bool>
     */
    protected function _getNotifications(?array $notifications = []): array
    {
        $defaults = [
            'sent' => true,
            'received' => true,
            'too_good_to_go' => false,
        ];

        if (empty($notifications)) {
            return $defaults;
        }

        return array_merge($defaults, $notifications);
    }

    /**
     * @param string|null $slackTimeZone
     * @return string
     */
    protected function _getSlackTimeZone(?string $slackTimeZone): string
    {
        return $slackTimeZone ?? 'UTC';
    }

    /**
     * @return int
     */
    public function potatoSent(): int
    {
        $messagesTable = $this->fetchTable('Messages');

        $query = $messagesTable->find();
        $result = $query
            ->select([
                'sent' => $query->func()->sum('amount'),
            ])
            ->where([
                'sender_user_id' => $this->id,
                'type' => Message::TYPE_POTATO,
            ])
            ->first();

        return (int)$result->sent;
    }

    /**
     * @return int
     */
    public function potatoReceived(): int
    {
        $messagesTable = $this->fetchTable('Messages');

        $query = $messagesTable->find();
        $result = $query
            ->select([
                'received' => $query->func()->sum('amount'),
            ])
            ->where([
                'receiver_user_id' => $this->id,
                'type' => Message::TYPE_POTATO,
            ])
            ->first();

        return (int)$result->received;
    }

    /**
     * @return int
     */
    public function potatoSentToday(): int
    {
        $messagesTable = $this->fetchTable('Messages');

        $query = $messagesTable->find();
        $result = $query
            ->select([
                'sent' => $query->func()->sum('amount'),
            ])
            ->where([
                'sender_user_id' => $this->id,
                'type' => Message::TYPE_POTATO,
                'created >=' => $this->getStartOfDay(),
            ])
            ->first();

        return (int)$result->sent;
    }

    /**
     * @return int
     */
    public function potatoReceivedToday(): int
    {
        $messagesTable = $this->fetchTable('Messages');

        $query = $messagesTable->find();
        $result = $query
            ->select([
                'received' => $query->func()->sum('amount'),
            ])
            ->where([
                'receiver_user_id' => $this->id,
                'type' => Message::TYPE_POTATO,
                'created >=' => $this->getStartOfDay(),
            ])
            ->first();

        return (int)$result->received;
    }

    /**
     * @return int
     */
    public function potatoLeftToday(): int
    {
        $messagesTable = $this->fetchTable('Messages');

        $query = $messagesTable->find();
        $result = $query
            ->select([
                'sent' => $query->func()->sum('amount'),
            ])
            ->where([
                'sender_user_id' => $this->id,
                'type' => Message::TYPE_POTATO,
                'created >=' => $this->getStartOfDay(),
            ])
            ->first();

        return Message::MAX_AMOUNT - (int)$result->sent;
    }

    /**
     * @return string
     */
    public function potatoResetInHours(): string
    {
        $userTime = DateTime::now($this->slack_time_zone);
        $userEndOfDay = $userTime->endOfDay();

        return (string)$userTime->diff($userEndOfDay)->h;
    }

    /**
     * @return string
     */
    public function potatoResetInMinutes(): string
    {
        $userTime = DateTime::now($this->slack_time_zone);
        $userEndOfDay = $userTime->endOfDay();

        return (string)$userTime->diff($userEndOfDay)->i;
    }

    /**
     * @return int
     */
    public function spendablePotato(): int
    {
        $purchasesTable = $this->fetchTable('Purchases');

        $recentQuery = $purchasesTable->find();
        $recentResult = $recentQuery
            ->select([
                'spent' => $recentQuery->func()->sum('price'),
            ])
            ->where([
                'user_id' => $this->id,
                'created >=' => DateTime::now('UTC')->subDays(90),
            ])
            ->first();

        $totalQuery = $purchasesTable->find();
        $totalResult = $totalQuery
            ->select([
                'spent' => $totalQuery->func()->sum('price'),
            ])
            ->where([
                'user_id' => $this->id,
            ])
            ->first();

        $recentSpent = (int)$recentResult->spent;
        $totalSpent = (int)$totalResult->spent;
        $remainingQuota = 500 - $recentSpent;
        $remainingBalance = $this->potatoReceived() - $totalSpent;

        return max(0, min($remainingQuota, $remainingBalance));
    }

    /**
     * @return bool
     */
    public function hasGoogleAccount(): bool
    {
        $googleAccountsTable = $this->fetchTable('GoogleAccounts');

        return $googleAccountsTable->exists(['user_id' => $this->id]);
    }

    /**
     * @return \Cake\I18n\DateTime
     */
    public function getStartOfDay(): DateTime
    {
        $userTime = DateTime::now($this->slack_time_zone);
        $utcTime = DateTime::now('UTC');

        $utcOffset = $userTime->getOffset($utcTime);

        $startOfDayUser = $userTime->startOfDay()->subSeconds($utcOffset);

        return $startOfDayUser;
    }

    /**
     * @return \Cake\I18n\DateTime
     */
    public function getEndOfDay(): DateTime
    {
        $userTime = DateTime::now($this->slack_time_zone);
        $utcTime = DateTime::now('UTC');

        $utcOffset = $userTime->getOffset($utcTime);

        $endOfDayUser = $userTime->endOfDay()->subSeconds($utcOffset);

        return $endOfDayUser;
    }
}
