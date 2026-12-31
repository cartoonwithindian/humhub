<?php

use humhub\modules\alumni\Events;
use humhub\modules\dashboard\controllers\DashboardController;
use humhub\components\Controller;
use yii\base\Application;
use humhub\modules\alumni\Module;
use humhub\modules\user\models\User;
use humhub\widgets\TopMenu;

return [
    'id' => 'alumni',
    'class' => Module::class,
    'namespace' => 'humhub\modules\alumni',
    'events' => [
        [Application::class, Application::EVENT_BEFORE_REQUEST, [Events::class, 'onBeforeRequest']],
        [TopMenu::class, TopMenu::EVENT_INIT, [Events::class, 'onTopMenuInit']],
        [User::class, User::EVENT_AFTER_INSERT, [Events::class, 'onUserAfterInsert']],
        [DashboardController::class, Controller::EVENT_BEFORE_ACTION, [Events::class, 'onDashboardBeforeAction']],
    ],
    'consoleControllerMap' => [
        'alumni' => 'humhub\modules\alumni\commands\SetupController',
    ],
];
