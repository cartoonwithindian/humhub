<?php

use humhub\components\View;
use humhub\helpers\Html;
use humhub\modules\user\models\User;
use humhub\modules\user\widgets\Image as UserImage;
use yii\helpers\Url;

/** @var View $this */
/** @var array<int, array{user: User, day: int}> $birthdays */
/** @var string $monthName */
$today = (int) date('j');
?>
<div class="dbit-page dbit-birthday-page">
    <header class="dbit-page-head">
        <div>
            <span class="dbit-eyebrow"><?= Html::encode($monthName) ?> celebrations</span>
            <h1>Alumni Birthdays</h1>
            <p>Wish your DBIT batchmates a happy birthday and keep the community spirit alive.</p>
        </div>
        <div class="dbit-page-actions">
            <?= Html::a('<i class="fa fa-th-large" aria-hidden="true"></i> Dashboard', ['/alumni/dashboard/index'], ['class' => 'dbit-btn dbit-btn-outline']) ?>
        </div>
    </header>

    <?php if (empty($birthdays)): ?>
        <div class="dbit-card dbit-empty-state">
            <div class="dbit-empty-icon"><i class="fa fa-birthday-cake" aria-hidden="true"></i></div>
            <h2>No birthdays listed in <?= Html::encode($monthName) ?></h2>
            <p>When alumni add their birthday to their profile, it will appear here during their birthday month.</p>
            <?= Html::a('Update Your Profile', ['/alumni/profile/edit'], ['class' => 'dbit-btn dbit-btn-navy']) ?>
        </div>
    <?php else: ?>
        <div class="dbit-birthday-grid">
            <?php foreach ($birthdays as $entry): ?>
                <?php
                $bUser = $entry['user'];
                $day = (int) $entry['day'];
                $bName = $bUser->displayName ?: $bUser->username;
                $isToday = $day === $today;
                $isSelf = (int) $bUser->id === (int) Yii::$app->user->id;
                ?>
                <article class="dbit-card dbit-birthday-card<?= $isToday ? ' is-today' : '' ?>">
                    <div class="dbit-birthday-date">
                        <strong><?= $day ?></strong>
                        <span><?= Html::encode(substr($monthName, 0, 3)) ?></span>
                        <?php if ($isToday): ?><em>Today</em><?php endif; ?>
                    </div>
                    <div class="dbit-birthday-body">
                        <?= UserImage::widget([
                            'user' => $bUser,
                            'width' => 56,
                            'link' => Url::to(['/alumni/profile/index', 'id' => (int) $bUser->id]),
                            'hideOnlineStatus' => true,
                        ]) ?>
                        <div>
                            <h2><a href="<?= Html::encode(Url::to(['/alumni/profile/index', 'id' => (int) $bUser->id])) ?>"><?= Html::encode($bName) ?></a><?= $isSelf ? ' <small>(You)</small>' : '' ?></h2>
                            <p>@<?= Html::encode($bUser->username) ?></p>
                        </div>
                    </div>
                    <?php if (!$isSelf): ?>
                        <div class="dbit-birthday-actions">
                            <?= Html::a('<i class="fa fa-envelope-o" aria-hidden="true"></i> Send Wishes', ['/alumni/messages/compose', 'to' => (int) $bUser->id], ['class' => 'dbit-btn dbit-btn-accent dbit-btn-sm']) ?>
                            <?= Html::a('View Profile', ['/alumni/profile/index', 'id' => (int) $bUser->id], ['class' => 'dbit-btn dbit-btn-outline dbit-btn-sm']) ?>
                        </div>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
