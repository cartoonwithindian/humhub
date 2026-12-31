<?php

use humhub\components\View;
use humhub\helpers\Html;
use humhub\modules\alumni\models\Member;
use humhub\modules\user\models\User;
use yii\data\Pagination;
use yii\helpers\Url;

/** @var View $this */
/** @var User $owner */
/** @var User[] $members */
/** @var Pagination $pagination */

$ownerName = $owner->displayName ?: $owner->username;
$pageCount = $pagination->getPageCount();
$currentPage = $pagination->getPage();
$total = (int) $pagination->totalCount;
?>
<div class="dbit-page dbit-network-page">
    <header class="dbit-page-head">
        <div>
            <span class="dbit-eyebrow">Alumni connections</span>
            <h1><?= Html::encode($ownerName) ?>'s Network</h1>
            <p><strong><?= $total ?></strong> connected alumn<?= $total === 1 ? 'us' : 'i' ?>.</p>
        </div>
        <div class="dbit-page-actions">
            <?= Html::a('<i class="fa fa-arrow-left" aria-hidden="true"></i> Back to Profile', ['/alumni/profile/index', 'id' => (int) $owner->id], ['class' => 'dbit-btn dbit-btn-outline']) ?>
        </div>
    </header>

    <?php if (empty($members)): ?>
        <div class="dbit-card dbit-empty-state">
            <div class="dbit-empty-icon"><i class="fa fa-users" aria-hidden="true"></i></div>
            <h2>No alumni connections yet</h2>
            <p>Connections appear here once alumni add each other to their network.</p>
            <a class="dbit-btn dbit-btn-navy" href="<?= Html::encode(Url::to(['/alumni/directory/index'])) ?>">Explore Alumni Directory</a>
        </div>
    <?php else: ?>
        <div class="dbit-alumni-grid dbit-alumni-grid-network">
            <?php foreach ($members as $memberUser): ?>
                <?php
                $member = Member::find()->where(['user_id' => (int) $memberUser->id])->with(['user.profile', 'course', 'graduationYear'])->one();
                if ($member === null) {
                    $member = new Member([
                        'user_id' => (int) $memberUser->id,
                        'member_type' => Member::TYPE_STUDENT,
                        'verification_status' => Member::VERIFICATION_UNVERIFIED,
                    ]);
                    $member->populateRelation('user', $memberUser);
                }
                ?>
                <?= $this->render('@alumni/views/directory/_card', ['member' => $member, 'user' => $memberUser]) ?>
            <?php endforeach; ?>
        </div>
        <?php if ($pageCount > 1): ?>
            <nav class="dbit-pagination-wrap" aria-label="Network pagination">
                <ul class="dbit-pagination">
                    <li class="<?= $currentPage <= 0 ? 'disabled' : '' ?>">
                        <a href="<?= $currentPage > 0 ? Html::encode($pagination->createUrl($currentPage - 1)) : '#' ?>">Previous</a>
                    </li>
                    <?php for ($page = max(0, $currentPage - 2); $page < min($pageCount, $currentPage + 3); $page++): ?>
                        <li class="<?= $page === $currentPage ? 'active' : '' ?>">
                            <a href="<?= Html::encode($pagination->createUrl($page)) ?>"><?= $page + 1 ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="<?= $currentPage >= $pageCount - 1 ? 'disabled' : '' ?>">
                        <a href="<?= $currentPage < $pageCount - 1 ? Html::encode($pagination->createUrl($currentPage + 1)) : '#' ?>">Next</a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>
