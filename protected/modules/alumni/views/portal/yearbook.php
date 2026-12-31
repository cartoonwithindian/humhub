<?php

use humhub\components\View;
use humhub\helpers\Html;
use yii\helpers\Url;

/** @var View $this */
/** @var array<int, array{year: int|string, cnt: int|string}> $years */
?>
<div class="dbit-page dbit-yearbook-page">
    <header class="dbit-page-head">
        <div>
            <span class="dbit-eyebrow">Batches through the years</span>
            <h1>Yearbook</h1>
            <p>Choose a graduation year to revisit your batch and discover alumni from every era at DBIT.</p>
        </div>
        <div class="dbit-page-actions">
            <?= Html::a('<i class="fa fa-th-large" aria-hidden="true"></i> Full Directory', ['/alumni/directory/index'], ['class' => 'dbit-btn dbit-btn-outline']) ?>
        </div>
    </header>

    <?php if (empty($years)): ?>
        <div class="dbit-card dbit-empty-state">
            <div class="dbit-empty-icon"><i class="fa fa-book" aria-hidden="true"></i></div>
            <h2>The yearbook is waiting for its first batch</h2>
            <p>Add your graduation year to your profile to help build the DBIT yearbook.</p>
            <?= Html::a('Update Your Profile', ['/alumni/profile/edit'], ['class' => 'dbit-btn dbit-btn-navy']) ?>
        </div>
    <?php else: ?>
        <div class="dbit-yearbook-grid">
            <?php foreach ($years as $row): ?>
                <?php $year = (int) $row['year']; ?>
                <a class="dbit-card dbit-year-card" href="<?= Html::encode(Url::to(['/alumni/directory/index', 'graduation_year' => $year])) ?>">
                    <span class="dbit-year-number"><?= $year ?></span>
                    <span class="dbit-year-label">Batch of <?= $year ?></span>
                    <span class="dbit-year-count"><strong><?= (int) $row['cnt'] ?></strong> alumni</span>
                    <span class="dbit-year-link">View Batch <i class="fa fa-arrow-right" aria-hidden="true"></i></span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
