<?php

namespace humhub\modules\alumni\models;

use humhub\components\ActiveRecord;
use humhub\modules\user\models\User;

/**
 * @property int $id
 * @property int $user_id
 * @property string $institute
 * @property string $degree
 * @property string|null $field_of_study
 * @property int|null $start_year
 * @property int|null $end_year
 * @property string|null $description
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property-read User $user
 */
class Education extends ActiveRecord
{
    public static function tableName()
    {
        return 'alumni_education';
    }

    public function rules()
    {
        return [
            [['user_id', 'institute', 'degree'], 'required'],
            [['user_id', 'start_year', 'end_year'], 'integer'],
            [['start_year', 'end_year'], 'integer', 'min' => 1940, 'max' => 2040],
            [['description'], 'string'],
            [['institute', 'degree', 'field_of_study'], 'string', 'max' => 190],
            [['user_id'], 'exist', 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
        ];
    }

    public function attributeLabels()
    {
        return [
            'institute' => 'Institute / University',
            'degree' => 'Degree',
            'field_of_study' => 'Field of Study',
            'start_year' => 'Start Year',
            'end_year' => 'End Year',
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
        $end = $this->end_year ? (string) $this->end_year : '';
        if ($start === '' && $end === '') {
            return '';
        }
        return trim($start . ($end !== '' ? ' – ' . $end : ''), ' –');
    }
}
