<?php

namespace humhub\modules\alumni\components;

use humhub\modules\mail\widgets\NotificationInbox;
use humhub\widgets\NotificationArea as BaseNotificationArea;

/**
 * Reorders notification-area widgets for the DBIT header.
 *
 * The Messenger module adds its inbox dropdown widget to NotificationArea.
 * Render that widget before the core notification bell so the header order is:
 * Messages, Notifications, Account.
 */
class NotificationArea extends BaseNotificationArea
{
    public function init()
    {
        parent::init();

        foreach ($this->widgets as &$widget) {
            if (($widget[0] ?? null) === NotificationInbox::class) {
                $widget[0] = MessagesInbox::class;
                $widget[2]['sortOrder'] = 5;
            }
        }
        unset($widget);
    }
}
