<?php

namespace humhub\modules\youtubeEmbed;

use humhub\events\OembedFetchEvent;
use humhub\modules\youtubeEmbed\models\YouTubeVideo;
use humhub\modules\youtubeEmbed\services\YouTubeEmbedRenderer;
use Throwable;
use Yii;

class Events
{
    /**
     * Returns YouTube iframe embed markup for supported YouTube video URLs.
     *
     * Non-YouTube and unsupported URLs are left untouched so HumHub's default
     * oEmbed provider pipeline keeps working as before.
     */
    public static function onOembedFetch(OembedFetchEvent $event): void
    {
        try {
            if (!is_string($event->url) || trim($event->url) === '') {
                return;
            }

            $url = trim($event->url);
            $video = YouTubeVideo::fromUrl($url);
            if ($video === null) {
                return;
            }

            $event->setResult(YouTubeEmbedRenderer::render($video, $url));
        } catch (Throwable $e) {
            Yii::warning('YouTube embed rendering failed: ' . $e->getMessage(), 'youtube-embed');
        }
    }
}
