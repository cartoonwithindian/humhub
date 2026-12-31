<?php

use humhub\models\UrlOembed;
use humhub\modules\linkedinEmbed\Events;
use humhub\modules\linkedinEmbed\Module;

return [
    'id' => 'linkedin-embed',
    'class' => Module::class,
    'namespace' => 'humhub\modules\linkedinEmbed',
    'events' => [
        [UrlOembed::class, UrlOembed::EVENT_FETCH, [Events::class, 'onOembedFetch']],
    ],
];
