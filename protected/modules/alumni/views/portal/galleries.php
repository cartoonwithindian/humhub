<?php

use humhub\components\View;
use humhub\helpers\Html;
use humhub\modules\user\models\User;
use humhub\modules\user\widgets\Image as UserImage;
use yii\helpers\Url;

/** @var View $this */
/** @var array<int, array{file: \humhub\modules\file\models\File, uploader: User|null, created_at: string}> $files */
?>
<div class="dbit-page dbit-gallery-page">
    <header class="dbit-page-head">
        <div>
            <span class="dbit-eyebrow">Campus &amp; alumni moments</span>
            <h1>Galleries</h1>
            <p>Photos shared by the DBIT community in public posts and spaces.</p>
        </div>
        <div class="dbit-page-actions">
            <?= Html::a('<i class="fa fa-pencil-square-o" aria-hidden="true"></i> Share Photos', ['/alumni/dashboard/index'], ['class' => 'dbit-btn dbit-btn-accent']) ?>
        </div>
    </header>

    <?php if (empty($files)): ?>
        <div class="dbit-card dbit-empty-state">
            <div class="dbit-empty-icon"><i class="fa fa-camera-retro" aria-hidden="true"></i></div>
            <h2>No public photos yet</h2>
            <p>Share a campus memory or event photo from your dashboard composer and it will appear here.</p>
            <?= Html::a('<i class="fa fa-pencil-square-o" aria-hidden="true"></i> Share the First Photo', ['/alumni/dashboard/index'], ['class' => 'dbit-btn dbit-btn-navy']) ?>
        </div>
    <?php else: ?>
        <div class="dbit-gallery-grid">
            <?php foreach ($files as $item): ?>
                <?php
                $file = $item['file'];
                $uploader = $item['uploader'];
                $uploaderName = $uploader !== null ? ($uploader->displayName ?: $uploader->username) : 'DBIT Community';
                $title = trim((string) $file->title) !== '' ? (string) $file->title : (string) $file->file_name;
                ?>
                <figure class="dbit-gallery-item">
                    <a href="<?= Html::encode($file->getUrl()) ?>" target="_blank" rel="noopener" aria-label="Open <?= Html::encode($title) ?>">
                        <img src="<?= Html::encode($file->getUrl()) ?>" alt="<?= Html::encode($title) ?>" loading="lazy">
                    </a>
                    <figcaption>
                        <strong><?= Html::encode(mb_strimwidth($title, 0, 52, '…')) ?></strong>
                        <span>
                            <?php if ($uploader !== null): ?>
                                <a href="<?= Html::encode(Url::to(['/alumni/profile/index', 'id' => (int) $uploader->id])) ?>"><?= Html::encode($uploaderName) ?></a>
                            <?php else: ?>
                                <?= Html::encode($uploaderName) ?>
                            <?php endif; ?>
                            · <?= Html::encode(Yii::$app->formatter->asDate($item['created_at'], 'medium')) ?>
                        </span>
                    </figcaption>
                </figure>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
