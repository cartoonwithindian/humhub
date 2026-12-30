<?php

namespace humhub\modules\alumni\models;

use humhub\components\ActiveRecord;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;

/**
 * @property int $id
 * @property string $name
 * @property string|null $focus
 * @property string|null $description
 * @property int|null $space_id
 * @property int|null $leader_user_id
 * @property string $status
 * @property int $sort_order
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property-read Space|null $space
 * @property-read User|null $leader
 * @property-read ClubPosition[] $positions
 */
class Club extends ActiveRecord
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';

    public const STATUSES = [
        self::STATUS_ACTIVE,
        self::STATUS_INACTIVE,
    ];

    public static function tableName()
    {
        return 'alumni_club';
    }

    public function rules()
    {
        return [
            [['name'], 'required'],
            [['name'], 'trim'],
            [['name'], 'string', 'max' => 100],
            [['name'], 'unique'],
            [['focus'], 'trim'],
            [['focus'], 'string', 'max' => 120],
            [['description'], 'string'],
            [['space_id', 'leader_user_id', 'sort_order'], 'integer'],
            [['space_id'], 'unique'],
            [['status'], 'default', 'value' => self::STATUS_ACTIVE],
            [['status'], 'in', 'range' => self::STATUSES],
            [['sort_order'], 'default', 'value' => 100],
            [['space_id'], 'exist', 'targetClass' => Space::class, 'targetAttribute' => ['space_id' => 'id'], 'skipOnEmpty' => true],
            [['leader_user_id'], 'exist', 'targetClass' => User::class, 'targetAttribute' => ['leader_user_id' => 'id'], 'skipOnEmpty' => true],
        ];
    }

    public function attributeLabels()
    {
        return [
            'name' => 'Club Name',
            'focus' => 'Focus Area',
            'description' => 'Description',
            'space_id' => 'HumHub Space',
            'leader_user_id' => 'Club Leader',
            'status' => 'Status',
            'sort_order' => 'Sort Order',
        ];
    }

    public function getSpace()
    {
        return $this->hasOne(Space::class, ['id' => 'space_id']);
    }

    public function getLeader()
    {
        return $this->hasOne(User::class, ['id' => 'leader_user_id']);
    }

    public function getPositions()
    {
        return $this->hasMany(ClubPosition::class, ['club_id' => 'id']);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function getStatusLabel(): string
    {
        return $this->isActive() ? 'Active' : 'Inactive';
    }

    public function getPosition(string $position): ?ClubPosition
    {
        foreach ($this->positions as $clubPosition) {
            if ($clubPosition->position === $position) {
                return $clubPosition;
            }
        }

        return null;
    }
}
