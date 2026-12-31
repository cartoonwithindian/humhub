<?php

namespace humhub\modules\alumni\components;

use humhub\modules\mail\widgets\NotificationInbox;

/**
 * Messenger inbox widget with the DBIT outlined message logo.
 */
class MessagesInbox extends NotificationInbox
{
    private const MESSAGE_LOGO = <<<'SVG'
<svg viewBox="0 0 512 512" width="100%" height="100%" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid meet" aria-hidden="true" focusable="false">
  <path d="M172 132V96C172 76 185 66 203 66H457C477 66 488 80 488 98V348C488 368 475 381 457 381H422" stroke="currentColor" stroke-width="12" stroke-linecap="round" stroke-linejoin="round" />
  <path d="M172 132H391C411 132 422 145 422 164V414C422 434 410 446 391 446H24" stroke="currentColor" stroke-width="12" stroke-linecap="round" stroke-linejoin="round" />
  <path d="M24 446C71 446 106 410 106 363V164C106 145 119 132 138 132H172" stroke="currentColor" stroke-width="12" stroke-linecap="round" stroke-linejoin="round" />
</svg>
SVG;

    public function getViewPath()
    {
        $reflection = new \ReflectionClass(NotificationInbox::class);
        return dirname($reflection->getFileName()) . DIRECTORY_SEPARATOR . 'views';
    }

    public function run()
    {
        $html = parent::run();

        $html = str_replace(
            'id="icon-messages" data-bs-toggle="dropdown"',
            'id="icon-messages" data-bs-toggle="dropdown" aria-label="Messages" title="Messages" aria-haspopup="true"',
            $html
        );

        return str_replace(
            '<i class="fa fa-envelope"></i>',
            '<span class="dbit-header-msg-logo">' . self::MESSAGE_LOGO . '</span>',
            $html
        );
    }
}
