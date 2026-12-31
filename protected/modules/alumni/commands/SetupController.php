<?php

namespace humhub\modules\alumni\commands;

use humhub\modules\alumni\models\Club;
use humhub\modules\alumni\models\Course;
use humhub\modules\alumni\models\Department;
use humhub\modules\alumni\models\GraduationYear;
use humhub\modules\alumni\models\Member;
use humhub\modules\alumni\services\AuditService;
use humhub\modules\alumni\services\ClubService;
use humhub\modules\alumni\services\GroupService;
use humhub\modules\alumni\services\ReferenceDataService;
use humhub\modules\user\models\Group;
use humhub\modules\user\models\GroupUser;
use humhub\modules\user\models\User;
use humhub\helpers\ThemeHelper;
use RuntimeException;
use Throwable;
use Yii;
use yii\console\Controller;
use yii\console\ExitCode;
use yii\helpers\Console;

/**
 * Idempotent initial setup for the Alumni module.
 *
 * Usage: php protected/yii alumni/setup
 */
class SetupController extends Controller
{
    /**
     * Default action alias so `php protected/yii alumni` also works.
     */
    public function actionIndex(): int
    {
        return $this->actionSetup();
    }

    /**
     * Configures groups and registration policy, seeds reference data and official
     * clubs, backfills member records and synchronizes the Club Leaders group.
     * Safe to run repeatedly; existing records are never overwritten.
     */
    public function actionSetup(): int
    {
        try {
            $summary = Yii::$app->db->transaction(function (): array {
                $admin = $this->findAdminUser();

                // Set the CLI identity so group membership writes record created_by correctly.
                Yii::$app->user->setIdentity($admin);

                $groupChanges = GroupService::configureDefaults();

                $reference = ReferenceDataService::seedDefaults((int) $admin->id);

                $createdClubs = ClubService::seedOfficialClubs((int) $admin->id);

                $createdMembers = $this->backfillMembers();

                $leaderSync = GroupService::syncClubLeadersGroup();

                $hasChanges = $groupChanges !== []
                    || $reference['seeded']
                    || $createdClubs !== []
                    || $createdMembers > 0
                    || $leaderSync['added'] > 0
                    || $leaderSync['removed'] > 0;

                $auditLogged = false;
                if ($hasChanges) {
                    AuditService::log(
                        'setup.completed',
                        'Completed Alumni module initial setup.',
                        null,
                        null,
                        [
                            'admin_user_id' => (int) $admin->id,
                            'group_changes' => array_values($groupChanges),
                            'reference_seeded' => (bool) $reference['seeded'],
                            'reference_created' => $reference['created'],
                            'clubs_created' => array_values($createdClubs),
                            'members_created' => $createdMembers,
                            'club_leaders_added' => $leaderSync['added'],
                            'club_leaders_removed' => $leaderSync['removed'],
                        ],
                        (int) $admin->id
                    );
                    $auditLogged = true;
                }

                return [
                    'admin' => $admin,
                    'group_changes' => $groupChanges,
                    'reference' => $reference,
                    'created_clubs' => $createdClubs,
                    'created_members' => $createdMembers,
                    'leader_sync' => $leaderSync,
                    'audit_logged' => $auditLogged,
                    'changes' => $hasChanges,
                    'totals' => [
                        'clubs' => (int) Club::find()->count(),
                        'members' => (int) Member::find()->count(),
                        'departments' => (int) Department::find()->count(),
                        'courses' => (int) Course::find()->count(),
                        'years' => (int) GraduationYear::find()->count(),
                    ],
                ];
            });
        } catch (Throwable $e) {
            Yii::error('Alumni setup failed: ' . $e->getMessage(), 'alumni');
            $this->stderr("\nAlumni setup failed: " . $e->getMessage() . "\n", Console::FG_RED);
            return ExitCode::UNSPECIFIED_ERROR;
        }

        // Enable the core friendship module after the DB transaction commits so
        // no concurrent settings cache reload can miss the uncommitted setting.
        $friendshipModule = Yii::$app->getModule('friendship');
        if ($friendshipModule !== null) {
            $enabledNow = !$friendshipModule->settings->get('enable');
            if ($enabledNow) {
                $friendshipModule->settings->set('enable', 1);
                $groupChanges[] = 'Enabled friendship/network requests for alumni profiles.';
            }
            $friendshipModule->settings->reload();
        }

        $this->stdout("\nAlumni module setup completed.\n", Console::FG_GREEN, Console::BOLD);
        $this->stdout('Administrator: ' . $summary['admin']->username . ' (ID ' . (int) $summary['admin']->id . ")\n");

        $this->stdout('Group/registration changes: ' . count($summary['group_changes']) . "\n");
        foreach ($summary['group_changes'] as $change) {
            $this->stdout('  - ' . $change . "\n");
        }

        if ($summary['reference']['seeded']) {
            $created = $summary['reference']['created'];
            $this->stdout(sprintf(
                "Reference data seeded: %d departments, %d courses, %d graduation years created.\n",
                $created['department'],
                $created['course'],
                $created['year']
            ));
        } else {
            $this->stdout("Reference data: already seeded (unchanged).\n");
        }

        if ($summary['created_clubs'] === []) {
            $this->stdout("Official clubs: all present (none created).\n");
        } else {
            $this->stdout('Official clubs created: ' . count($summary['created_clubs']) . "\n");
            foreach ($summary['created_clubs'] as $clubName) {
                $this->stdout('  - ' . $clubName . "\n");
            }
        }

        $this->stdout('Member records backfilled: ' . $summary['created_members'] . "\n");
        $this->stdout(sprintf(
            "Club Leaders group sync: %d added, %d removed.\n",
            $summary['leader_sync']['added'],
            $summary['leader_sync']['removed']
        ));
        $this->stdout('Audit log: ' . ($summary['audit_logged'] ? 'setup.completed recorded' : 'no changes, nothing recorded') . "\n");

        $totals = $summary['totals'];
        $this->stdout(sprintf(
            "Totals: %d clubs, %d member records, %d departments, %d courses, %d graduation years.\n\n",
            $totals['clubs'],
            $totals['members'],
            $totals['departments'],
            $totals['courses'],
            $totals['years']
        ));

        return ExitCode::OK;
    }

