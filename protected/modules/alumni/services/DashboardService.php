<?php

namespace humhub\modules\alumni\services;

use humhub\modules\alumni\models\AuditLog;
use humhub\modules\alumni\models\Club;
use humhub\modules\alumni\models\ClubPosition;
use humhub\modules\alumni\models\Course;
use humhub\modules\alumni\models\Department;
use humhub\modules\alumni\models\GraduationYear;
use humhub\modules\alumni\models\Member;
use humhub\modules\user\models\Group;
use humhub\modules\user\models\GroupUser;
use humhub\modules\user\models\User;

class DashboardService
{
    /**
     * @return Club[]
     */
    public static function getLedClubs(int $userId): array
    {
        return Club::find()
            ->where(['leader_user_id' => $userId])
            ->with(['space'])
            ->orderBy(['sort_order' => SORT_ASC, 'name' => SORT_ASC])
            ->all();
    }

    /**
     * @return ClubPosition[]
     */
    public static function getCommitteeRoles(int $userId): array
    {
        $roles = ClubPosition::find()
            ->where(['user_id' => $userId])
            ->with(['club', 'club.space'])
            ->all();

        usort($roles, static function (ClubPosition $a, ClubPosition $b): int {
            $aOrder = $a->club !== null ? ((int) $a->club->sort_order * 1000 + ClubPosition::rankOf($a->position)) : 999999;
            $bOrder = $b->club !== null ? ((int) $b->club->sort_order * 1000 + ClubPosition::rankOf($b->position)) : 999999;
            return $aOrder <=> $bOrder;
        });

        return $roles;
    }

    /**
     * Platform KPIs for users with ManagePlatform. System administrators
     * (members of the core Administrators group) are excluded from user counts.
     *
     * @return array<string, int>
     */
    public static function getAdminKpis(): array
    {
        $adminGroupId = Group::getAdminGroupId();
        $adminUserIds = GroupUser::find()
            ->select('user_id')
            ->where(['group_id' => $adminGroupId]);

        $communityMembers = (int) User::find()
            ->where(['status' => User::STATUS_ENABLED])
            ->andWhere(['not in', 'id', $adminUserIds])
            ->count();

        $pendingRegistrations = (int) User::find()
            ->where(['status' => User::STATUS_NEED_APPROVAL])
            ->andWhere(['not in', 'id', $adminUserIds])
            ->count();

        $activeClubs = (int) Club::find()->where(['status' => Club::STATUS_ACTIVE])->count();
        $inactiveClubs = (int) Club::find()->where(['status' => Club::STATUS_INACTIVE])->count();

        $committeePositions = (int) ClubPosition::find()->count();

        $verifiedAlumni = (int) Member::find()
            ->where([
                'member_type' => Member::TYPE_ALUMNI,
                'verification_status' => Member::VERIFICATION_VERIFIED,
            ])
            ->count();

        return [
            'community_members' => $communityMembers,
            'pending_registrations' => $pendingRegistrations,
            'active_clubs' => $activeClubs,
            'inactive_clubs' => $inactiveClubs,
            'total_clubs' => $activeClubs + $inactiveClubs,
            'committee_positions' => $committeePositions,
            'verified_alumni' => $verifiedAlumni,
        ];
    }

    /**
     * Platform snapshot for the admin portal overview page.
     *
     * @return array<string, int>
     */
    public static function getOverviewStats(): array
    {
        $stats = self::getAdminKpis();
        $stats['departments'] = (int) Department::find()->where(['is_active' => 1])->count();
        $stats['courses'] = (int) Course::find()->where(['is_active' => 1])->count();
        $stats['graduation_years'] = (int) GraduationYear::find()->where(['is_active' => 1])->count();
        $stats['audit_entries'] = (int) AuditLog::find()->count();

        return $stats;
    }
}
