<?php

use humhub\components\View;
use humhub\helpers\Html;
use humhub\modules\alumni\models\Member;
use yii\helpers\Url;

/** @var View $this */
/** @var string $city */
/** @var Member[] $members */
/** @var int $total */
?>
<div class="dbit-page dbit-nearby-page">
    <header class="dbit-page-head">
        <div>
            <span class="dbit-eyebrow">Local alumni network</span>
            <h1>Alumni Nearby</h1>
            <?php if ($city !== ''): ?>
                <p><strong><?= (int) $total ?></strong> other alumn<?= $total === 1 ? 'us' : 'i' ?> found in and around <strong><?= Html::encode($city) ?></strong>.</p>
            <?php else: ?>
                <p>Discover alumni in your city based on your profile location.</p>
            <?php endif; ?>
        </div>
        <div class="dbit-page-actions">
            <?= Html::a('<i class="fa fa-pencil" aria-hidden="true"></i> Update My City', ['/alumni/profile/edit'], ['class' => 'dbit-btn dbit-btn-outline']) ?>
            <?= Html::a('<i class="fa fa-th-large" aria-hidden="true"></i> Full Directory', ['/alumni/directory/index'], ['class' => 'dbit-btn dbit-btn-navy']) ?>
        </div>
    </header>

    <?php if ($city === ''): ?>
        <div class="dbit-card dbit-empty-state">
            <div class="dbit-empty-icon"><i class="fa fa-map-marker" aria-hidden="true"></i></div>
            <h2>Add your current city</h2>
            <p>Add your current city in your alumni profile to see batchmates nearby.</p>
            <?= Html::a('Complete Profile', ['/alumni/profile/edit'], ['class' => 'dbit-btn dbit-btn-navy']) ?>
        </div>
    <?php elseif (empty($members)): ?>
        <div class="dbit-card dbit-empty-state">
            <div class="dbit-empty-icon"><i class="fa fa-users" aria-hidden="true"></i></div>
            <h2>No other alumni listed in <?= Html::encode($city) ?> yet</h2>
            <p>Invite batchmates from your city or explore the full alumni directory.</p>
            <div class="dbit-empty-actions">
                <?= Html::a('Invite Batchmates', ['/alumni/invite'], ['class' => 'dbit-btn dbit-btn-accent']) ?>
                <?= Html::a('Explore Directory', ['/alumni/directory/index'], ['class' => 'dbit-btn dbit-btn-outline']) ?>
            </div>
        </div>
    <?php else: ?>
        <div class="dbit-alumni-grid">
            <?php foreach ($members as $member): ?>
                <?php if ($member->user !== null): ?>
                    <?= $this->render('@alumni/views/directory/_card', ['member' => $member, 'user' => $member->user]) ?>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <?php if ($total > count($members)): ?>
            <div class="dbit-page-foot">
                <a class="dbit-btn dbit-btn-navy" href="<?= Html::encode(Url::to(['/alumni/directory/index', 'current_city' => $city])) ?>">View All <?= (int) $total ?> Alumni in <?= Html::encode($city) ?></a>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
