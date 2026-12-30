<?php

namespace humhub\modules\alumni\models;

use humhub\components\ActiveRecord;

/**
 * @property int $id
 * @property string $name
 * @property bool|int $is_active
 * @property int $sort_order
 * @property string|null $created_at
 * @property string|null $updated_at
 */
class Course extends ActiveRecord
{
    public static function tableName()
    {
        return 'alumni_course';
    }

    public function rules()
    {
        return [
            [['name'], 'required'],
            [['name'], 'trim'],
            [['name'], 'string', 'max' => 150],
            [['name'], 'unique'],
            [['is_active'], 'boolean'],
            [['sort_order'], 'integer'],
            [['is_active'], 'default', 'value' => 1],
            [['sort_order'], 'default', 'value' => 100],
        ];
    }

    public function attributeLabels()
    {
        return [
            'name' => 'Course Name',
            'is_active' => 'Active',
            'sort_order' => 'Sort Order',
        ];
    }

    public static function findActive()
    {
        return static::find()
            ->where(['is_active' => 1])
            ->orderBy(['sort_order' => SORT_ASC, 'name' => SORT_ASC]);
    }
}
