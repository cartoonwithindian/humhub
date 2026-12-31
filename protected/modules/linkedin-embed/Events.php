<?php

namespace humhub\modules\linkedinEmbed;

use humhub\events\OembedFetchEvent;
use humhub\modules\linkedinEmbed\models\LinkedInPost;
use humhub\modules\linkedinEmbed\services\LinkedInEmbedRenderer;
use Throwable;
use Yii;

class Events
{
    /**
     * Returns LinkedIn iframe embed markup for supported LinkedIn post URLs.
     *
     * Non-LinkedIn and unsupported URLs are left untouched so HumHub's default
     * oEmbed provider pipeline keeps working as before.
     */
    public static function onOembedFetch(OembedFetchEvent $event): void
    {
        try {
            if (!is_string($event->url) || trim($event->url) === '') {
                return;
            }

            $url = trim($event->url);
            $post = LinkedInPost::fromUrl($url);
            if ($post === null) {
                return;
            }

            $event->setResult(LinkedInEmbedRenderer::render($post, $url));
        } catch (Throwable $e) {
            Yii::warning('LinkedIn embed rendering failed: ' . $e->getMessage(), 'linkedin-embed');
        }
    }
}
