<?php

use humhub\models\UrlOembed;
use humhub\modules\instagramEmbed\Events;
use humhub\modules\instagramEmbed\Module;
use humhub\widgets\LayoutAddons;

return [
    'id' => 'instagram-embed',
    'class' => Module::class,
    'namespace' => 'humhub\modules\instagramEmbed',
    'events' => [
        [UrlOembed::class, UrlOembed::EVENT_FETCH, [Events::class, 'onOembedFetch']],
        [LayoutAddons::class, LayoutAddons::EVENT_BEFORE_RUN, [Events::class, 'onLayoutAddons']],
    ],
];