    /**
     * Rebuilds the DBIT theme CSS after SCSS changes.
     */
    public function actionBuildTheme(): int
    {
        $theme = ThemeHelper::getThemeByName('dbit-alumni');
        if ($theme === null) {
            $this->stderr("DBIT theme not found.\n", Console::FG_RED);
            return ExitCode::UNSPECIFIED_ERROR;
        }
        $theme->publishResources(true);
        $result = ThemeHelper::buildCss($theme);
        if ($result !== true) {
            $this->stderr("Theme build failed:\n" . $result . "\n", Console::FG_RED);
            return ExitCode::UNSPECIFIED_ERROR;
        }
        $this->stdout("DBIT theme CSS built successfully.\n", Console::FG_GREEN);
        return ExitCode::OK;
    }

    private function findAdminUser(): User
    {
        $adminGroupId = (int) Group::getAdminGroupId();
        $admin = User::find()
            ->innerJoin('group_user', 'group_user.user_id = user.id')
            ->where([
                'group_user.group_id' => $adminGroupId,
                'user.status' => User::STATUS_ENABLED,
            ])
            ->orderBy(['user.id' => SORT_ASC])
            ->one();

        if (!$admin instanceof User) {
            throw new RuntimeException('No enabled administrator account exists.');
        }

        return $admin;
    }

    /**
     * Creates missing Member records for all existing non-admin, non-deleted users.
     */
    private function backfillMembers(): int
    {
        $adminGroupId = (int) Group::getAdminGroupId();
        $adminUserIds = GroupUser::find()
            ->select('user_id')
            ->where(['group_id' => $adminGroupId]);

        $users = User::find()
            ->where(['!=', 'status', User::STATUS_SOFT_DELETED])
            ->andWhere(['not in', 'id', $adminUserIds])
            ->orderBy(['id' => SORT_ASC])
            ->all();

        $existing = array_fill_keys(
            array_map('intval', Member::find()->select('user_id')->column()),
            true
        );

        $created = 0;
        foreach ($users as $user) {
            $userId = (int) $user->id;
            if (isset($existing[$userId])) {
                continue;
            }
            Member::ensureForUser($userId);
            $existing[$userId] = true;
            $created++;
        }

        return $created;
    }
}
