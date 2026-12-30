<?php

use humhub\modules\alumni\Events;
use humhub\modules\alumni\Module;
use humhub\modules\user\models\User;
use humhub\widgets\TopMenu;

return [
    'id' => 'alumni',
    'class' => Module::class,
    'namespace' => 'humhub\modules\alumni',
    'events' => [
        [TopMenu::class, TopMenu::EVENT_INIT, [Events::class, 'onTopMenuInit']],
        [User::class, User::EVENT_AFTER_INSERT, [Events::class, 'onUserAfterInsert']],
    ],
    'consoleControllerMap' => [
        'alumni' => 'humhub\modules\alumni\commands\SetupController',
    ],
];
