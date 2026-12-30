<?php

namespace humhub\modules\alumni\services;

use DomainException;
use humhub\modules\alumni\models\Club;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\Group;
use humhub\modules\user\models\User;
use RuntimeException;
use Yii;

class ClubService
{
    /**
     * The nine official clubs. Names are stored verbatim, including parentheses.
     */
    public const OFFICIAL_CLUBS = [
        [
            'name' => 'DonBosco Vani (Social Media)',
            'focus' => 'Social Media',
            'description' => 'The official social media and digital storytelling club of the college, managing online campaigns, campus updates and student voices.',
            'sort_order' => 10,
        ],
        [
            'name' => 'Kala-Akriti (Creative Art & Craft)',
            'focus' => 'Creative Art & Craft',
            'description' => 'A creative community for visual arts, craft, design and hands-on artistic expression across the campus.',
            'sort_order' => 20,
        ],
        [
            'name' => 'Shakes-Peers (Literature & Poetry)',
            'focus' => 'Literature & Poetry',
            'description' => 'A literary society celebrating poetry, prose, debate, readings and the written word.',
            'sort_order' => 30,
        ],
        [
            'name' => 'Vigyanam (Technology)',
            'focus' => 'Technology',
            'description' => 'The technology and innovation club for coding, electronics, robotics, workshops and tech-driven projects.',
            'sort_order' => 40,
        ],
        [
            'name' => 'Nav-Rang (Cultural)',
            'focus' => 'Cultural',
            'description' => 'The cultural club bringing music, dance, drama and campus festivals to life.',
            'sort_order' => 50,
        ],
        [
            'name' => 'Nav-Disha (Entrepreneurship)',
            'focus' => 'Entrepreneurship',
            'description' => 'An entrepreneurship forum connecting student innovators with startup skills, mentorship and venture-building activities.',
            'sort_order' => 60,
        ],
        [
            'name' => 'Jagriti (Social Outreach)',
            'focus' => 'Social Outreach',
            'description' => 'A social outreach club organizing community service, awareness drives and volunteering initiatives.',
            'sort_order' => 70,
        ],
        [
            'name' => 'Don Bosco Panthers (Sports)',
            'focus' => 'Sports',
            'description' => 'The sports club promoting fitness, teamwork and inter-college sporting events and tournaments.',
            'sort_order' => 80,
        ],
        [
            'name' => 'Eco Warriors (Environment & Sustainability)',
            'focus' => 'Environment & Sustainability',
            'description' => 'An environmental club championing sustainability, green campus initiatives and ecological awareness.',
            'sort_order' => 90,
        ],
    ];

    /**
     * Finds a club by name or creates its linked HumHub Space and club record.
     * Existing records are never overwritten.
     */
    public static function findOrCreateClub(
        string $name,
        ?string $focus = null,
        ?string $description = null,
        int $sortOrder = 100,
        ?int $creatorId = null
    ): Club {
        $name = trim($name);
        if ($name === '') {
            throw new DomainException('Club name is required.');
        }

        $existing = Club::findOne(['name' => $name]);
        if ($existing !== null) {
            return $existing;
        }

        $focus = $focus !== null ? trim($focus) : null;
        if ($focus === '') {
            $focus = null;
        }
        $description = $description !== null ? trim($description) : null;
        if ($description === '') {
            $description = null;
        }

        $space = Space::find()->where(['name' => $name])->one();
        if ($space !== null) {
            $linkedClub = Club::findOne(['space_id' => $space->id]);
            if ($linkedClub !== null) {
                throw new DomainException('The existing Space "' . $name . '" is already linked to club "' . $linkedClub->name . '".');
            }
        } else {
            if (mb_strlen($name) > 45) {
                throw new DomainException('Club name must be 45 characters or fewer because a linked HumHub Space has to be created.');
            }
            if (mb_strlen($name) < 2) {
                throw new DomainException('Club name must be at least 2 characters long.');
            }

            $creatorId = $creatorId ?: self::getDefaultAdminId();
            $creator = User::findOne(['id' => $creatorId]);
            if ($creator === null) {
                throw new RuntimeException('The club creator account could not be found.');
            }

            $space = new Space();
            $space->scenario = Space::SCENARIO_CREATE;
            $space->name = $name;
            $space->description = mb_substr($focus ?: ($description ?: $name), 0, 100);
            $space->about = $description;
            $space->visibility = Space::VISIBILITY_REGISTERED_ONLY;
            $space->join_policy = Space::JOIN_POLICY_APPLICATION;
            $space->status = Space::STATUS_ENABLED;
            $space->sort_order = 100;
            $space->created_by = (int) $creator->id;
            $space->updated_by = (int) $creator->id;

            // Validation is intentionally bypassed here so a custom ManageClubs
            // administrator can create the linked Space even without the core
            // CreatePublicSpace permission. All fields above are controlled.
            if (!$space->save(false)) {
                throw new RuntimeException('Could not create HumHub Space for club "' . $name . '".');
            }
        }

        $club = new Club();
        $club->name = $name;
        $club->focus = $focus;
        $club->description = $description;
        $club->space_id = (int) $space->id;
        $club->status = Club::STATUS_ACTIVE;
        $club->sort_order = $sortOrder;
        if (!$club->save()) {
            $errors = $club->getFirstErrors();
            throw new DomainException('Could not create club: ' . ($errors ? reset($errors) : 'unknown error'));
        }

        return $club;
    }

