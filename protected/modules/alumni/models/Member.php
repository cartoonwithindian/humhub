<?php

namespace humhub\modules\alumni\models;

use humhub\components\ActiveRecord;
use humhub\modules\user\models\User;
use RuntimeException;

/**
 * @property int $id
 * @property int $user_id
 * @property string $member_type
 * @property string $verification_status
 * @property int|null $department_id
 * @property int|null $course_id
 * @property int|null $graduation_year_id
 * @property string|null $verified_at
 * @property int|null $verified_by
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property-read User $user
 * @property-read Department|null $department
 * @property-read Course|null $course
 * @property-read GraduationYear|null $graduationYear
 * @property-read User|null $verifier
 */
class Member extends ActiveRecord
{
    public const TYPE_STUDENT = 'student';
    public const TYPE_ALUMNI = 'alumni';
    public const TYPE_FACULTY = 'faculty';

    public const VERIFICATION_UNVERIFIED = 'unverified';
    public const VERIFICATION_VERIFIED = 'verified';
    public const VERIFICATION_REJECTED = 'rejected';

    public const TYPES = [
        self::TYPE_STUDENT,
        self::TYPE_ALUMNI,
        self::TYPE_FACULTY,
    ];

    public const VERIFICATION_STATUSES = [
        self::VERIFICATION_UNVERIFIED,
        self::VERIFICATION_VERIFIED,
        self::VERIFICATION_REJECTED,
    ];

    public static function tableName()
    {
        return 'alumni_member';
    }

    public function rules()
    {
        return [
            [['user_id'], 'required'],
            [['user_id', 'department_id', 'course_id', 'graduation_year_id', 'verified_by'], 'integer'],
            [['member_type'], 'default', 'value' => self::TYPE_STUDENT],
            [['verification_status'], 'default', 'value' => self::VERIFICATION_UNVERIFIED],
            [['member_type'], 'in', 'range' => self::TYPES],
            [['verification_status'], 'in', 'range' => self::VERIFICATION_STATUSES],
            [['verified_at'], 'safe'],
            [['user_id'], 'unique'],
            [['user_id'], 'exist', 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
            [['department_id'], 'exist', 'targetClass' => Department::class, 'targetAttribute' => ['department_id' => 'id'], 'skipOnEmpty' => true],
            [['course_id'], 'exist', 'targetClass' => Course::class, 'targetAttribute' => ['course_id' => 'id'], 'skipOnEmpty' => true],
            [['graduation_year_id'], 'exist', 'targetClass' => GraduationYear::class, 'targetAttribute' => ['graduation_year_id' => 'id'], 'skipOnEmpty' => true],
        ];
    }

    public function attributeLabels()
    {
        return [
            'user_id' => 'User',
            'member_type' => 'Member Type',
            'verification_status' => 'Verification Status',
            'department_id' => 'Department',
            'course_id' => 'Course',
            'graduation_year_id' => 'Graduation Year',
        ];
    }

    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    public function getDepartment()
    {
        return $this->hasOne(Department::class, ['id' => 'department_id']);
    }

    public function getCourse()
    {
        return $this->hasOne(Course::class, ['id' => 'course_id']);
    }

    public function getGraduationYear()
    {
        return $this->hasOne(GraduationYear::class, ['id' => 'graduation_year_id']);
    }

    public function getVerifier()
    {
        return $this->hasOne(User::class, ['id' => 'verified_by']);
    }

    public static function ensureForUser(int $userId): ?self
    {
        $existing = static::findOne(['user_id' => $userId]);
        if ($existing !== null) {
            return $existing;
        }

        $member = new static();
        $member->user_id = $userId;
        $member->member_type = self::TYPE_STUDENT;
        $member->verification_status = self::VERIFICATION_UNVERIFIED;

        if (!$member->save()) {
            throw new RuntimeException('Could not create member record: ' . $member->getErrorMessage());
        }

        return $member;
    }

    public function getTypeLabel(): string
    {
        switch ($this->member_type) {
            case self::TYPE_ALUMNI:
                return 'Alumni';
            case self::TYPE_FACULTY:
                return 'Faculty';
            case self::TYPE_STUDENT:
            default:
                return 'Student';
        }
    }

    public function getVerificationStatusLabel(): string
    {
        switch ($this->verification_status) {
            case self::VERIFICATION_VERIFIED:
                return 'Verified';
            case self::VERIFICATION_REJECTED:
                return 'Rejected';
            case self::VERIFICATION_UNVERIFIED:
            default:
                return 'Unverified';
        }
    }
}
