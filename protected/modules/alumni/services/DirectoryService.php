<?php

namespace humhub\modules\alumni\services;

use humhub\modules\alumni\models\Member;
use humhub\modules\user\models\User;
use Yii;
use yii\db\Expression;
use yii\db\Query;

class DirectoryService
{
    public const PAGE_SIZE = 24;

    public const FILTERS = [
        'keyword', 'role', 'joining_year', 'graduation_year', 'course_id',
        'current_city', 'country', 'hometown', 'chapter', 'company',
        'designation', 'work_industry', 'skills', 'other_institute', 'other_degree',
    ];

    /**
     * Builds the filtered directory query without loading unrelated rows.
     */
    public static function buildQuery(array $filters)
    {
        $query = Member::find()
            ->alias('m')
            ->innerJoin('user u', 'u.id = m.user_id')
            ->leftJoin('profile p', 'p.user_id = u.id')
            ->leftJoin('alumni_course c', 'c.id = m.course_id')
            ->leftJoin('alumni_graduation_year gy', 'gy.id = m.graduation_year_id')
            ->leftJoin('alumni_department d', 'd.id = m.department_id')
            ->where(['u.status' => User::STATUS_ENABLED])
            ->andWhere(['!=', 'u.visibility', User::VISIBILITY_HIDDEN])
            ->with(['user.profile', 'course', 'department', 'graduationYear']);

        $viewer = Yii::$app->user->identity;
        if ($viewer instanceof User) {
            $excluded = BlocklistService::excludedUserIds($viewer);
            if ($excluded !== []) {
                $query->andWhere(['not in', 'u.id', $excluded]);
            }
        }

        $keyword = trim((string) ($filters['keyword'] ?? ''));
        if ($keyword !== '') {
            $like = $keyword;
            $query->andWhere(['or',
                ['like', 'p.firstname', $like],
                ['like', 'p.lastname', $like],
                ['like', 'u.username', $like],
                ['like', 'p.title', $like],
                ['like', 'm.company', $like],
                ['like', 'm.designation', $like],
                ['like', 'm.skills', $like],
                ['like', 'm.current_city', $like],
                ['like', 'm.hometown', $like],
                ['like', 'm.other_institute', $like],
                ['like', 'm.other_degree', $like],
                ['like', 'c.name', $like],
            ]);
        }

        $role = trim((string) ($filters['role'] ?? ''));
        if ($role !== '' && in_array($role, Member::TYPES, true)) {
            $query->andWhere(['m.member_type' => $role]);
        }

        if (($value = (int) ($filters['joining_year'] ?? 0)) > 0) {
            $query->andWhere(['m.joining_year' => $value]);
        }
        if (($value = (int) ($filters['graduation_year'] ?? 0)) > 0) {
            $query->andWhere(['gy.year' => $value]);
        }
        if (($value = (int) ($filters['course_id'] ?? 0)) > 0) {
            $query->andWhere(['m.course_id' => $value]);
        }

        self::applyFallbackFilter($query, 'current_city', (string) ($filters['current_city'] ?? ''), 'p.city');
        self::applyFallbackFilter($query, 'country', (string) ($filters['country'] ?? ''), 'p.country');

        foreach (['hometown', 'chapter', 'company', 'designation', 'work_industry', 'skills', 'other_institute', 'other_degree'] as $field) {
            $value = trim((string) ($filters[$field] ?? ''));
            if ($value !== '') {
                $query->andWhere(['like', 'm.' . $field, $value]);
            }
        }

        return $query->orderBy(['p.firstname' => SORT_ASC, 'p.lastname' => SORT_ASC, 'm.id' => SORT_ASC]);
    }

    private static function applyFallbackFilter($query, string $column, string $value, string $fallbackColumn): void
    {
        $value = trim($value);
        if ($value === '') {
            return;
        }
        $like = $value;
        $query->andWhere(['or',
            ['like', 'm.' . $column, $like],
            ['and',
                ['or', ['m.' . $column => null], ['m.' . $column => '']],
                ['like', $fallbackColumn, $like],
            ],
        ]);
    }

    /**
     * Returns filter values that exist in real member records only.
     */
    public static function getFilterOptions(): array
    {
        $viewer = Yii::$app->user->identity;
        $excluded = $viewer instanceof User ? BlocklistService::excludedUserIds($viewer) : [];
        $base = static function () use ($excluded) {
            $query = (new Query())
                ->from('alumni_member m')
                ->innerJoin('user u', 'u.id = m.user_id')
                ->leftJoin('profile p', 'p.user_id = u.id')
                ->where(['u.status' => User::STATUS_ENABLED])
                ->andWhere(['!=', 'u.visibility', User::VISIBILITY_HIDDEN]);
            if ($excluded !== []) {
                $query->andWhere(['not in', 'u.id', $excluded]);
            }
            return $query;
        };

        $distinct = static function (string $expression, string $alias = 'v') use ($base): array {
            $rows = $base()->select([$alias => new Expression($expression)])->distinct()->orderBy([$alias => SORT_ASC])->all();
            $values = [];
            foreach ($rows as $row) {
                $value = isset($row[$alias]) ? trim((string) $row[$alias]) : '';
                if ($value !== '' && !in_array($value, $values, true)) {
                    $values[] = $value;
                }
            }
            return $values;
        };

        $roleValues = $distinct('m.member_type');
        $roles = [];
        foreach (Member::TYPES as $type) {
            if (in_array($type, $roleValues, true)) {
                $roles[$type] = ucfirst($type);
            }
        }

        $courseRows = $base()
            ->select(['c.id', 'c.name'])
            ->innerJoin('alumni_course c', 'c.id = m.course_id')
            ->distinct()
            ->orderBy(['c.name' => SORT_ASC])
            ->all();
        $courses = [];
        foreach ($courseRows as $row) {
            $courses[(int) $row['id']] = (string) $row['name'];
        }

        $joiningYears = array_map('intval', $distinct('m.joining_year'));
        rsort($joiningYears);

        $graduationRows = $base()
            ->select(['gy.year'])
            ->innerJoin('alumni_graduation_year gy', 'gy.id = m.graduation_year_id')
            ->distinct()
            ->orderBy(['gy.year' => SORT_DESC])
            ->all();
        $graduationYears = array_values(array_unique(array_map(static fn($r) => (int) $r['year'], $graduationRows)));

        return [
            'roles' => $roles,
            'joining_years' => $joiningYears,
            'graduation_years' => $graduationYears,
            'courses' => $courses,
            'current_cities' => $distinct("COALESCE(NULLIF(m.current_city, ''), p.city)"),
            'countries' => $distinct("COALESCE(NULLIF(m.country, ''), p.country)"),
            'hometowns' => $distinct("m.hometown"),
            'chapters' => $distinct("m.chapter"),
            'companies' => $distinct("m.company"),
            'designations' => $distinct("m.designation"),
            'industries' => $distinct("m.work_industry"),
            'skills' => $distinct("m.skills"),
            'other_institutes' => $distinct("m.other_institute"),
            'other_degrees' => $distinct("m.other_degree"),
        ];
    }

    public static function normalizedFilters(): array
    {
        $filters = [];
        foreach (self::FILTERS as $key) {
            $value = Yii::$app->request->get($key, '');
            $filters[$key] = is_scalar($value) ? trim((string) $value) : '';
        }
        return $filters;
    }

    public static function queryString(array $filters, array $extra = []): array
    {
        $params = array_merge($filters, $extra);
        return array_filter($params, static fn($v) => $v !== '' && $v !== null);
    }
}
