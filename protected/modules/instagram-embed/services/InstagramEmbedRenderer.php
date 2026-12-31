<?php

namespace humhub\modules\instagramEmbed\services;

use humhub\helpers\Html;
use humhub\modules\instagramEmbed\models\InstagramPost;
use Yii;

/**
 * Builds the oEmbed-compatible HTML preview for an Instagram post.
 */
class InstagramEmbedRenderer
{
    /**
     * Initial iframe height before Instagram reports its measured height.
     */
    private const DEFAULT_FRAME_HEIGHT = '640px';

    public static function render(InstagramPost $post, string $originalUrl): string
    {
        $iframe = Html::tag('iframe', '', [
            'class' => 'instagram-embed-frame',
            'src' => $post->getEmbedUrl(),
            'title' => Yii::t('InstagramEmbedModule.base', 'Instagram post'),
            'width' => '100%',
            'height' => '640',
            'loading' => 'lazy',
            'allowfullscreen' => true,
            // Keep the iframe in normal flow so the wrapper grows with the embed.
            'style' => 'position:relative;top:auto;left:auto;display:block;width:100%;height:'
                . self::DEFAULT_FRAME_HEIGHT . ';border:0;',
        ]);

        return Html::tag('div', $iframe, [
            'class' => 'oembed_snippet instagram-embed',
            'data' => [
                'richtext-feature' => '1',
                'oembed-provider' => 'www.instagram.com',
                'url' => $originalUrl,
            ],
            'style' => 'padding-top:0;padding-bottom:0;height:auto;',
        ]);
    }
}
