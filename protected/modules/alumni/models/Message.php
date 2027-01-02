<?php

namespace humhub\modules\alumni\models;

use humhub\components\ActiveRecord;
use humhub\modules\alumni\services\BlocklistService;
use humhub\modules\user\models\User;
use Yii;
use yii\db\Expression;
use yii\db\Query;

/**
 * @property int $id
 * @property int $sender_id
 * @property int $recipient_id
 * @property string $body
 * @property string|null $read_at
 * @property string $created_at
 * @property-read User $sender
 * @property-read User $recipient
 */
class Message extends ActiveRecord
{
    public static function tableName()
    {
        return 'alumni_message';
    }

    public function rules()
    {
        return [
            [['sender_id', 'recipient_id', 'body'], 'required'],
            [['sender_id', 'recipient_id'], 'integer'],
            [['body'], 'string', 'min' => 1, 'max' => 5000],
            [['read_at'], 'safe'],
            [['sender_id'], 'exist', 'targetClass' => User::class, 'targetAttribute' => ['sender_id' => 'id']],
            [['recipient_id'], 'exist', 'targetClass' => User::class, 'targetAttribute' => ['recipient_id' => 'id']],
            [['recipient_id'], 'validateRecipient'],
        ];
    }

    public function validateRecipient($attribute): void
    {
        if ((int) $this->sender_id === (int) $this->recipient_id) {
            $this->addError($attribute, 'You cannot send a message to yourself.');
            return;
        }
        $sender = User::findOne(['id' => (int) $this->sender_id]);
        $recipient = User::findOne(['id' => (int) $this->recipient_id]);
        if (BlocklistService::isBlockedBetween($sender, $recipient)) {
            $this->addError($attribute, 'You cannot message this member.');
        }
    }

    public function attributeLabels()
    {
        return ['body' => 'Message'];
    }

    public function getSender()
    {
        return $this->hasOne(User::class, ['id' => 'sender_id']);
    }

    public function getRecipient()
    {
        return $this->hasOne(User::class, ['id' => 'recipient_id']);
    }

    public static function conversationQuery(int $userA, int $userB)
    {
        return static::find()
            ->where([
                'or',
                ['sender_id' => $userA, 'recipient_id' => $userB],
                ['sender_id' => $userB, 'recipient_id' => $userA],
            ])
            ->orderBy(['created_at' => SORT_ASC, 'id' => SORT_ASC]);
    }

    public static function unreadCount(int $userId): int
    {
        $query = static::find()
            ->where(['recipient_id' => $userId, 'read_at' => null]);
        $excluded = BlocklistService::excludedUserIdsForUserId($userId);
        if ($excluded !== []) {
            $query->andWhere(['not in', 'sender_id', $excluded]);
        }
        return (int) $query->count();
    }

    public static function markConversationRead(int $userId, int $otherUserId): void
    {
        static::updateAll(
            ['read_at' => new Expression('NOW()')],
            ['recipient_id' => $userId, 'sender_id' => $otherUserId, 'read_at' => null]
        );
    }

    /**
     * Returns one row per conversation partner ordered by the latest message.
     */
    public static function conversationSummaries(int $userId): array
    {
        $excluded = BlocklistService::excludedUserIdsForUserId($userId);
        $query = (new Query())
            ->select([
                'other_id' => new Expression('IF(sender_id = :uid, recipient_id, sender_id)', [':uid' => $userId]),
                'last_id' => new Expression('MAX(id)'),
                'unread' => new Expression('SUM(CASE WHEN recipient_id = :uid AND read_at IS NULL THEN 1 ELSE 0 END)', [':uid' => $userId]),
            ])
            ->from('alumni_message')
            ->where(['or', ['sender_id' => $userId], ['recipient_id' => $userId]])
            ->groupBy(new Expression('IF(sender_id = :uid, recipient_id, sender_id)', [':uid' => $userId]))
            ->orderBy(['last_id' => SORT_DESC]);
        if ($excluded !== []) {
            $query->andWhere(['not in', 'sender_id', $excluded])->andWhere(['not in', 'recipient_id', $excluded]);
        }
        $rows = $query->all();

        $result = [];
        foreach ($rows as $row) {
            $last = static::findOne(['id' => (int) $row['last_id']]);
            $other = User::findOne(['id' => (int) $row['other_id']]);
            if ($last === null || $other === null || in_array((int) $other->id, $excluded, true)) {
                continue;
            }
            $result[] = [
                'user' => $other,
                'lastMessage' => $last,
                'unread' => (int) $row['unread'],
            ];
        }
        return $result;
    }
}
