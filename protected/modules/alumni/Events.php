<?php

namespace humhub\modules\alumni;

use humhub\helpers\ControllerHelper;
use humhub\modules\alumni\models\Club;
use humhub\modules\alumni\models\Member;
use humhub\modules\ui\menu\MenuLink;
use humhub\modules\user\models\User;
use Throwable;
use Yii;

class Events
{
    /**
     * Adds the Alumni Hub navigation entries to the main top menu.
     */
    public static function onTopMenuInit($event): void
    {
        if (Yii::$app->user->isGuest) {
            return;
        }

        $menu = $event->sender;

        $menu->addEntry(new MenuLink([
            'id' => 'alumni-hub',
            'label' => Yii::t('AlumniModule.base', 'Alumni Hub'),
            'url' => ['/alumni/dashboard'],
            'icon' => 'graduation-cap',
            'sortOrder' => 50,
            'isActive' => ControllerHelper::isActivePath('alumni', 'dashboard'),
        ]));

        $menu->addEntry(new MenuLink([
            'id' => 'alumni-clubs',
            'label' => Yii::t('AlumniModule.base', 'Clubs'),
            'url' => ['/alumni/club/index'],
            'icon' => 'users',
            'sortOrder' => 150,
            'isActive' => ControllerHelper::isActivePath('alumni', 'club', ['index']),
        ]));

        $leadsActiveClub = Club::find()
            ->where([
                'leader_user_id' => (int) Yii::$app->user->id,
                'status' => Club::STATUS_ACTIVE,
            ])
            ->exists();

        if ($leadsActiveClub) {
            $menu->addEntry(new MenuLink([
                'id' => 'alumni-club-committee',
                'label' => Yii::t('AlumniModule.base', 'Club Committee'),
                'url' => ['/alumni/club/committee'],
                'icon' => 'users',
                'sortOrder' => 160,
                'isActive' => ControllerHelper::isActivePath('alumni', 'club', ['committee']),
            ]));
        }

        if (Module::canAccessAdmin()) {
            $menu->addEntry(new MenuLink([
                'id' => 'alumni-admin',
                'label' => Yii::t('AlumniModule.base', 'Admin Portal'),
                'url' => ['/alumni/admin/index'],
                'icon' => 'cog',
                'sortOrder' => 900,
                'isActive' => ControllerHelper::isActivePath('alumni', 'admin'),
            ]));
        }
    }

    /**
     * Creates the member tracking record when a new user is inserted.
     * Failures are logged and never block user registration.
     */
    public static function onUserAfterInsert($event): void
    {
        try {
            $user = $event->sender ?? null;
            if (!$user instanceof User || !$user->id) {
                return;
            }

            Member::ensureForUser((int) $user->id);
        } catch (Throwable $e) {
            Yii::error('Alumni module failed to create member record: ' . $e->getMessage(), 'alumni');
        }
    }
}
