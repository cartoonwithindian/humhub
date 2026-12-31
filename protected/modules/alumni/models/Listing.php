<?php

namespace humhub\modules\alumni\models;

use humhub\components\ActiveRecord;
use humhub\modules\user\models\User;

/**
 * @property int $id
 * @property int $user_id
 * @property string $type
 * @property string $title
 * @property string|null $organization
 * @property string|null $location
 * @property string $description
 * @property string|null $contact_email
 * @property string|null $website
 * @property string|null $event_date
 * @property string $status
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property-read User $user
 */
class Listing extends ActiveRecord
{
    public const TYPE_BUSINESS = 'business';
    public const TYPE_MENTOR = 'mentor';
    public const TYPE_JOB = 'job';
    public const TYPE_INTERNSHIP = 'internship';
    public const TYPE_STORY = 'story';
    public const TYPE_MEMORY = 'memory';
    public const TYPE_CONTRIBUTION = 'contribution';
    public const TYPE_COUCH = 'couch';
    public const TYPE_EVENT = 'event';

    public const TYPES = [
        self::TYPE_BUSINESS,
        self::TYPE_MENTOR,
        self::TYPE_JOB,
        self::TYPE_INTERNSHIP,
        self::TYPE_STORY,
        self::TYPE_MEMORY,
        self::TYPE_CONTRIBUTION,
        self::TYPE_COUCH,
        self::TYPE_EVENT,
    ];

    public const STATUS_ACTIVE = 'active';
    public const STATUS_CLOSED = 'closed';

    public static function tableName()
    {
        return 'alumni_listing';
    }

    public function rules()
    {
        return [
            [['user_id', 'type', 'title', 'description'], 'required'],
            [['user_id'], 'integer'],
            [['type'], 'in', 'range' => self::TYPES],
            [['title'], 'string', 'max' => 190],
            [['organization', 'contact_email'], 'string', 'max' => 190],
            [['location', 'event_date'], 'safe'],
            [['contact_email'], 'email'],
            [['website'], 'url', 'validSchemes' => ['http', 'https'], 'skipOnEmpty' => true],
            [['website'], 'string', 'max' => 255],
            [['description'], 'string', 'max' => 5000],
            [['status'], 'in', 'range' => [self::STATUS_ACTIVE, self::STATUS_CLOSED]],
            [['status'], 'default', 'value' => self::STATUS_ACTIVE],
            [['user_id'], 'exist', 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
        ];
    }

    public function attributeLabels()
    {
        return [
            'title' => 'Title',
            'organization' => 'Company / Organisation / Institution',
            'location' => 'Location',
            'description' => 'Description',
            'contact_email' => 'Contact Email',
            'website' => 'Website',
            'event_date' => 'Event Date',
        ];
    }

    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    public static function typeLabel(string $type): string
    {
        $labels = [
            self::TYPE_BUSINESS => 'Startup / Business',
            self::TYPE_MENTOR => 'Mentor',
            self::TYPE_JOB => 'Job',
            self::TYPE_INTERNSHIP => 'Internship',
            self::TYPE_STORY => 'Alumni Story',
            self::TYPE_MEMORY => 'Memory',
            self::TYPE_CONTRIBUTION => 'Contribution',
            self::TYPE_COUCH => 'Couchsurfing',
            self::TYPE_EVENT => 'Event',
        ];
        return $labels[$type] ?? ucfirst($type);
    }
}
