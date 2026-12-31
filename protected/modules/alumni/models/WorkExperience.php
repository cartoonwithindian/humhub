<?php

namespace humhub\modules\alumni\models;

use humhub\components\ActiveRecord;
use humhub\modules\user\models\User;

/**
 * @property int $id
 * @property int $user_id
 * @property string $company
 * @property string $designation
 * @property string|null $industry
 * @property string|null $location
 * @property int|null $start_year
 * @property int|null $end_year
 * @property int $is_current
 * @property string|null $description
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property-read User $user
 */
class WorkExperience extends ActiveRecord
{
    public static function tableName()
    {
        return 'alumni_work_experience';
    }

    public function rules()
    {
        return [
            [['user_id', 'company', 'designation'], 'required'],
            [['user_id', 'start_year', 'end_year'], 'integer'],
            [['start_year', 'end_year'], 'integer', 'min' => 1940, 'max' => 2040],
            [['is_current'], 'boolean'],
            [['description'], 'string'],
            [['company', 'designation'], 'string', 'max' => 190],
            [['industry', 'location'], 'string', 'max' => 150],
            [['user_id'], 'exist', 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
        ];
    }

    public function attributeLabels()
    {
        return [
            'company' => 'Company / Organisation',
            'designation' => 'Designation',
            'industry' => 'Industry',
            'location' => 'Location',
            'start_year' => 'Start Year',
            'end_year' => 'End Year',
            'is_current' => 'Currently working here',
            'description' => 'Description',
        ];
    }

    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    public function getPeriodLabel(): string
    {
        $start = $this->start_year ? (string) $this->start_year : '';
        $end = $this->is_current ? 'Present' : ($this->end_year ? (string) $this->end_year : '');
        if ($start === '' && $end === '') {
            return '';
        }
        return trim($start . ($end !== '' ? ' – ' . $end : ''), ' –');
    }
}
