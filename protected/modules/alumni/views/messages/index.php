<?php

use humhub\components\View;
use humhub\helpers\Html;
use humhub\modules\user\widgets\Image as UserImage;
use yii\helpers\Url;

/** @var View $this */
/** @var array $conversations */

// Provide a consistent avatar fallback for users without an uploaded image.
?>
<div class="dbit-page dbit-messages-page">
    <header class="dbit-page-head">
        <div>
            <span class="dbit-eyebrow">Private conversations</span>
            <h1>Messages</h1>
            <p>Connect directly with batchmates, mentors and fellow DBIT alumni.</p>
        </div>
        <div class="dbit-page-actions">
            <?= Html::a('<i class="fa fa-pencil" aria-hidden="true"></i> New Message', ['/alumni/messages/compose'], ['class' => 'dbit-btn dbit-btn-accent']) ?>
        </div>
    </header>

    <?php if (empty($conversations)): ?>
        <div class="dbit-card dbit-empty-state">
            <div class="dbit-empty-icon"><i class="fa fa-envelope-o" aria-hidden="true"></i></div>
            <h2>Your inbox is ready</h2>
            <p>Start a private conversation with an alumnus from the directory or your network.</p>
            <div class="dbit-empty-actions">
                <?= Html::a('<i class="fa fa-pencil" aria-hidden="true"></i> Compose a Message', ['/alumni/messages/compose'], ['class' => 'dbit-btn dbit-btn-navy']) ?>
                <?= Html::a('Explore Alumni Directory', ['/alumni/directory/index'], ['class' => 'dbit-btn dbit-btn-outline']) ?>
            </div>
        </div>
    <?php else: ?>
        <div class="dbit-card dbit-conversation-card">
            <div class="dbit-card-head">
                <h2>Recent Conversations</h2>
                <span class="dbit-count-pill"><?= count($conversations) ?></span>
            </div>
            <ul class="dbit-conversation-list">
                <?php foreach ($conversations as $item): ?>
                    <?php
                    $other = $item['user'];
                    $last = $item['lastMessage'];
                    $unread = (int) $item['unread'];
                    $otherName = $other->displayName ?: $other->username;
                    $isMine = (int) $last->sender_id === (int) Yii::$app->user->id;
                    $preview = trim(preg_replace('/\s+/', ' ', (string) $last->body));
                    ?>
                    <li class="dbit-conversation-item<?= $unread > 0 ? ' is-unread' : '' ?>">
                        <a href="<?= Html::encode(Url::to(['/alumni/messages/compose', 'to' => (int) $other->id])) ?>">
                            <span class="dbit-conversation-avatar">
                                <?= UserImage::widget([
                                    'user' => $other,
                                    'width' => 48,
                                    'link' => false,
                                    'hideOnlineStatus' => true,
                                    'imageOptions' => ['alt' => $otherName, 'loading' => 'lazy'],
                                ]) ?>
                            </span>
                            <span class="dbit-conversation-copy">
                                <span class="dbit-conversation-top">
                                    <strong><?= Html::encode($otherName) ?></strong>
                                    <time datetime="<?= Html::encode((string) $last->created_at) ?>"><?= Html::encode(Yii::$app->formatter->asRelativeTime($last->created_at)) ?></time>
                                </span>
                                <span class="dbit-conversation-preview">
                                    <?= $isMine ? '<em>You:</em> ' : '' ?><?= Html::encode(mb_strimwidth($preview, 0, 120, '…')) ?>
                                </span>
                            </span>
                            <?php if ($unread > 0): ?>
                                <span class="dbit-unread-pill" aria-label="<?= $unread ?> unread messages"><?= $unread ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
</div>
