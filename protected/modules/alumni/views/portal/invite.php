<?php

use humhub\components\View;
use humhub\helpers\Html;
use yii\helpers\Url;

/** @var View $this */
$user = Yii::$app->user->identity;
$inviteUrl = Url::to(['/alumni/invite'], true);
$shareText = 'Join me on the DBIT Alumni Portal to reconnect with batchmates and discover opportunities from our community.';
$whatsapp = 'https://wa.me/?text=' . rawurlencode($shareText . ' ' . $inviteUrl);
$linkedin = 'https://www.linkedin.com/sharing/share-offsite/?url=' . rawurlencode($inviteUrl);
$email = 'mailto:?subject=' . rawurlencode('Join the DBIT Alumni Portal') . '&body=' . rawurlencode($shareText . "\n\n" . $inviteUrl);
$displayName = $user !== null ? ($user->displayName ?: $user->username) : '';
?>
<div class="dbit-page dbit-invite-page">
    <header class="dbit-page-head">
        <div>
            <span class="dbit-eyebrow">Grow the network</span>
            <h1>Invite Batchmates</h1>
            <p>Help your DBIT friends reconnect with campus, batchmates and new opportunities.</p>
        </div>
    </header>

    <div class="dbit-invite-layout">
        <section class="dbit-card dbit-invite-panel">
            <span class="dbit-invite-badge"><i class="fa fa-user-plus" aria-hidden="true"></i></span>
            <h2>Share your invitation link</h2>
            <p>Anyone with a DBIT connection can register and join the community. Copy the link and send it to your batchmates.</p>
            <div class="dbit-copy-field">
                <label class="visually-hidden" for="invite-link">Invitation link</label>
                <input id="invite-link" type="text" value="<?= Html::encode($inviteUrl) ?>" readonly>
                <button type="button" class="dbit-btn dbit-btn-navy" data-dbit-copy="<?= Html::encode($inviteUrl) ?>"><i class="fa fa-copy" aria-hidden="true"></i> <span>Copy Link</span></button>
            </div>
            <div class="dbit-invite-share-row">
                <a class="dbit-btn dbit-btn-outline" href="<?= Html::encode($whatsapp) ?>" target="_blank" rel="noopener"><i class="fa fa-whatsapp" aria-hidden="true"></i> WhatsApp</a>
                <a class="dbit-btn dbit-btn-outline" href="<?= Html::encode($linkedin) ?>" target="_blank" rel="noopener"><i class="fa fa-linkedin" aria-hidden="true"></i> LinkedIn</a>
                <a class="dbit-btn dbit-btn-outline" href="<?= Html::encode($email) ?>"><i class="fa fa-envelope-o" aria-hidden="true"></i> Email</a>
            </div>
        </section>

        <aside class="dbit-card dbit-invite-ideas">
            <h2>Who should you invite?</h2>
            <ul class="dbit-check-list">
                <li><i class="fa fa-check" aria-hidden="true"></i> Your DBIT batchmates and classmates</li>
                <li><i class="fa fa-check" aria-hidden="true"></i> Seniors and juniors from your department</li>
                <li><i class="fa fa-check" aria-hidden="true"></i> Alumni clubs, committees and event groups</li>
                <li><i class="fa fa-check" aria-hidden="true"></i> Faculty and friends of the DBIT community</li>
            </ul>
            <?php if ($displayName !== ''): ?>
                <p class="dbit-invite-sender">Inviting as <strong><?= Html::encode($displayName) ?></strong></p>
            <?php endif; ?>
        </aside>
    </div>
</div>
