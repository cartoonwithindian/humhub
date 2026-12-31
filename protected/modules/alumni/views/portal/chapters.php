<?php

use humhub\components\View;
use humhub\helpers\Html;
use yii\helpers\Url;

/** @var View $this */
/** @var array<int, array{name: string, cnt: int|string, is_city: int|string}> $chapters */
?>
<div class="dbit-page dbit-chapters-page">
    <header class="dbit-page-head">
        <div>
            <span class="dbit-eyebrow">Alumni in your region</span>
            <h1>Alumni Chapters</h1>
            <p>Chapters are formed from alumni chapter names and current cities in member profiles.</p>
        </div>
        <div class="dbit-page-actions">
            <?= Html::a('<i class="fa fa-map-marker" aria-hidden="true"></i> Nearby Alumni', ['/alumni/nearby'], ['class' => 'dbit-btn dbit-btn-outline']) ?>
        </div>
    </header>

    <?php if (empty($chapters)): ?>
        <div class="dbit-card dbit-empty-state">
            <div class="dbit-empty-icon"><i class="fa fa-globe" aria-hidden="true"></i></div>
            <h2>No chapters to show yet</h2>
            <p>Chapters appear as alumni add their chapter or current city in their profile.</p>
            <?= Html::a('Update Your Profile', ['/alumni/profile/edit'], ['class' => 'dbit-btn dbit-btn-navy']) ?>
        </div>
    <?php else: ?>
        <div class="dbit-chapter-grid">
            <?php foreach ($chapters as $chapter): ?>
                <?php
                $name = (string) $chapter['name'];
                $isCity = (int) $chapter['is_city'] === 1;
                $url = Url::to(['/alumni/directory/index', $isCity ? 'current_city' : 'chapter' => $name]);
                ?>
                <a class="dbit-card dbit-chapter-card" href="<?= Html::encode($url) ?>">
                    <span class="dbit-chapter-icon"><i class="fa <?= $isCity ? 'fa-map-marker' : 'fa-users' ?>" aria-hidden="true"></i></span>
                    <span class="dbit-chapter-copy">
                        <strong><?= Html::encode($name) ?></strong>
                        <small><?= $isCity ? 'City-based alumni group' : 'Official alumni chapter' ?></small>
                    </span>
                    <span class="dbit-chapter-count"><strong><?= (int) $chapter['cnt'] ?></strong><small>alumni</small></span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
