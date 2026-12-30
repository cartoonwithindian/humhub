<?php

namespace humhub\modules\alumni\services;

use DomainException;
use humhub\modules\alumni\models\Club;
use humhub\modules\alumni\models\ClubPosition;
use humhub\modules\alumni\permissions\ManageClubs;
use humhub\modules\space\models\Membership;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use RuntimeException;
use Yii;
use yii\web\ForbiddenHttpException;

class CommitteeService
{
    /**
     * Whether the current user is allowed to manage the given club's committee.
     * Either an administrator with ManageClubs or the club's assigned leader.
     */
    public static function canManageClub(Club $club, ?int $userId = null): bool
    {
        $userId = $userId ?? self::currentUserId();
        if ($userId === null) {
            return false;
        }

        if (self::isClubAdmin($userId)) {
            return true;
        }

        return $club->leader_user_id !== null && (int) $club->leader_user_id === $userId;
    }

    public static function isClubAdmin(?int $userId = null): bool
    {
        $userId = $userId ?? self::currentUserId();
        if ($userId === null) {
            return false;
        }

        if (Yii::$app->user->isGuest || (int) Yii::$app->user->id !== $userId) {
            return false;
        }

        return Yii::$app->user->can(ManageClubs::class);
    }

    public static function assertCanManageClub(Club $club, int $actorId): void
    {
        if (!self::canManageClub($club, $actorId)) {
            throw new ForbiddenHttpException('You are not allowed to manage the committee of this club.');
        }
    }

    public static function assertClubAdmin(int $actorId): void
    {
        if (!self::isClubAdmin($actorId)) {
            throw new ForbiddenHttpException('Only club administrators can assign or remove club leaders.');
        }
    }

    /**
     * Assigns the club leader (President). Admin only, active club only.
     */
    public static function assignLeader(Club $club, int $newLeaderId, int $actorId): Club
    {
        self::assertClubAdmin($actorId);

        return Yii::$app->db->transaction(function () use ($club, $newLeaderId, $actorId): Club {
            $fresh = self::loadClub($club);
            self::assertActive($fresh);

            $newLeader = User::findOne(['id' => $newLeaderId]);
            if ($newLeader === null || (int) $newLeader->status !== User::STATUS_ENABLED) {
                throw new DomainException('Selected user is not an active member of the platform.');
            }

            $oldLeaderId = $fresh->leader_user_id !== null ? (int) $fresh->leader_user_id : null;
            if ($oldLeaderId === $newLeaderId) {
                throw new DomainException('This user is already the leader of the club.');
            }

            $fresh->leader_user_id = $newLeaderId;
            if (!$fresh->save()) {
                throw new DomainException('Could not assign the club leader: ' . self::firstError($fresh));
            }

            // Remove any president rows and the new leader's existing lower position.
            $presidentRows = ClubPosition::find()
                ->where(['club_id' => $fresh->id, 'position' => ClubPosition::POSITION_PRESIDENT])
                ->all();
            foreach ($presidentRows as $presidentRow) {
                if (!$presidentRow->delete()) {
                    throw new RuntimeException('Could not replace the existing President position.');
                }
            }

            $existingNewLeaderPosition = ClubPosition::findOne([
                'club_id' => $fresh->id,
                'user_id' => $newLeaderId,
            ]);
            if ($existingNewLeaderPosition !== null) {
                if (!$existingNewLeaderPosition->delete()) {
                    throw new RuntimeException('Could not replace the new leader\'s existing committee position.');
                }
            }

            $president = new ClubPosition();
            $president->club_id = (int) $fresh->id;
            $president->user_id = $newLeaderId;
            $president->position = ClubPosition::POSITION_PRESIDENT;
            $president->appointed_by = $actorId;
            if (!$president->save()) {
                throw new DomainException('Could not create the President position: ' . self::firstError($president));
            }

            if ($oldLeaderId !== null && $oldLeaderId !== $newLeaderId) {
                self::syncSpaceRole($fresh, $oldLeaderId, Space::USERGROUP_MEMBER, false);
            }
            self::syncSpaceRole($fresh, $newLeaderId, Space::USERGROUP_ADMIN, true);
            GroupService::syncClubLeadersGroup();

            AuditService::log(
                'club.leader.assigned',
                'Assigned ' . $newLeader->username . ' as club leader of "' . $fresh->name . '".',
                'club',
                (int) $fresh->id,
                [
                    'club_id' => (int) $fresh->id,
                    'previous_leader_user_id' => $oldLeaderId,
                    'new_leader_user_id' => $newLeaderId,
                    'space_id' => $fresh->space_id !== null ? (int) $fresh->space_id : null,
                ],
                $actorId
            );

            return $fresh;
        });
    }

