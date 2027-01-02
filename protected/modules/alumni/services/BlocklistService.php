<?php

namespace humhub\modules\alumni\services;

use humhub\modules\user\models\User;
use Yii;
use yii\db\Query;

/**
 * Enforces HumHub's native user blocklist on alumni surfaces.
 *
 * HumHub stores user blocks in contentcontainer_blocked_users:
 *   contentcontainer_id = blocker's contentcontainer_id
 *   user_id             = blocked user's id
 *
 * The alumni portal applies the block symmetrically: a blocked pair cannot
 * see each other in the directory, profiles, portal listings or legacy
 * messaging, including direct URL/request access and existing conversations.
 */
class BlocklistService
{
    public static function isBlockingEnabled(): bool
    {
        $module = Yii::$app->getModule('user');
        return !$module || !method_exists($module, 'allowBlockUsers') || (bool) $module->allowBlockUsers();
    }

    /**
     * User ids blocked by the given blocker.
     *
     * @return int[]
     */
    public static function blockedUserIds(int $blockerId): array
    {
        return self::normalizeIds(
            (new Query())
                ->select('b.user_id')
                ->from('contentcontainer_blocked_users b')
                ->innerJoin('user u', 'u.contentcontainer_id = b.contentcontainer_id')
                ->where(['u.id' => $blockerId])
                ->column()
        );
    }

    /**
     * User ids of blockers that blocked the given user.
     *
     * @return int[]
     */
    public static function blockerIds(int $blockedId): array
    {
        return self::normalizeIds(
            (new Query())
                ->select('u.id')
                ->from('contentcontainer_blocked_users b')
                ->innerJoin('user u', 'u.contentcontainer_id = b.contentcontainer_id')
                ->where(['b.user_id' => $blockedId])
                ->column()
        );
    }

    /**
     * All user ids that must be hidden from / denied to the given viewer.
     *
     * @return int[]
     */
    public static function excludedUserIdsForUserId(?int $userId): array
    {
        if (!$userId || !self::isBlockingEnabled()) {
            return [];
        }
        $ids = array_merge(self::blockedUserIds($userId), self::blockerIds($userId));
        return self::normalizeIds($ids);
    }

    /**
     * @return int[]
     */
    public static function excludedUserIds(?User $viewer): array
    {
        if (!$viewer instanceof User) {
            return [];
        }
        return self::excludedUserIdsForUserId((int) $viewer->id);
    }

    /**
     * True when $blocker has blocked $target.
     */
    public static function hasBlocked(?User $blocker, ?User $target): bool
    {
        if (!$blocker instanceof User || !$target instanceof User
            || (int) $blocker->id === (int) $target->id || !self::isBlockingEnabled()) {
            return false;
        }
        return (new Query())
            ->from('contentcontainer_blocked_users b')
            ->innerJoin('user u', 'u.contentcontainer_id = b.contentcontainer_id')
            ->where(['u.id' => (int) $blocker->id, 'b.user_id' => (int) $target->id])
            ->exists();
    }

    /**
     * True when either user has blocked the other.
     */
    public static function isBlockedBetween(?User $userA, ?User $userB): bool
    {
        if (!$userA instanceof User || !$userB instanceof User
            || (int) $userA->id === (int) $userB->id || !self::isBlockingEnabled()) {
            return false;
        }
        return (new Query())
            ->from('contentcontainer_blocked_users b')
            ->innerJoin('user u', 'u.contentcontainer_id = b.contentcontainer_id')
            ->where(['or',
                ['and', ['u.id' => (int) $userA->id], ['b.user_id' => (int) $userB->id]],
                ['and', ['u.id' => (int) $userB->id], ['b.user_id' => (int) $userA->id]],
            ])
            ->exists();
    }

    /**
     * True when the viewer must not access the target user.
     */
    public static function isBlockedForViewer(?User $viewer, ?User $target): bool
    {
        return self::isBlockedBetween($viewer, $target);
    }

    /**
     * @param mixed $ids
     * @return int[]
     */
    private static function normalizeIds($ids): array
    {
        $result = [];
        foreach ((array) $ids as $id) {
            $id = (int) $id;
            if ($id > 0 && !in_array($id, $result, true)) {
                $result[] = $id;
            }
        }
        return $result;
    }
}
