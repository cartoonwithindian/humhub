<?php

use humhub\components\View;
use humhub\helpers\Html;

/** @var View $this */
/** @var array $action */
/** @var string $assetBase */

$decorSvgs = [
    'memories' => '<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
        . '<rect x="9" y="16" width="38" height="30" rx="4"/>'
        . '<circle cx="21" cy="27" r="3.5"/>'
        . '<path d="M12 41l10-9 7 6 6-5 10 9"/>'
        . '<path d="M46.5 22H53a3 3 0 0 1 3 3v22a3 3 0 0 1-3 3H22a3 3 0 0 1-3-3v-2"/>'
        . '</svg>',
    'birthdays' => '<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
        . '<rect x="11" y="26" width="42" height="12" rx="2.5"/>'
        . '<path d="M16 38v15a3 3 0 0 0 3 3h26a3 3 0 0 0 3-3V38"/>'
        . '<path d="M32 26v30"/>'
        . '<path d="M32 26c-3-8-12-8-12-3 0 3 5 3 12 3Z"/>'
        . '<path d="M32 26c3-8 12-8 12-3 0 3-5 3-12 3Z"/>'
        . '</svg>',
];

$iconImg = isset($action['icon_img']) ? $assetBase . '/img/dbit/' . $action['icon_img'] : null;
$decorImg = isset($action['decor_img']) ? $assetBase . '/img/dbit/' . $action['decor_img'] : null;
$decorSvg = isset($action['decor_svg']) ? ($decorSvgs[$action['decor_svg']] ?? '') : '';
$isModal = isset($action['modal']);
$modal = $isModal ? $action['modal'] : [];

if ($isModal) {
    $tagOptions = [
        'type' => 'button',
        'class' => 'dbit-action-card',
        'data-dbit-quick-action' => '',
        'data-type' => $modal['type'],
        'data-heading' => $modal['heading'],
        'data-submit' => $modal['submit'],
        'data-title-label' => $modal['title_label'],
        'data-org-label' => $modal['org_label'],
        'data-org-placeholder' => $modal['org_placeholder'],
        'data-location-label' => $modal['location_label'],
        'data-desc-placeholder' => $modal['desc_placeholder'],
    ];
} else {
    $tagOptions = [
        'class' => 'dbit-action-card dbit-action-card-link',
        'href' => $action['url'],
    ];
}
?>
<?= Html::beginTag($isModal ? 'button' : 'a', $tagOptions) ?>
    <span class="dbit-action-top">
        <span class="dbit-action-icon<?= $iconImg === null ? ' dbit-action-icon-fallback' : '' ?>">
            <?php if ($iconImg !== null): ?>
                <img src="<?= Html::encode($iconImg) ?>" alt="" width="52" height="52" loading="lazy">
            <?php else: ?>
                <i class="fa <?= Html::encode($action['icon_fa'] ?? 'fa-star') ?>" aria-hidden="true"></i>
            <?php endif; ?>
        </span>
        <span class="dbit-action-copy">
            <strong><?= Html::encode($action['title']) ?></strong>
            <span><?= Html::encode($action['desc']) ?></span>
        </span>
    </span>
    <span class="dbit-action-foot">
        <span class="dbit-action-cta"><?= Html::encode($action['cta']) ?> <i class="fa fa-arrow-right" aria-hidden="true"></i></span>
    </span>
    <?php if ($decorImg !== null): ?>
        <span class="dbit-action-decor" aria-hidden="true">
            <img src="<?= Html::encode($decorImg) ?>" alt="" loading="lazy">
        </span>
    <?php elseif ($decorSvg !== ''): ?>
        <span class="dbit-action-decor dbit-action-decor-svg" aria-hidden="true"><?= $decorSvg ?></span>
    <?php endif; ?>
<?= Html::endTag($isModal ? 'button' : 'a') ?>
