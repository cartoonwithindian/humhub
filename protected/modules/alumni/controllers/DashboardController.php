<?php

namespace humhub\modules\alumni\controllers;

use humhub\components\access\ControllerAccess;
use humhub\modules\alumni\components\AlumniController;
use humhub\modules\alumni\Module;
use humhub\modules\alumni\models\Member;
use humhub\modules\alumni\models\Message;
use humhub\modules\alumni\models\WorkExperience;
use humhub\modules\friendship\models\Friendship;
use humhub\modules\alumni\permissions\ManagePlatform;
use humhub\modules\alumni\services\DashboardService;
use Yii;

class DashboardController extends AlumniController
{
    /**
     * @inheritdoc
     */
    protected function getAccessRules()
    {
        return [
            [ControllerAccess::RULE_LOGGED_IN_ONLY],
        ];
    }

    public function actionIndex()
    {
        $user = Yii::$app->user->identity;
        $userId = (int) $user->id;

        $canManageCore = $user->isSystemAdmin();
        $member = Member::findOne(['user_id' => $userId]);
        // System administrators are platform operators, not student/alumni members.
        if ($member === null && !$canManageCore) {
            $member = Member::ensureForUser($userId);
        }

        $ledClubs = DashboardService::getLedClubs($userId);
        $committeeRoles = DashboardService::getCommitteeRoles($userId);

        $canAccessAdmin = Module::canAccessAdmin();
        $canManagePlatform = Yii::$app->user->can(ManagePlatform::class);
        $kpis = $canManagePlatform ? DashboardService::getAdminKpis() : [];
        $unreadMessages = Message::unreadCount($userId);
        $networkCount = (int) Friendship::getFriendsQuery($user)->count();
        $workCount = (int) WorkExperience::find()->where(['user_id' => $userId])->count();

        $this->view->setPageTitle('Dashboard');
        return $this->render('index', [
            'user' => $user,
            'member' => $member,
            'ledClubs' => $ledClubs,
            'committeeRoles' => $committeeRoles,
            'canAccessAdmin' => $canAccessAdmin,
            'canManagePlatform' => $canManagePlatform,
            'canManageCore' => $canManageCore,
            'kpis' => $kpis,
            'unreadMessages' => $unreadMessages,
            'networkCount' => $networkCount,
            'workCount' => $workCount,
        ]);
    }
}
