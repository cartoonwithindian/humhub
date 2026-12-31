<?php

use humhub\components\View;
use humhub\helpers\Html;
use humhub\modules\user\widgets\Image as UserImage;
use yii\helpers\Url;

/** @var View $this */
/** @var \humhub\modules\user\models\User|null $recipient */
/** @var \humhub\modules\alumni\models\Message[] $messages */
/** @var \humhub\modules\user\models\User[] $suggestions */
?>
<div class="dbit-page dbit-messages-page">
    <header class="dbit-page-head">
        <div>
            <span class="dbit-eyebrow">Private conversations</span>
            <h1><?= $recipient ? 'Conversation' : 'New Message' ?></h1>
            <p><?= $recipient ? 'Your private conversation with ' . Html::encode($recipient->displayName ?: $recipient->username) . '.' : 'Choose a DBIT alumnus to start a private conversation.' ?></p>
        </div>
        <div class="dbit-page-actions">
            <?= Html::a('<i class="fa fa-arrow-left" aria-hidden="true"></i> All Messages', ['/alumni/messages/index'], ['class' => 'dbit-btn dbit-btn-outline']) ?>
        </div>
    </header>

    <div class="dbit-messages-layout">
        <aside class="dbit-card dbit-messages-side">
            <?php if ($recipient): ?>
                <?php $recipientName = $recipient->displayName ?: $recipient->username; ?>
                <div class="dbit-message-person">
                    <?= UserImage::widget([
                        'user' => $recipient,
                        'width' => 72,
                        'link' => false,
                        'hideOnlineStatus' => true,
                        'imageOptions' => ['alt' => $recipientName],
                    ]) ?>
                    <h2><?= Html::encode($recipientName) ?></h2>
                    <p>@<?= Html::encode($recipient->username) ?></p>
                    <div class="dbit-message-person-actions">
                        <?= Html::a('<i class="fa fa-user" aria-hidden="true"></i> View Profile', ['/alumni/profile/index', 'id' => (int) $recipient->id], ['class' => 'dbit-btn dbit-btn-outline dbit-btn-sm dbit-btn-block']) ?>
                        <a class="dbit-btn dbit-btn-light dbit-btn-sm dbit-btn-block" href="<?= Html::encode(Url::to(['/alumni/messages/compose'])) ?>">Message Someone Else</a>
                    </div>
                </div>
            <?php else: ?>
                <div class="dbit-card-head">
                    <h2>Suggested Alumni</h2>
                </div>
                <?php if (empty($suggestions)): ?>
                    <p class="dbit-empty-inline">No other enabled members are available yet.</p>
                <?php else: ?>
                    <ul class="dbit-suggestion-list">
                        <?php foreach ($suggestions as $suggestion): ?>
                            <?php $suggestionName = $suggestion->displayName ?: $suggestion->username; ?>
                            <li>
                                <a href="<?= Html::encode(Url::to(['/alumni/messages/compose', 'to' => (int) $suggestion->id])) ?>">
                                    <?= UserImage::widget([
                                        'user' => $suggestion,
                                        'width' => 40,
                                        'link' => false,
                                        'hideOnlineStatus' => true,
                                        'imageOptions' => ['alt' => $suggestionName, 'loading' => 'lazy'],
                                    ]) ?>
                                    <span>
                                        <strong><?= Html::encode($suggestionName) ?></strong>
                                        <small>@<?= Html::encode($suggestion->username) ?></small>
                                    </span>
                                    <i class="fa fa-angle-right" aria-hidden="true"></i>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            <?php endif; ?>
        </aside>

        <section class="dbit-card dbit-conversation-panel">
            <?php if (!$recipient): ?>
                <div class="dbit-empty-state dbit-empty-compact">
                    <div class="dbit-empty-icon"><i class="fa fa-comments-o" aria-hidden="true"></i></div>
                    <h2>Select a recipient</h2>
                    <p>Pick an alumnus from the list to open a private conversation, or find someone in the alumni directory.</p>
                    <?= Html::a('<i class="fa fa-users" aria-hidden="true"></i> Search Alumni Directory', ['/alumni/directory/index'], ['class' => 'dbit-btn dbit-btn-navy']) ?>
                </div>
            <?php else: ?>
                <div class="dbit-chat-head">
                    <div>
                        <strong>Conversation with <?= Html::encode($recipient->displayName ?: $recipient->username) ?></strong>
                        <small>Messages are private between you and this alumnus.</small>
                    </div>
                    <i class="fa fa-lock" aria-hidden="true" title="Private conversation"></i>
                </div>
                <div class="dbit-chat-body" aria-live="polite">
                    <?php if (empty($messages)): ?>
                        <div class="dbit-chat-empty">
                            <i class="fa fa-paper-plane-o" aria-hidden="true"></i>
                            <p>No messages yet. Say hello and start the conversation.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($messages as $message): ?>
                            <?php $mine = (int) $message->sender_id === (int) Yii::$app->user->id; ?>
                            <div class="dbit-chat-row<?= $mine ? ' is-mine' : '' ?>">
                                <div class="dbit-chat-bubble">
                                    <p><?= nl2br(Html::encode($message->body)) ?></p>
                                    <time datetime="<?= Html::encode((string) $message->created_at) ?>"><?= Html::encode(Yii::$app->formatter->asDatetime($message->created_at, 'short')) ?></time>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <?= Html::beginForm(['/alumni/messages/send'], 'post', ['class' => 'dbit-chat-composer']) ?>
                    <input type="hidden" name="recipient_id" value="<?= (int) $recipient->id ?>">
                    <label class="visually-hidden" for="message-body">Write a message</label>
                    <textarea id="message-body" name="body" class="dbit-input" rows="3" maxlength="5000" required placeholder="Write your message..."></textarea>
                    <button type="submit" class="dbit-btn dbit-btn-accent"><i class="fa fa-paper-plane" aria-hidden="true"></i> Send Message</button>
                <?= Html::endForm() ?>
            <?php endif; ?>
        </section>
    </div>
</div>