    /**
     * Removes the current club leader. Admin only, active club only.
     */
    public static function removeLeader(Club $club, int $actorId): Club
    {
        self::assertClubAdmin($actorId);

        return Yii::$app->db->transaction(function () use ($club, $actorId): Club {
            $fresh = self::loadClub($club);
            self::assertActive($fresh);

            $oldLeaderId = $fresh->leader_user_id !== null ? (int) $fresh->leader_user_id : null;
            if ($oldLeaderId === null) {
                throw new DomainException('This club has no assigned leader.');
            }

            $oldLeader = User::findOne(['id' => $oldLeaderId]);

            $fresh->leader_user_id = null;
            if (!$fresh->save()) {
                throw new DomainException('Could not remove the club leader: ' . self::firstError($fresh));
            }

            $presidentRows = ClubPosition::find()
                ->where(['club_id' => $fresh->id, 'position' => ClubPosition::POSITION_PRESIDENT])
                ->all();
            foreach ($presidentRows as $presidentRow) {
                if (!$presidentRow->delete()) {
                    throw new RuntimeException('Could not remove the President position.');
                }
            }

            self::syncSpaceRole($fresh, $oldLeaderId, Space::USERGROUP_MEMBER, false);
            GroupService::syncClubLeadersGroup();

            AuditService::log(
                'club.leader.removed',
                'Removed ' . ($oldLeader !== null ? $oldLeader->username : 'user #' . $oldLeaderId)
                    . ' as club leader of "' . $fresh->name . '".',
                'club',
                (int) $fresh->id,
                [
                    'club_id' => (int) $fresh->id,
                    'previous_leader_user_id' => $oldLeaderId,
                    'space_id' => $fresh->space_id !== null ? (int) $fresh->space_id : null,
                ],
                $actorId
            );

            return $fresh;
        });
    }

    /**
     * Assigns a committee position (other than President) to a user.
     * Allowed for ManageClubs administrators or the leader of this specific club.
     */
    public static function assignPosition(Club $club, int $userId, string $position, int $actorId): ClubPosition
    {
        return Yii::$app->db->transaction(function () use ($club, $userId, $position, $actorId): ClubPosition {
            $fresh = self::loadClub($club);
            self::assertCanManageClub($fresh, $actorId);
            self::assertActive($fresh);

            if ($position === ClubPosition::POSITION_PRESIDENT) {
                throw new DomainException('The President / Club Leader position can only be assigned by an administrator through the club leader workflow.');
            }
            if (!in_array($position, ClubPosition::MANAGED_POSITIONS, true)) {
                throw new DomainException('Invalid committee position selected.');
            }

            $user = User::findOne(['id' => $userId]);
            if ($user === null || (int) $user->status !== User::STATUS_ENABLED) {
                throw new DomainException('Selected user is not an active member of the platform.');
            }

            if ($fresh->leader_user_id !== null && (int) $fresh->leader_user_id === $userId) {
                throw new DomainException('The club leader already serves as President and cannot be assigned another committee position.');
            }

            $existingPresident = ClubPosition::find()
                ->where(['club_id' => $fresh->id, 'user_id' => $userId, 'position' => ClubPosition::POSITION_PRESIDENT])
                ->exists();
            if ($existingPresident) {
                throw new DomainException('The President / Club Leader position can only be changed by an administrator through the club leader workflow.');
            }

            if (in_array($position, ClubPosition::SINGLE_HOLDER_POSITIONS, true)) {
                $currentHolder = ClubPosition::find()
                    ->where(['club_id' => $fresh->id, 'position' => $position])
                    ->andWhere(['!=', 'user_id', $userId])
                    ->one();
                if ($currentHolder !== null) {
                    $holder = $currentHolder->user;
                    throw new DomainException(
                        ClubPosition::labelFor($position) . ' is already held by '
                        . ($holder !== null ? $holder->username : 'user #' . $currentHolder->user_id)
                        . '. Remove the current holder before assigning this position.'
                    );
                }
            }

            $existing = ClubPosition::findOne([
                'club_id' => $fresh->id,
                'user_id' => $userId,
            ]);
            $previousPosition = $existing !== null ? $existing->position : null;
            if ($existing !== null && $existing->position === $position) {
                throw new DomainException(
                    $user->username . ' already holds the position ' . ClubPosition::labelFor($position) . ' in this club.'
                );
            }

            $positionModel = $existing ?? new ClubPosition();
            $positionModel->club_id = (int) $fresh->id;
            $positionModel->user_id = $userId;
            $positionModel->position = $position;
            $positionModel->appointed_by = $actorId;
            if (!$positionModel->save()) {
                throw new DomainException('Could not assign the committee position: ' . self::firstError($positionModel));
            }

            self::syncSpaceRole($fresh, $userId, Space::USERGROUP_MODERATOR, true);

            AuditService::log(
                'club.position.assigned',
                ($previousPosition !== null
                    ? 'Changed ' . $user->username . ' from ' . ClubPosition::labelFor($previousPosition)
                        . ' to ' . ClubPosition::labelFor($position)
                    : 'Assigned ' . $user->username . ' as ' . ClubPosition::labelFor($position))
                    . ' in "' . $fresh->name . '".',
                'club_position',
                (int) $positionModel->id,
                [
                    'club_id' => (int) $fresh->id,
                    'user_id' => $userId,
                    'previous_position' => $previousPosition,
                    'new_position' => $position,
                ],
                $actorId
            );

            return $positionModel;
        });
    }

