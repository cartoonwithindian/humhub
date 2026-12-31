<?php

use humhub\components\View;
use humhub\helpers\Html;
use humhub\modules\alumni\models\Member;
use humhub\modules\user\models\User;
use humhub\modules\user\widgets\Image as UserImage;
use yii\helpers\Url;

/** @var View $this */
/** @var User $user */
/** @var Member|null $member */
$displayName = $user->displayName ?: $user->username;
$year = $member !== null ? $member->getGraduationYearValue() : null;
$course = $member !== null ? $member->getCourseName() : '';
$department = $member !== null && $member->department !== null ? (string) $member->department->name : '';
$location = $member !== null ? $member->getLocationLabel() : '';
$role = $member !== null ? $member->getTypeLabel() : 'Member';
$verified = $member !== null && $member->verification_status === Member::VERIFICATION_VERIFIED;
$idNumber = 'DBIT-' . str_pad((string) (int) $user->id, 6, '0', STR_PAD_LEFT);
?>
<div class="dbit-page dbit-digital-id-page">
    <header class="dbit-page-head dbit-no-print">
        <div>
            <span class="dbit-eyebrow">Your alumni identity</span>
            <h1>Alumni Digital ID Card</h1>
            <p>Use this card to identify yourself at DBIT alumni events, chapters and campus meets.</p>
        </div>
        <div class="dbit-page-actions">
            <?= Html::a('<i class="fa fa-pencil" aria-hidden="true"></i> Edit Profile', ['/alumni/profile/edit'], ['class' => 'dbit-btn dbit-btn-outline']) ?>
            <button type="button" class="dbit-btn dbit-btn-accent" data-dbit-print><i class="fa fa-print" aria-hidden="true"></i> Print / Save PDF</button>
        </div>
    </header>

    <div class="dbit-id-stage">
        <article class="dbit-id-card" aria-label="Alumni Digital ID Card">
            <div class="dbit-id-head">
                <span class="dbit-id-logo"><i class="fa fa-graduation-cap" aria-hidden="true"></i></span>
                <div>
                    <strong>DBIT</strong>
                    <span>Don Bosco Institute of Technology</span>
                </div>
                <em>Alumni Digital ID</em>
            </div>
            <div class="dbit-id-body">
                <div class="dbit-id-photo">
                    <?= UserImage::widget([
                        'user' => $user,
                        'width' => 112,
                        'link' => false,
                        'hideOnlineStatus' => true,
                        'imageOptions' => ['alt' => $displayName],
                    ]) ?>
                </div>
                <div class="dbit-id-info">
                    <span class="dbit-id-role"><?= Html::encode($role) ?></span>
                    <h2><?= Html::encode($displayName) ?></h2>
                    <p class="dbit-id-handle">@<?= Html::encode($user->username) ?></p>
                    <dl>
                        <?php if ($year): ?><div><dt>Batch</dt><dd><?= (int) $year ?></dd></div><?php endif; ?>
                        <?php if ($course !== ''): ?><div><dt>Course</dt><dd><?= Html::encode($course) ?></dd></div><?php endif; ?>
                        <?php if ($department !== ''): ?><div><dt>Department</dt><dd><?= Html::encode($department) ?></dd></div><?php endif; ?>
                        <?php if ($location !== ''): ?><div><dt>Location</dt><dd><?= Html::encode($location) ?></dd></div><?php endif; ?>
                    </dl>
                </div>
            </div>
            <div class="dbit-id-foot">
                <div>
                    <span>Alumni ID</span>
                    <strong><?= Html::encode($idNumber) ?></strong>
                </div>
                <div class="dbit-id-validity">
                    <?php if ($verified): ?><span class="dbit-chip dbit-chip-verified"><i class="fa fa-check-circle" aria-hidden="true"></i> Verified Alumni</span><?php else: ?><span class="dbit-chip">Pending Verification</span><?php endif; ?>
                </div>
            </div>
            <div class="dbit-id-strip" aria-hidden="true"></div>
        </article>

        <aside class="dbit-card dbit-id-notes dbit-no-print">
            <h2>About your Digital ID</h2>
            <ul class="dbit-check-list">
                <li><i class="fa fa-check" aria-hidden="true"></i> Your ID uses the details from your DBIT alumni profile.</li>
                <li><i class="fa fa-check" aria-hidden="true"></i> Keep your course, batch and city up to date.</li>
                <li><i class="fa fa-check" aria-hidden="true"></i> Print or save as PDF to carry a copy to events.</li>
                <li><i class="fa fa-lock" aria-hidden="true"></i> Private contact details are never shown on the card.</li>
            </ul>
            <?= Html::a('<i class="fa fa-user" aria-hidden="true"></i> View My Profile', ['/alumni/profile/index', 'id' => (int) $user->id], ['class' => 'dbit-btn dbit-btn-navy']) ?>
        </aside>
    </div>
</div>
