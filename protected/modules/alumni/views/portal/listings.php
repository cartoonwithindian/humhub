<?php

use humhub\components\View;
use humhub\helpers\Html;
use humhub\modules\alumni\models\Listing;
use humhub\modules\user\widgets\Image as UserImage;
use yii\helpers\Url;

/** @var View $this */
/** @var string $type */
/** @var string $pageTitle */
/** @var string $intro */
/** @var Listing[] $listings */
/** @var \yii\data\Pagination $pagination */
/** @var string $returnUrl */

$user = Yii::$app->user;
$isGuest = $user->isGuest;
$currentUserId = (int) $user->id;
$placeholders = [
    Listing::TYPE_BUSINESS => ['Business / Startup Name', 'e.g. FinTech, SaaS, Education', 'Describe your venture'],
    Listing::TYPE_MENTOR => ['Area of Guidance', 'e.g. Career switch, Product management', 'What guidance are you seeking or offering?'],
    Listing::TYPE_JOB => ['Job Title', 'e.g. Acme Technologies', 'Describe the role and how to apply'],
    Listing::TYPE_INTERNSHIP => ['Internship Role', 'e.g. Acme Technologies', 'Describe the internship and eligibility'],
    Listing::TYPE_STORY => ['Story Title', 'e.g. Batch of 2015, Product Designer', 'Share your journey and lessons'],
    Listing::TYPE_MEMORY => ['Memory Title', 'e.g. Fest 2014, Hostel evenings', 'Tell us about the moment'],
    Listing::TYPE_CONTRIBUTION => ['How You Can Contribute', 'e.g. Guest lecture, Mentoring', 'Share details of your offer'],
    Listing::TYPE_COUCH => ['Hosting Offer / Travel Plan', 'e.g. Bengaluru, Mumbai', 'Share what you can offer or need'],
    Listing::TYPE_EVENT => ['Event Name', 'e.g. Alumni Meet 2027', 'Describe the event, agenda and who should attend'],
];
$ph = $placeholders[$type] ?? ['Title', 'Organisation / Batch', 'Details'];
$typeIcon = [
    Listing::TYPE_BUSINESS => 'fa-rocket',
    Listing::TYPE_MENTOR => 'fa-handshake-o',
    Listing::TYPE_JOB => 'fa-briefcase',
    Listing::TYPE_INTERNSHIP => 'fa-graduation-cap',
    Listing::TYPE_STORY => 'fa-newspaper-o',
    Listing::TYPE_MEMORY => 'fa-camera-retro',
    Listing::TYPE_CONTRIBUTION => 'fa-heart',
    Listing::TYPE_COUCH => 'fa-home',
    Listing::TYPE_EVENT => 'fa-calendar',
][$type] ?? 'fa-bullhorn';
$canModerate = !$isGuest && ($user->identity->isSystemAdmin() || $user->can(\humhub\modules\alumni\permissions\ManagePlatform::class));
?>
<div class="dbit-page dbit-listing-page">
    <header class="dbit-page-head dbit-listing-head">
        <div>
            <span class="dbit-eyebrow">DBIT Alumni Network</span>
            <h1><?= Html::encode($pageTitle) ?></h1>
            <p><?= Html::encode($intro) ?></p>
        </div>
        <div class="dbit-page-actions">
            <?= Html::a('<i class="fa fa-th-large" aria-hidden="true"></i> Explore All Services', ['/alumni/dashboard/index'], ['class' => 'dbit-btn dbit-btn-outline']) ?>
        </div>
    </header>

    <?php if ($isGuest): ?>
        <div class="dbit-card dbit-guest-banner">
            <div>
                <span class="dbit-eyebrow">Members only</span>
                <h2>Sign in to post and connect</h2>
                <p>You can browse community posts. Sign in to publish your own and contact alumni.</p>
            </div>
            <?= Html::a('<i class="fa fa-sign-in" aria-hidden="true"></i> Sign In', ['/user/auth/login'], ['class' => 'dbit-btn dbit-btn-navy']) ?>
        </div>
    <?php else: ?>
        <details class="dbit-card dbit-post-card" <?= empty($listings) ? 'open' : '' ?>>
            <summary>
                <span class="dbit-post-summary-icon"><i class="fa <?= Html::encode($typeIcon) ?>" aria-hidden="true"></i></span>
                <span>
                    <strong>Post to <?= Html::encode($pageTitle) ?></strong>
                    <small>Share with the DBIT alumni community in a few seconds.</small>
                </span>
                <span class="dbit-post-summary-cta">Create Post <i class="fa fa-angle-down" aria-hidden="true"></i></span>
            </summary>
            <div class="dbit-post-form-wrap">
                <?= Html::beginForm(['/alumni/listing/create'], 'post', ['class' => 'dbit-form']) ?>
                    <input type="hidden" name="type" value="<?= Html::encode($type) ?>">
                    <input type="hidden" name="returnUrl" value="<?= Html::encode($returnUrl) ?>">
                    <div class="dbit-form-grid">
                        <div class="dbit-field">
                            <label for="listing-title"><?= Html::encode($ph[0]) ?> <span aria-hidden="true">*</span></label>
                            <input class="dbit-input" id="listing-title" type="text" name="Listing[title]" maxlength="190" required>
                        </div>
                        <div class="dbit-field">
                            <label for="listing-org">Organisation / Batch</label>
                            <input class="dbit-input" id="listing-org" type="text" name="Listing[organization]" maxlength="190" placeholder="<?= Html::encode($ph[1]) ?>">
                        </div>
                        <div class="dbit-field">
                            <label for="listing-location">Location</label>
                            <input class="dbit-input" id="listing-location" type="text" name="Listing[location]" maxlength="150" placeholder="City / Mode">
                        </div>
                        <?php if ($type === Listing::TYPE_EVENT): ?>
                            <div class="dbit-field">
                                <label for="listing-date">Event Date</label>
                                <input class="dbit-input" id="listing-date" type="date" name="Listing[event_date]">
                            </div>
                        <?php endif; ?>
                        <div class="dbit-field dbit-field-full">
                            <label for="listing-description">Details <span aria-hidden="true">*</span></label>
                            <textarea class="dbit-input" id="listing-description" name="Listing[description]" rows="4" maxlength="5000" placeholder="<?= Html::encode($ph[2]) ?>" required></textarea>
                        </div>
                        <div class="dbit-field">
                            <label for="listing-email">Contact Email</label>
                            <input class="dbit-input" id="listing-email" type="email" name="Listing[contact_email]" maxlength="190" placeholder="Optional">
                        </div>
                        <div class="dbit-field">
                            <label for="listing-website">Website / Link</label>
                            <input class="dbit-input" id="listing-website" type="url" name="Listing[website]" maxlength="255" placeholder="https://">
                        </div>
                    </div>
                    <div class="dbit-form-actions">
                        <button type="submit" class="dbit-btn dbit-btn-accent"><i class="fa fa-paper-plane" aria-hidden="true"></i> Publish Post</button>
                    </div>
                <?= Html::endForm() ?>
            </div>
        </details>
    <?php endif; ?>

    <?php if (empty($listings)): ?>
        <div class="dbit-card dbit-empty-state">
            <div class="dbit-empty-icon"><i class="fa <?= Html::encode($typeIcon) ?>" aria-hidden="true"></i></div>
            <h2>No <?= Html::encode(strtolower($pageTitle)) ?> posts yet</h2>
            <p>Be the first from the DBIT network to share here. New posts from alumni will appear in this space.</p>
            <?php if (!$isGuest): ?>
                <a class="dbit-btn dbit-btn-navy" href="#listing-title" data-dbit-open-details><i class="fa fa-plus" aria-hidden="true"></i> Create the First Post</a>
            <?php else: ?>
                <?= Html::a('Sign In to Post', ['/user/auth/login'], ['class' => 'dbit-btn dbit-btn-navy']) ?>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="dbit-listing-grid">
            <?php foreach ($listings as $listing): ?>
                <?php
                $author = $listing->user;
                if ($author === null) {
                    continue;
                }
                $authorName = $author->displayName ?: $author->username;
                $authorProfile = Url::to(['/alumni/profile/index', 'id' => (int) $author->id]);
                $canDelete = !$isGuest && ((int) $listing->user_id === $currentUserId || $canModerate);
                ?>
                <article class="dbit-card dbit-listing-card">
                    <div class="dbit-listing-top">
                        <span class="dbit-listing-type"><i class="fa <?= Html::encode($typeIcon) ?>" aria-hidden="true"></i> <?= Html::encode(Listing::typeLabel((string) $listing->type)) ?></span>
                        <time datetime="<?= Html::encode((string) $listing->created_at) ?>"><?= Html::encode(Yii::$app->formatter->asRelativeTime($listing->created_at)) ?></time>
                    </div>
                    <h2><?= Html::encode($listing->title) ?></h2>
                    <?php if ($listing->organization || $listing->location): ?>
                        <p class="dbit-listing-org">
                            <?php if ($listing->organization): ?><span><i class="fa fa-building-o" aria-hidden="true"></i> <?= Html::encode($listing->organization) ?></span><?php endif; ?>
                            <?php if ($listing->location): ?><span><i class="fa fa-map-marker" aria-hidden="true"></i> <?= Html::encode($listing->location) ?></span><?php endif; ?>
                        </p>
                    <?php endif; ?>
                    <?php if ($listing->event_date): ?>
                        <p class="dbit-listing-date"><i class="fa fa-calendar-check-o" aria-hidden="true"></i> <?= Html::encode(Yii::$app->formatter->asDate($listing->event_date, 'long')) ?></p>
                    <?php endif; ?>
                    <p class="dbit-listing-desc"><?= nl2br(Html::encode($listing->description)) ?></p>
                    <div class="dbit-listing-author">
                        <?= UserImage::widget([
                            'user' => $author,
                            'width' => 36,
                            'link' => $authorProfile,
                            'hideOnlineStatus' => true,
                        ]) ?>
                        <div>
                            <a href="<?= Html::encode($authorProfile) ?>"><?= Html::encode($authorName) ?></a>
                            <small>DBIT Alumni Community</small>
                        </div>
                    </div>
                    <div class="dbit-listing-actions">
                        <?php if ($listing->contact_email): ?>
                            <a class="dbit-btn dbit-btn-navy dbit-btn-sm" href="mailto:<?= Html::encode($listing->contact_email) ?>"><i class="fa fa-envelope-o" aria-hidden="true"></i> Contact</a>
                        <?php endif; ?>
                        <?php if ($listing->website): ?>
                            <a class="dbit-btn dbit-btn-outline dbit-btn-sm" href="<?= Html::encode($listing->website) ?>" target="_blank" rel="noopener nofollow"><i class="fa fa-external-link" aria-hidden="true"></i> Visit</a>
                        <?php endif; ?>
                        <?php if ($canDelete): ?>
                            <?= Html::beginForm(['/alumni/listing/delete', 'id' => (int) $listing->id], 'post', ['class' => 'dbit-inline-form', 'data-dbit-confirm' => 'Remove this post permanently?']) ?>
                                <input type="hidden" name="returnUrl" value="<?= Html::encode($returnUrl) ?>">
                                <button type="submit" class="dbit-icon-btn dbit-icon-btn-danger" aria-label="Delete post"><i class="fa fa-trash" aria-hidden="true"></i></button>
                            <?= Html::endForm() ?>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <?php $pageCount = $pagination->getPageCount(); $currentPage = $pagination->getPage(); ?>
        <?php if ($pageCount > 1): ?>
            <nav class="dbit-pagination-wrap" aria-label="Posts pagination">
                <ul class="dbit-pagination">
                    <li class="<?= $currentPage <= 0 ? 'disabled' : '' ?>"><a href="<?= $currentPage > 0 ? Html::encode($pagination->createUrl($currentPage - 1)) : '#' ?>">Previous</a></li>
                    <?php for ($page = max(0, $currentPage - 2); $page < min($pageCount, $currentPage + 3); $page++): ?>
                        <li class="<?= $page === $currentPage ? 'active' : '' ?>"><a href="<?= Html::encode($pagination->createUrl($page)) ?>"><?= $page + 1 ?></a></li>
                    <?php endfor; ?>
                    <li class="<?= $currentPage >= $pageCount - 1 ? 'disabled' : '' ?>"><a href="<?= $currentPage < $pageCount - 1 ? Html::encode($pagination->createUrl($currentPage + 1)) : '#' ?>">Next</a></li>
                </ul>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>
