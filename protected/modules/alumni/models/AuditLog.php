<?php

namespace humhub\modules\alumni\models;

use humhub\components\ActiveRecord;
use humhub\modules\user\models\User;

/**
 * @property int $id
 * @property int|null $actor_user_id
 * @property string $action
 * @property string|null $target_type
 * @property int|null $target_id
 * @property string $summary
 * @property string|null $metadata
 * @property string|null $ip_address
 * @property string $created_at
 * @property-read User|null $actor
 */
class AuditLog extends ActiveRecord
{
    public static function tableName()
    {
        return 'alumni_audit_log';
    }

    public function rules()
    {
        return [
            [['action', 'summary'], 'required'],
            [['actor_user_id', 'target_id'], 'integer'],
            [['action', 'target_type'], 'string', 'max' => 100],
            [['summary'], 'string', 'max' => 500],
            [['metadata'], 'string'],
            [['ip_address'], 'string', 'max' => 45],
            [['created_at'], 'safe'],
        ];
    }

    public function getActor()
    {
        return $this->hasOne(User::class, ['id' => 'actor_user_id']);
    }

    public function getActorName(): string
    {
        if ($this->actor !== null) {
            return $this->actor->displayName ?: $this->actor->username;
        }

        return 'System / CLI';
    }
}
