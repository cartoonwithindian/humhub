<?php

namespace humhub\modules\instagramEmbed\assets;

use humhub\components\assets\AssetBundle;

class InstagramEmbedAsset extends AssetBundle
{
    public $sourcePath = '@instagram-embed/resources';

    public $js = [
        'js/instagram-embed.js',
    ];
}