    /**
     * Creates any missing official clubs without touching existing records.
     *
     * @return string[] names of newly created clubs
     */
    public static function seedOfficialClubs(?int $creatorId = null): array
    {
        $creatorId = $creatorId ?: self::getDefaultAdminId();
        $created = [];

        foreach (self::OFFICIAL_CLUBS as $definition) {
            if (Club::find()->where(['name' => $definition['name']])->exists()) {
                continue;
            }
            self::findOrCreateClub(
                $definition['name'],
                $definition['focus'],
                $definition['description'],
                (int) $definition['sort_order'],
                $creatorId
            );
            $created[] = $definition['name'];
        }

        return $created;
    }

    public static function createClub(string $name, ?string $focus, ?string $description, int $actorId): Club
    {
        $name = trim($name);
        if ($name === '') {
            throw new DomainException('Club name is required.');
        }
        if (mb_strlen($name) > 100) {
            throw new DomainException('Club name must not exceed 100 characters.');
        }
        if (Club::find()->where(['name' => $name])->exists()) {
            throw new DomainException('A club with this name already exists.');
        }

        $focus = $focus !== null ? trim($focus) : null;
        if ($focus === '') {
            $focus = null;
        }
        if ($focus !== null && mb_strlen($focus) > 120) {
            throw new DomainException('Focus area must not exceed 120 characters.');
        }

        $description = $description !== null ? trim($description) : null;
        if ($description === '') {
            $description = null;
        }

        if (!Space::find()->where(['name' => $name])->exists()) {
            if (mb_strlen($name) > 45) {
                throw new DomainException('Club name must be 45 characters or fewer because a linked HumHub Space has to be created.');
            }
            if (mb_strlen($name) < 2) {
                throw new DomainException('Club name must be at least 2 characters long.');
            }
        }

        return Yii::$app->db->transaction(function () use ($name, $focus, $description, $actorId): Club {
            $club = self::findOrCreateClub($name, $focus, $description, 100, $actorId);
            AuditService::log(
                'club.created',
                'Created club "' . $club->name . '".',
                'club',
                (int) $club->id,
                [
                    'club_id' => (int) $club->id,
                    'name' => $club->name,
                    'space_id' => $club->space_id !== null ? (int) $club->space_id : null,
                ],
                $actorId
            );
            return $club;
        });
    }

    public static function toggleClubStatus(Club $club, int $actorId): string
    {
        return Yii::$app->db->transaction(function () use ($club, $actorId): string {
            $fresh = Club::findOne(['id' => (int) $club->id]);
            if ($fresh === null) {
                throw new DomainException('Club not found.');
            }

            $oldStatus = $fresh->status;
            $newStatus = $fresh->isActive() ? Club::STATUS_INACTIVE : Club::STATUS_ACTIVE;
            $fresh->status = $newStatus;
            if (!$fresh->save()) {
                $errors = $fresh->getFirstErrors();
                throw new DomainException('Could not update club status: ' . ($errors ? reset($errors) : 'unknown error'));
            }

            if ($fresh->space_id !== null) {
                $space = Space::findOne(['id' => (int) $fresh->space_id]);
                if ($space !== null) {
                    $space->status = $newStatus === Club::STATUS_ACTIVE
                        ? Space::STATUS_ENABLED
                        : Space::STATUS_DISABLED;
                    if (!$space->save(false)) {
                        throw new RuntimeException('Could not update the linked HumHub Space status.');
                    }
                }
            }

            $verb = $newStatus === Club::STATUS_ACTIVE ? 'Activated' : 'Deactivated';
            AuditService::log(
                'club.status.toggled',
                $verb . ' club "' . $fresh->name . '".',
                'club',
                (int) $fresh->id,
                [
                    'club_id' => (int) $fresh->id,
                    'previous_status' => $oldStatus,
                    'new_status' => $newStatus,
                    'space_id' => $fresh->space_id !== null ? (int) $fresh->space_id : null,
                ],
                $actorId
            );

            return $newStatus;
        });
    }

    public static function getDefaultAdminId(): int
    {
        $adminGroupId = Group::getAdminGroupId();
        $userId = (int) User::find()
            ->innerJoin('group_user', 'group_user.user_id = user.id')
            ->where(['group_user.group_id' => $adminGroupId, 'user.status' => User::STATUS_ENABLED])
            ->orderBy(['user.id' => SORT_ASC])
            ->select('user.id')
            ->scalar();

        if (!$userId) {
            $userId = (int) User::find()
                ->where(['status' => User::STATUS_ENABLED])
                ->orderBy(['id' => SORT_ASC])
                ->select('id')
                ->scalar();
        }

        if (!$userId) {
            throw new RuntimeException('No enabled administrator account exists.');
        }

        return $userId;
    }
}
