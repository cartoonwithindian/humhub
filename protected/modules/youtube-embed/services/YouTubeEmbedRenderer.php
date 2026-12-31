<?php

namespace humhub\modules\youtubeEmbed\services;

use humhub\helpers\Html;
use humhub\modules\youtubeEmbed\models\YouTubeVideo;
use Yii;

/**
 * Builds the oEmbed-compatible HTML preview for a YouTube video.
 */
class YouTubeEmbedRenderer
{
    /**
     * Maximum rendered player width. The iframe keeps a 16:9 aspect ratio.
     */
    private const MAX_WIDTH = '560px';

    public static function render(YouTubeVideo $video, string $originalUrl): string
    {
        $iframe = Html::tag('iframe', '', [
            'class' => 'youtube-embed-frame',
            'src' => $video->getEmbedUrl(),
            'title' => Yii::t('YoutubeEmbedModule.base', 'YouTube video'),
            'width' => '560',
            'height' => '315',
            'loading' => 'lazy',
            'allowfullscreen' => true,
            'allow' => 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share',
            'referrerpolicy' => 'strict-origin-when-cross-origin',
            // Override HumHub's absolutely positioned iframe rule so the player
            // keeps its intrinsic 16:9 height at every responsive width.
            'style' => 'position:relative;top:auto;left:auto;display:block;width:100%;max-width:'
                . self::MAX_WIDTH . ';height:auto;aspect-ratio:16 / 9;border:0;',
        ]);

        return Html::tag('div', $iframe, [
            'class' => 'oembed_snippet youtube-embed',
            'data' => [
                'richtext-feature' => '1',
                'oembed-provider' => 'www.youtube.com',
                'url' => $originalUrl,
            ],
            'style' => 'padding-top:0;padding-bottom:0;height:auto;max-width:' . self::MAX_WIDTH . ';',
        ]);
    }
}
