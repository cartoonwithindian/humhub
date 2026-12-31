<?php

use humhub\helpers\Html;
use humhub\widgets\SiteLogo;

/**
 * DBIT Alumni Portal branded logo (header + authentication screens).
 *
 * @var $place string
 * @var $maxWidth int
 * @var $maxHeight int
 * @var $id string
 * @var $class string
 */

$mark = <<<'SVG'
<svg viewBox="0 0 48 48" xmlns="http://www.w3.org/2000/svg" role="img" aria-hidden="true" focusable="false">
    <rect width="48" height="48" rx="10" fill="#0B2468"/>
    <path d="M9 18.4 24 11l15 7.4L24 25.8 9 18.4Z" fill="#F12B0B"/>
    <path d="M35.2 19.4v8.2" fill="none" stroke="#ffffff" stroke-width="2.4" stroke-linecap="round"/>
    <circle cx="35.2" cy="29.4" r="2" fill="#ffffff"/>
    <path d="M14.5 28.4c3 2.9 6.2 4.4 9.5 4.4s6.5-1.5 9.5-4.4" fill="none" stroke="#ffffff" stroke-width="2.6" stroke-linecap="round"/>
    <path d="M17.5 35.8h13" fill="none" stroke="#ffffff" stroke-opacity=".45" stroke-width="2" stroke-linecap="round"/>
</svg>
SVG;
?>
<?php if ($place === SiteLogo::PLACE_TOP_MENU): ?>
    <a class="navbar-brand dbit-brand" href="<?= Yii::$app->homeUrl ?>" id="text-logo"
       aria-label="<?= Html::encode(Yii::$app->name) ?> — Home">
        <span class="dbit-brand-mark"><?= $mark ?></span>
        <span class="dbit-brand-text">
            <span class="dbit-brand-title">DBIT</span>
            <span class="dbit-brand-subtitle">Alumni Portal</span>
        </span>
    </a>
<?php endif; ?>

<?php if ($place === SiteLogo::PLACE_LOGIN): ?>
    <a class="dbit-brand dbit-auth-brand" href="<?= Yii::$app->homeUrl ?>" data-pjax-prevent
       aria-label="<?= Html::encode(Yii::$app->name) ?> — Home">
        <span class="dbit-brand-mark"><?= $mark ?></span>
        <span class="dbit-brand-text">
            <span class="dbit-brand-title">DBIT</span>
            <span class="dbit-brand-subtitle">Alumni Portal</span>
        </span>
    </a>
<?php endif; ?>