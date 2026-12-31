<?php

use humhub\components\View;
use humhub\helpers\Html;
use humhub\modules\alumni\models\Member;
use humhub\modules\stream\widgets\StreamViewer;
use humhub\modules\user\models\User;
use yii\helpers\Url;

/** @var View $this */
/** @var User $user */
$member = Member::findOne(['user_id' => (int) $user->id]);
$displayName = $user->displayName ?: $user->username;
?>
<div class="dbit-page dbit-feed-page">
    <header class="dbit-page-head">
        <div>
            <span class="dbit-eyebrow">Live community updates</span>
            <h1>Community Feed</h1>
            <p>Posts, photos and conversations from DBIT alumni, students and faculty.</p>
        </div>
        <div class="dbit-page-actions">
            <?= Html::a('<i class="fa fa-pencil-square-o" aria-hidden="true"></i> Share an Update', ['/alumni/dashboard/index'], ['class' => 'dbit-btn dbit-btn-accent']) ?>
        </div>
    </header>

    <div class="dbit-feed-layout">
        <aside class="dbit-feed-side">
            <section class="dbit-card dbit-feed-profile">
                <span class="dbit-eyebrow">Signed in as</span>
                <h2><?= Html::encode($displayName) ?></h2>
                <p>@<?= Html::encode($user->username) ?></p>
                <?php if ($member !== null && $member->getGraduationYearValue()): ?>
                    <span class="dbit-chip dbit-chip-navy">Batch of <?= (int) $member->getGraduationYearValue() ?></span>
                <?php endif; ?>
                <div class="dbit-feed-side-actions">
                    <?= Html::a('<i class="fa fa-user" aria-hidden="true"></i> My Profile', ['/alumni/profile/index', 'id' => (int) $user->id], ['class' => 'dbit-btn dbit-btn-outline dbit-btn-sm dbit-btn-block']) ?>
                    <?= Html::a('<i class="fa fa-users" aria-hidden="true"></i> Alumni Directory', ['/alumni/directory/index'], ['class' => 'dbit-btn dbit-btn-navy dbit-btn-sm dbit-btn-block']) ?>
                </div>
            </section>
            <section class="dbit-card dbit-feed-tip">
                <h2><i class="fa fa-lightbulb-o" aria-hidden="true"></i> Feed tips</h2>
                <p>Use the composer on your dashboard to share text, photos, videos or files. Public profile posts from across the community appear in this stream.</p>
            </section>
        </aside>
        <section class="dbit-card dbit-feed-main">
            <div class="dbit-card-head">
                <h2>Latest Activity</h2>
                <span class="dbit-live-pill"><span></span> Live stream</span>
            </div>
            <div class="dbit-stream-wrap">
                <?= StreamViewer::widget([
                    'options' => ['class' => 'dashboard-wall-stream dbit-stream'],
                    'streamAction' => '//dashboard/dashboard/stream',
                    'showFilters' => false,
                    'messageStreamEmpty' => '<b>No community updates yet.</b><br>Be the first to share something with the DBIT network.',
                ]) ?>
            </div>
        </section>
    </div>
</div>
