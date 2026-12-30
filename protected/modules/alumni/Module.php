<?php

namespace humhub\modules\alumni;

use humhub\components\Module as BaseModule;
use humhub\modules\alumni\permissions\ExportData;
use humhub\modules\alumni\permissions\ManageClubs;
use humhub\modules\alumni\permissions\ManageEvents;
use humhub\modules\alumni\permissions\ManageJobs;
use humhub\modules\alumni\permissions\ManageNotices;
use humhub\modules\alumni\permissions\ManagePlatform;
use humhub\modules\alumni\permissions\ModerateContent;
use humhub\modules\alumni\permissions\VerifyAlumni;
use humhub\modules\alumni\permissions\ViewAuditLog;
use Yii;

class Module extends BaseModule
{
    /**
     * All global administration permissions provided by this module.
     *
     * @return string[]
     */
    public static function getAdminPermissionClasses(): array
    {
        return [
            ManagePlatform::class,
            VerifyAlumni::class,
            ManageClubs::class,
            ManageJobs::class,
            ManageEvents::class,
            ModerateContent::class,
            ManageNotices::class,
            ViewAuditLog::class,
            ExportData::class,
        ];
    }

    /**
     * @inheritdoc
     */
    public function getPermissions($contentContainer = null)
    {
        if ($contentContainer !== null) {
            return [];
        }

        return array_map(static fn(string $class) => new $class(), static::getAdminPermissionClasses());
    }

    /**
     * Whether the current user has access to the Alumni admin portal.
     * Any one of the nine alumni administration permissions grants access.
     */
    public static function canAccessAdmin(): bool
    {
        if (Yii::$app->user->isGuest) {
            return false;
        }

        return (bool) Yii::$app->user->can(static::getAdminPermissionClasses());
    }
}
