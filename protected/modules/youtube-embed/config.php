<?php

use humhub\models\UrlOembed;
use humhub\modules\youtubeEmbed\Events;
use humhub\modules\youtubeEmbed\Module;

return [
    'id' => 'youtube-embed',
    'class' => Module::class,
    'namespace' => 'humhub\modules\youtubeEmbed',
    'events' => [
        [UrlOembed::class, UrlOembed::EVENT_FETCH, [Events::class, 'onOembedFetch']],
    ],
];
