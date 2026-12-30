<?php

namespace humhub\modules\alumni\models;

use humhub\components\ActiveRecord;
use humhub\modules\user\models\User;

/**
 * @property int $id
 * @property int $club_id
 * @property int $user_id
 * @property string $position
 * @property int|null $appointed_by
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property-read Club $club
 * @property-read User $user
 * @property-read User|null $appointer
 */
class ClubPosition extends ActiveRecord
{
    public const POSITION_PRESIDENT = 'president';
    public const POSITION_VICE_PRESIDENT = 'vice_president';
    public const POSITION_SECRETARY = 'secretary';
    public const POSITION_TREASURER = 'treasurer';
    public const POSITION_COMMITTEE_MEMBER = 'committee_member';

    public const POSITIONS = [
        self::POSITION_PRESIDENT,
        self::POSITION_VICE_PRESIDENT,
        self::POSITION_SECRETARY,
        self::POSITION_TREASURER,
        self::POSITION_COMMITTEE_MEMBER,
    ];

    /**
     * Positions that can be managed through normal committee assignment endpoints.
     * The president position is only ever changed via the Club Leader workflow.
     */
    public const MANAGED_POSITIONS = [
        self::POSITION_VICE_PRESIDENT,
        self::POSITION_SECRETARY,
        self::POSITION_TREASURER,
        self::POSITION_COMMITTEE_MEMBER,
    ];

    /**
     * Positions which may only be held by one member per club.
     */
    public const SINGLE_HOLDER_POSITIONS = [
        self::POSITION_PRESIDENT,
        self::POSITION_VICE_PRESIDENT,
        self::POSITION_SECRETARY,
        self::POSITION_TREASURER,
    ];

    public const POSITION_LABELS = [
        self::POSITION_PRESIDENT => 'President / Club Leader',
        self::POSITION_VICE_PRESIDENT => 'Vice President',
        self::POSITION_SECRETARY => 'Secretary',
        self::POSITION_TREASURER => 'Treasurer',
        self::POSITION_COMMITTEE_MEMBER => 'Committee Member',
    ];

    public const POSITION_RANK = [
        self::POSITION_PRESIDENT => 10,
        self::POSITION_VICE_PRESIDENT => 20,
        self::POSITION_SECRETARY => 30,
        self::POSITION_TREASURER => 40,
        self::POSITION_COMMITTEE_MEMBER => 50,
    ];

    public static function tableName()
    {
        return 'alumni_club_position';
    }

    public function rules()
    {
        return [
            [['club_id', 'user_id', 'position'], 'required'],
            [['club_id', 'user_id', 'appointed_by'], 'integer'],
            [['position'], 'string', 'max' => 30],
            [['position'], 'in', 'range' => self::POSITIONS],
            [['club_id', 'user_id'], 'unique', 'targetAttribute' => ['club_id', 'user_id'], 'message' => 'This user already holds a position in this club.'],
            [['club_id'], 'exist', 'targetClass' => Club::class, 'targetAttribute' => ['club_id' => 'id']],
            [['user_id'], 'exist', 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
        ];
    }

    public function attributeLabels()
    {
        return [
            'club_id' => 'Club',
            'user_id' => 'Member',
            'position' => 'Position',
            'appointed_by' => 'Appointed By',
        ];
    }

    public function getClub()
    {
        return $this->hasOne(Club::class, ['id' => 'club_id']);
    }

    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    public function getAppointer()
    {
        return $this->hasOne(User::class, ['id' => 'appointed_by']);
    }

    public static function labelFor(string $position): string
    {
        return self::POSITION_LABELS[$position] ?? ucwords(str_replace('_', ' ', $position));
    }

    public static function rankOf(string $position): int
    {
        return self::POSITION_RANK[$position] ?? 99;
    }

    public function getPositionLabel(): string
    {
        return self::labelFor($this->position);
    }
}
