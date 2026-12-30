<?php

namespace humhub\modules\alumni\services;

use humhub\modules\alumni\models\Club;
use humhub\modules\user\models\Group;
use humhub\modules\user\models\GroupUser;
use humhub\modules\user\models\User;
use RuntimeException;
use Yii;

class GroupService
{
    public const GROUP_STUDENTS = 'Students';
    public const GROUP_ALUMNI = 'Alumni';
    public const GROUP_CLUB_LEADERS = 'Club Leaders';

    /**
     * Create a group if it does not exist yet.
     *
     * @return array{0: Group, 1: bool} [group, created]
     */
    public static function getOrCreateGroup(string $name, string $description = ''): array
    {
        $group = Group::findOne(['name' => $name]);
        if ($group !== null) {
            return [$group, false];
        }

        $group = new Group();
        $group->name = $name;
        $group->description = $description;
        $group->show_at_registration = 0;
        $group->show_at_directory = 1;
        $group->is_default_group = 0;
        $group->sort_order = 100;
        $group->notify_users = 0;

        if (!$group->save()) {
            $errors = $group->getFirstErrors();
            throw new RuntimeException('Could not create group "' . $name . '": ' . ($errors ? reset($errors) : 'unknown error'));
        }

        return [$group, true];
    }

    /**
     * Configures the three core alumni groups and the HumHub registration policy.
     * Safe to run repeatedly; returns a list of changes that were applied.
     *
     * @return string[]
     */
    public static function configureDefaults(): array
    {
        $changes = [];

        [$students, $created] = self::getOrCreateGroup(
            self::GROUP_STUDENTS,
            'Default group for students and newly registered users.'
        );
        if ($created) {
            $changes[] = 'Created group ' . self::GROUP_STUDENTS;
        }

        [$alumni, $created] = self::getOrCreateGroup(
            self::GROUP_ALUMNI,
            'Verified alumni members of the college network.'
        );
        if ($created) {
            $changes[] = 'Created group ' . self::GROUP_ALUMNI;
        }

        [$clubLeaders, $created] = self::getOrCreateGroup(
            self::GROUP_CLUB_LEADERS,
            'Leaders of the official college clubs.'
        );
        if ($created) {
            $changes[] = 'Created group ' . self::GROUP_CLUB_LEADERS;
        }

        $students->refresh();
        if (!$students->is_default_group) {
            $students->is_default_group = 1;
            if (!$students->save()) {
                $errors = $students->getFirstErrors();
                throw new RuntimeException('Could not set Students as default group: ' . ($errors ? reset($errors) : 'unknown error'));
            }
            $changes[] = 'Set Students as default registration group';
        } else {
            $affected = Group::updateAll(
                ['is_default_group' => 0],
                ['and', ['!=', 'id', $students->id], ['is_default_group' => 1]]
            );
            if ($affected > 0) {
                $changes[] = 'Cleared other default groups';
            }
        }

        // All non-admin groups must be hidden from public registration selection.
        $groups = Group::find()
            ->where(['is_admin_group' => 0])
            ->orderBy(['id' => SORT_ASC])
            ->all();
        foreach ($groups as $group) {
            if ((int) $group->show_at_registration !== 0) {
                $group->show_at_registration = 0;
                if (!$group->save()) {
                    $errors = $group->getFirstErrors();
                    throw new RuntimeException('Could not update group "' . $group->name . '": ' . ($errors ? reset($errors) : 'unknown error'));
                }
                $changes[] = 'Hid group "' . $group->name . '" from registration selection';
            }
        }

        $userModule = Yii::$app->getModule('user');
        if ($userModule === null) {
            throw new RuntimeException('HumHub user module is not available.');
        }

        $showGroup = $userModule->settings->get('auth.showRegistrationUserGroup');
        if ($showGroup === null || (int) $showGroup !== 0) {
            $userModule->settings->set('auth.showRegistrationUserGroup', 0);
            $changes[] = 'Disabled registration group dropdown';
        }

        $needApproval = $userModule->settings->get('auth.needApproval');
        if ($needApproval === null || (int) $needApproval !== 1) {
            $userModule->settings->set('auth.needApproval', 1);
            $changes[] = 'Enabled admin approval for new registrations';
        }

        return $changes;
    }

    /**
     * Synchronizes the Club Leaders group with the currently assigned club leaders.
     *
     * @return array{added: int, removed: int}
     */
    public static function syncClubLeadersGroup(): array
    {
        [$group] = self::getOrCreateGroup(
            self::GROUP_CLUB_LEADERS,
            'Leaders of the official college clubs.'
        );

        $leaderIds = Club::find()
            ->select('leader_user_id')
            ->where(['not', ['leader_user_id' => null]])
            ->column();
        $leaderIds = array_values(array_unique(array_filter(array_map('intval', $leaderIds))));

        $memberIds = GroupUser::find()
            ->select('user_id')
            ->where(['group_id' => $group->id])
            ->column();
        $memberIds = array_values(array_unique(array_map('intval', $memberIds)));

        $toAdd = array_diff($leaderIds, $memberIds);
        $toRemove = array_diff($memberIds, $leaderIds);
        $added = 0;
        $removed = 0;

        foreach ($toAdd as $userId) {
            $user = User::findOne(['id' => (int) $userId]);
            if ($user === null) {
                continue;
            }
            if (!$group->addUser($user)) {
                throw new RuntimeException('Could not add user to Club Leaders group.');
            }
            $added++;
        }

        foreach ($toRemove as $userId) {
            $user = User::findOne(['id' => (int) $userId]);
            if ($user === null) {
                continue;
            }
            if (!$group->removeUser($user)) {
                throw new RuntimeException('Could not remove user from Club Leaders group.');
            }
            $removed++;
        }

        return ['added' => $added, 'removed' => $removed];
    }
}
