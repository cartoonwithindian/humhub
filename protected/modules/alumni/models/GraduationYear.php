<?php

namespace humhub\modules\alumni\models;

use humhub\components\ActiveRecord;

/**
 * @property int $id
 * @property int $year
 * @property bool|int $is_active
 * @property int $sort_order
 * @property string|null $created_at
 * @property string|null $updated_at
 */
class GraduationYear extends ActiveRecord
{
    public const MIN_YEAR = 1900;
    public const MAX_YEAR = 2200;

    public static function tableName()
    {
        return 'alumni_graduation_year';
    }

    public function rules()
    {
        return [
            [['year'], 'required'],
            [['year'], 'integer', 'min' => self::MIN_YEAR, 'max' => self::MAX_YEAR],
            [['year'], 'unique'],
            [['is_active'], 'boolean'],
            [['sort_order'], 'integer'],
            [['is_active'], 'default', 'value' => 1],
            [['sort_order'], 'default', 'value' => 100],
        ];
    }

    public function attributeLabels()
    {
        return [
            'year' => 'Graduation Year',
            'is_active' => 'Active',
            'sort_order' => 'Sort Order',
        ];
    }

    public static function findActive()
    {
        return static::find()
            ->where(['is_active' => 1])
            ->orderBy(['year' => SORT_DESC]);
    }
}
