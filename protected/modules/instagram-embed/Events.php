<?php

namespace humhub\modules\instagramEmbed;

use humhub\events\OembedFetchEvent;
use humhub\modules\instagramEmbed\assets\InstagramEmbedAsset;
use humhub\modules\instagramEmbed\models\InstagramPost;
use humhub\modules\instagramEmbed\services\InstagramEmbedRenderer;
use Throwable;
use Yii;

class Events
{
    /**
     * Returns Instagram iframe embed markup for supported Instagram post URLs.
     *
     * Non-Instagram and unsupported URLs are left untouched so HumHub's default
     * oEmbed provider pipeline keeps working as before.
     */
    public static function onOembedFetch(OembedFetchEvent $event): void
    {
        try {
            if (!is_string($event->url) || trim($event->url) === '') {
                return;
            }

            $url = trim($event->url);
            $post = InstagramPost::fromUrl($url);
            if ($post === null) {
                return;
            }

            $event->setResult(InstagramEmbedRenderer::render($post, $url));
        } catch (Throwable $e) {
            Yii::warning('Instagram embed rendering failed: ' . $e->getMessage(), 'instagram-embed');
        }
    }

    /**
     * Loads the script that resizes Instagram iframes to their reported height.
     */
    public static function onLayoutAddons($event): void
    {
        try {
            InstagramEmbedAsset::register(Yii::$app->view);
        } catch (Throwable $e) {
            Yii::warning('Instagram embed asset registration failed: ' . $e->getMessage(), 'instagram-embed');
        }
    }
}