    /**
     * Removes a committee position (other than President) from a user.
     * Allowed for ManageClubs administrators or the leader of this specific club.
     */
    public static function removePosition(Club $club, int $userId, int $actorId): void
    {
        Yii::$app->db->transaction(function () use ($club, $userId, $actorId): void {
            $fresh = self::loadClub($club);
            self::assertCanManageClub($fresh, $actorId);
            self::assertActive($fresh);

            $positionModel = ClubPosition::findOne([
                'club_id' => $fresh->id,
                'user_id' => $userId,
            ]);
            if ($positionModel === null) {
                throw new DomainException('That user does not hold a committee position in this club.');
            }

            if ($positionModel->position === ClubPosition::POSITION_PRESIDENT) {
                throw new DomainException('The club leader / President can only be removed by an administrator through the club leader workflow.');
            }

            $previousPosition = $positionModel->position;
            $positionId = (int) $positionModel->id;
            $user = User::findOne(['id' => $userId]);

            if (!$positionModel->delete()) {
                throw new RuntimeException('Could not remove the committee position.');
            }

            self::syncSpaceRole($fresh, $userId, Space::USERGROUP_MEMBER, false);

            AuditService::log(
                'club.position.removed',
                'Removed ' . ($user !== null ? $user->username : 'user #' . $userId)
                    . ' from ' . ClubPosition::labelFor($previousPosition)
                    . ' in "' . $fresh->name . '".',
                'club_position',
                $positionId,
                [
                    'club_id' => (int) $fresh->id,
                    'user_id' => $userId,
                    'previous_position' => $previousPosition,
                ],
                $actorId
            );
        });
    }

    /**
     * Synchronizes a member's linked HumHub Space role.
     * The Space owner's role is never altered.
     */
    private static function syncSpaceRole(Club $club, int $userId, string $role, bool $ensureMembership): void
    {
        if ($club->space_id === null) {
            return;
        }

        $space = Space::findOne(['id' => (int) $club->space_id]);
        if ($space === null) {
            return;
        }

        // Never alter the Space owner (derived from space.created_by).
        if ($space->isSpaceOwner($userId)) {
            return;
        }

        $membership = Membership::findOne([
            'space_id' => (int) $space->id,
            'user_id' => $userId,
        ]);

        if ($membership !== null) {
            if ($membership->group_id === Space::USERGROUP_OWNER) {
                return;
            }

            if ((int) $membership->status === Membership::STATUS_MEMBER) {
                if ($membership->group_id === $role) {
                    return;
                }
                $membership->scenario = Membership::SCENARIO_EDIT_ROLE;
                $membership->group_id = $role;
                if (!$membership->save()) {
                    throw new RuntimeException('Could not update the linked Space role: ' . self::firstError($membership));
                }
                return;
            }
        }

        if (!$ensureMembership) {
            // Demotions only adjust existing accepted memberships; nothing to do
            // when the user is not currently a Space member.
            return;
        }

        if (!$space->addMember($userId, 1, true, $role)) {
            throw new RuntimeException('Could not add the user to the linked club Space.');
        }
    }

    private static function loadClub(Club $club): Club
    {
        $fresh = Club::findOne(['id' => (int) $club->id]);
        if ($fresh === null) {
            throw new DomainException('Club not found.');
        }

        return $fresh;
    }

    private static function assertActive(Club $club): void
    {
        if (!$club->isActive()) {
            throw new DomainException('This club is inactive and read-only. Activate the club before changing its leadership or committee.');
        }
    }

    private static function currentUserId(): ?int
    {
        if (Yii::$app->user->isGuest) {
            return null;
        }

        return (int) Yii::$app->user->id;
    }

    private static function firstError(\yii\db\ActiveRecord $model): string
    {
        $errors = $model->getFirstErrors();
        return $errors ? (string) reset($errors) : 'Unknown validation error.';
    }
}
