<?php

namespace humhub\modules\alumni\services;

use DomainException;
use humhub\modules\alumni\models\Course;
use humhub\modules\alumni\models\Department;
use humhub\modules\alumni\models\GraduationYear;
use RuntimeException;
use Yii;
use yii\db\ActiveRecord;

class ReferenceDataService
{
    public const TYPE_DEPARTMENT = 'department';
    public const TYPE_COURSE = 'course';
    public const TYPE_YEAR = 'year';

    public const TYPES = [
        self::TYPE_DEPARTMENT,
        self::TYPE_COURSE,
        self::TYPE_YEAR,
    ];

    public const DEFAULT_DEPARTMENTS = [
        'Computer Science',
        'Electronics',
        'Electrical Engineering',
        'Mechanical Engineering',
        'Civil Engineering',
        'Commerce',
        'Business Administration',
        'Arts',
        'Science',
    ];

    public const DEFAULT_COURSES = [
        'B.Sc Computer Science',
        'BCA',
        'B.Com',
        'BBA',
        'B.A.',
        'B.Sc',
        'M.Com',
        'MBA',
        'MCA',
        'M.Sc',
    ];

    public const DEFAULT_YEAR_FROM = 2000;
    public const DEFAULT_YEAR_TO = 2035;

    private static function typeMap(): array
    {
        return [
            self::TYPE_DEPARTMENT => Department::class,
            self::TYPE_COURSE => Course::class,
            self::TYPE_YEAR => GraduationYear::class,
        ];
    }

    private static function modelClass(string $type): string
    {
        $map = self::typeMap();
        if (!isset($map[$type])) {
            throw new DomainException('Invalid reference data type.');
        }

        return $map[$type];
    }

    public static function label(string $type): string
    {
        switch ($type) {
            case self::TYPE_DEPARTMENT:
                return 'Department';
            case self::TYPE_COURSE:
                return 'Course';
            case self::TYPE_YEAR:
                return 'Graduation Year';
            default:
                return 'Entry';
        }
    }

    public static function displayValue(ActiveRecord $model): string
    {
        if ($model instanceof GraduationYear) {
            return (string) $model->year;
        }

        return (string) $model->name;
    }

    private static function normalizeValue(string $type, $value)
    {
        if (!is_scalar($value)) {
            throw new DomainException('A value is required.');
        }

        $value = trim((string) $value);
        if ($value === '') {
            throw new DomainException('A value is required.');
        }

        if ($type === self::TYPE_YEAR) {
            if (!preg_match('/^\d+$/', $value)) {
                throw new DomainException('Graduation year must be a whole number between 1900 and 2200.');
            }
            $year = (int) $value;
            if ($year < GraduationYear::MIN_YEAR || $year > GraduationYear::MAX_YEAR) {
                throw new DomainException('Graduation year must be between 1900 and 2200.');
            }

            return $year;
        }

        if (mb_strlen($value) > 150) {
            throw new DomainException(self::label($type) . ' name must not exceed 150 characters.');
        }

        return $value;
    }

    private static function firstError(ActiveRecord $model): string
    {
        $errors = $model->getFirstErrors();
        return $errors ? (string) reset($errors) : 'The entry could not be saved.';
    }

    /**
     * Seeds the default reference data exactly once using the module setting.
     *
     * @return array{seeded: bool, created: array{department: int, course: int, year: int}}
     */
    public static function seedDefaults(?int $actorUserId = null): array
    {
        $module = Yii::$app->getModule('alumni');
        if ($module !== null && $module->settings->get('referenceDataSeeded')) {
            return [
                'seeded' => false,
                'created' => ['department' => 0, 'course' => 0, 'year' => 0],
            ];
        }

        return Yii::$app->db->transaction(function () use ($actorUserId): array {
            $created = ['department' => 0, 'course' => 0, 'year' => 0];

            foreach (self::DEFAULT_DEPARTMENTS as $name) {
                if (Department::find()->where(['name' => $name])->exists()) {
                    continue;
                }
                $model = new Department();
                $model->name = $name;
                $model->is_active = 1;
                $model->sort_order = 100;
                if (!$model->save()) {
                    throw new DomainException(self::firstError($model));
                }
                $created['department']++;
            }

            foreach (self::DEFAULT_COURSES as $name) {
                if (Course::find()->where(['name' => $name])->exists()) {
                    continue;
                }
                $model = new Course();
                $model->name = $name;
                $model->is_active = 1;
                $model->sort_order = 100;
                if (!$model->save()) {
                    throw new DomainException(self::firstError($model));
                }
                $created['course']++;
            }

            for ($year = self::DEFAULT_YEAR_FROM; $year <= self::DEFAULT_YEAR_TO; $year++) {
                if (GraduationYear::find()->where(['year' => $year])->exists()) {
                    continue;
                }
                $model = new GraduationYear();
                $model->year = $year;
                $model->is_active = 1;
                $model->sort_order = 100;
                if (!$model->save()) {
                    throw new DomainException(self::firstError($model));
                }
                $created['year']++;
            }

            $module = Yii::$app->getModule('alumni');
            if ($module === null) {
                throw new RuntimeException('Alumni module is not enabled.');
            }
            $module->settings->set('referenceDataSeeded', 1);

            AuditService::log(
                'reference.seeded',
                'Seeded default reference data.',
                null,
                null,
                $created,
                $actorUserId
            );

            return ['seeded' => true, 'created' => $created];
        });
    }

