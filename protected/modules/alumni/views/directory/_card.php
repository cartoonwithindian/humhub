<?php

use humhub\helpers\Html;
use humhub\modules\alumni\models\Member;
use humhub\modules\user\models\User;
use humhub\modules\user\widgets\Image as UserImage;

/** @var User $user */
/** @var Member $member */
$profileUrl = ['/alumni/profile/index', 'id' => (int) $user->id];
$isSelf = (int) Yii::$app->user->id === (int) $user->id;
$year = $member->getGraduationYearValue();
$course = $member->getCourseName();
$location = $member->getLocationLabel();
$displayName = $user->displayName ?: $user->username;
?>
<article class="dbit-alumni-card" data-alumni-id="<?= (int) $user->id ?>">
    <a class="dbit-alumni-card-photo" href="<?= Html::encode(\yii\helpers\Url::to($profileUrl)) ?>" aria-label="View profile of <?= Html::encode($displayName) ?>">
        <?= UserImage::widget([
            'user' => $user,
            'width' => 96,
            'link' => false,
            'hideOnlineStatus' => true,
            'htmlOptions' => ['class' => 'dbit-alumni-avatar'],
            'imageOptions' => ['class' => 'dbit-alumni-avatar-img', 'loading' => 'lazy'],
        ]) ?>
    </a>
    <div class="dbit-alumni-card-body">
        <div class="dbit-alumni-card-badges">
            <span class="dbit-chip dbit-chip-role"><?= Html::encode($member->getTypeLabel()) ?></span>
            <?php if ($member->verification_status === Member::VERIFICATION_VERIFIED): ?>
                <span class="dbit-chip dbit-chip-verified"><i class="fa fa-check-circle" aria-hidden="true"></i> Verified</span>
            <?php endif; ?>
        </div>
        <h3 class="dbit-alumni-name"><a href="<?= Html::encode(\yii\helpers\Url::to($profileUrl)) ?>"><?= Html::encode($displayName) ?></a></h3>
        <?php if ($member->designation || $member->company): ?>
            <p class="dbit-alumni-role-line">
                <?= Html::encode(trim(($member->designation ?: '') . ($member->designation && $member->company ? ' at ' : '') . ($member->company ?: ''))) ?>
            </p>
        <?php endif; ?>
        <ul class="dbit-alumni-meta">
            <?php if ($year): ?>
                <li><i class="fa fa-graduation-cap" aria-hidden="true"></i> Batch of <?= (int) $year ?></li>
            <?php endif; ?>
            <?php if ($course): ?>
                <li><i class="fa fa-book" aria-hidden="true"></i> <?= Html::encode($course) ?></li>
            <?php endif; ?>
            <?php if ($location !== ''): ?>
                <li><i class="fa fa-map-marker" aria-hidden="true"></i> <?= Html::encode($location) ?></li>
            <?php endif; ?>
        </ul>
        <div class="dbit-alumni-card-actions">
            <a class="dbit-btn dbit-btn-outline dbit-btn-sm" href="<?= Html::encode(\yii\helpers\Url::to($profileUrl)) ?>">View More</a>
            <?php if (!$isSelf): ?>
                <a class="dbit-btn dbit-btn-navy dbit-btn-sm" href="<?= Html::encode(\yii\helpers\Url::to(['/alumni/messages/compose', 'to' => (int) $user->id])) ?>">
                    <i class="fa fa-envelope-o" aria-hidden="true"></i> Message
                </a>
            <?php else: ?>
                <a class="dbit-btn dbit-btn-light dbit-btn-sm" href="<?= Html::encode(\yii\helpers\Url::to(['/alumni/profile/edit'])) ?>">Edit Profile</a>
            <?php endif; ?>
        </div>
    </div>
</article>
