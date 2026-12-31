<?php

namespace humhub\modules\linkedinEmbed\services;

use humhub\helpers\Html;
use humhub\modules\linkedinEmbed\models\LinkedInPost;
use Yii;

/**
 * Builds the oEmbed-compatible HTML preview for a LinkedIn post.
 */
class LinkedInEmbedRenderer
{
    /**
     * LinkedIn embed cards are taller than the 16:9 default oEmbed ratio.
     */
    private const FRAME_HEIGHT = '560px';

    public static function render(LinkedInPost $post, string $originalUrl): string
    {
        $iframe = Html::tag('iframe', '', [
            'src' => $post->getEmbedUrl(),
            'title' => Yii::t('LinkedinEmbedModule.base', 'LinkedIn post'),
            'width' => '100%',
            'height' => '100%',
            'loading' => 'lazy',
            'allowfullscreen' => true,
            'style' => 'position:absolute;top:0;left:0;width:100%;height:100%;border:0;',
        ]);

        return Html::tag('div', $iframe, [
            'class' => 'oembed_snippet linkedin-embed',
            'data' => [
                'richtext-feature' => '1',
                'oembed-provider' => 'www.linkedin.com',
                'url' => $originalUrl,
            ],
            'style' => 'padding-top:0;padding-bottom:0;height:' . self::FRAME_HEIGHT . ';',
        ]);
    }
}