    public static function add(string $type, $value, ?int $actorUserId = null): ActiveRecord
    {
        $class = self::modelClass($type);
        $normalized = self::normalizeValue($type, $value);

        return Yii::$app->db->transaction(function () use ($class, $type, $normalized, $actorUserId): ActiveRecord {
            $attribute = $type === self::TYPE_YEAR ? 'year' : 'name';
            $existing = $class::find()->where([$attribute => $normalized])->one();
            if ($existing !== null) {
                throw new DomainException(self::label($type) . ' "' . self::displayValue($existing) . '" already exists.');
            }

            /** @var ActiveRecord $model */
            $model = new $class();
            $model->$attribute = $normalized;
            $model->is_active = 1;
            $model->sort_order = 100;
            if (!$model->save()) {
                throw new DomainException(self::firstError($model));
            }

            $display = self::displayValue($model);
            AuditService::log(
                'reference.' . $type . '.created',
                'Added ' . strtolower(self::label($type)) . ' "' . $display . '".',
                'reference.' . $type,
                (int) $model->id,
                ['type' => $type, 'value' => $normalized, 'is_active' => true],
                $actorUserId
            );

            return $model;
        });
    }

    public static function rename(string $type, int $id, $value, ?int $actorUserId = null): ActiveRecord
    {
        $class = self::modelClass($type);
        $normalized = self::normalizeValue($type, $value);

        return Yii::$app->db->transaction(function () use ($class, $type, $id, $normalized, $actorUserId): ActiveRecord {
            /** @var ActiveRecord|null $model */
            $model = $class::findOne($id);
            if ($model === null) {
                throw new DomainException('Selected ' . strtolower(self::label($type)) . ' no longer exists.');
            }

            $attribute = $type === self::TYPE_YEAR ? 'year' : 'name';
            $oldDisplay = self::displayValue($model);
            $newDisplay = (string) $normalized;
            if ((string) $model->$attribute === $newDisplay) {
                return $model;
            }

            $model->$attribute = $normalized;
            if (!$model->save()) {
                throw new DomainException(self::firstError($model));
            }

            AuditService::log(
                'reference.' . $type . '.renamed',
                'Renamed ' . strtolower(self::label($type)) . ' "' . $oldDisplay . '" to "' . $newDisplay . '".',
                'reference.' . $type,
                (int) $model->id,
                ['type' => $type, 'old' => $oldDisplay, 'new' => $newDisplay],
                $actorUserId
            );

            return $model;
        });
    }

    public static function toggle(string $type, int $id, ?int $actorUserId = null): ActiveRecord
    {
        $class = self::modelClass($type);

        return Yii::$app->db->transaction(function () use ($class, $type, $id, $actorUserId): ActiveRecord {
            /** @var ActiveRecord|null $model */
            $model = $class::findOne($id);
            if ($model === null) {
                throw new DomainException('Selected ' . strtolower(self::label($type)) . ' no longer exists.');
            }

            $oldState = (bool) $model->is_active;
            $newState = !$oldState;
            $model->is_active = $newState ? 1 : 0;
            if (!$model->save()) {
                throw new DomainException(self::firstError($model));
            }

            $display = self::displayValue($model);
            $verb = $newState ? 'Activated' : 'Deactivated';
            AuditService::log(
                'reference.' . $type . '.toggled',
                $verb . ' ' . strtolower(self::label($type)) . ' "' . $display . '".',
                'reference.' . $type,
                (int) $model->id,
                ['type' => $type, 'value' => $display, 'previous' => $oldState, 'current' => $newState],
                $actorUserId
            );

            return $model;
        });
    }
}
