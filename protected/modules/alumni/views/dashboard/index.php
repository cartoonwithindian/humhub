<?php

use humhub\components\View;
use humhub\helpers\Html;
use humhub\modules\alumni\assets\AlumniAsset;
use humhub\modules\alumni\models\Club;
use humhub\modules\alumni\models\ClubPosition;
use humhub\modules\alumni\models\Listing;
use humhub\modules\alumni\models\Member;
use humhub\modules\post\widgets\Form as PostForm;
use humhub\modules\stream\widgets\StreamViewer;
use humhub\modules\user\models\User;
use humhub\modules\user\widgets\Image as UserImage;
use yii\helpers\Url;

/** @var View $this */
/** @var User $user */
/** @var Member|null $member */
/** @var Club[] $ledClubs */
/** @var ClubPosition[] $committeeRoles */
/** @var bool $canAccessAdmin */
/** @var bool $canManagePlatform */
/** @var bool $canManageCore */
/** @var array<string, int> $kpis */
/** @var int $unreadMessages */
/** @var int $networkCount */
/** @var int $workCount */

$alumniAsset = AlumniAsset::register($this);
$assetBase = rtrim((string) $alumniAsset->baseUrl, '/');

$displayName = $user->displayName ?: $user->username;
$firstName = $user->profile !== null && trim((string) $user->profile->firstname) !== ''
    ? (string) $user->profile->firstname
    : $displayName;
$profileUrl = Url::to(['/alumni/profile/index', 'id' => (int) $user->id]);
$memberType = $member !== null ? $member->getTypeLabel() : 'Member';
$graduationYear = $member !== null ? $member->getGraduationYearValue() : null;
$courseName = $member !== null ? $member->getCourseName() : '';
$departmentName = $member !== null && $member->department !== null ? $member->department->name : '';
$locationLabel = $member !== null ? $member->getLocationLabel() : '';
$designationLine = $member !== null
    ? trim(($member->designation ?: '') . ($member->designation && $member->company ? ' at ' : '') . ($member->company ?: ''))
    : '';
$isVerified = $member !== null && $member->verification_status === Member::VERIFICATION_VERIFIED;
$isRejected = $member !== null && $member->verification_status === Member::VERIFICATION_REJECTED;

$completionFields = $member === null ? [] : [
    $member->member_type,
    $member->department_id,
    $member->course_id,
    $member->graduation_year_id,
    $member->current_city,
    $member->company,
    $member->skills,
    $user->profile !== null ? $user->profile->about : '',
];
$completion = 0;
if ($completionFields !== []) {
    $filled = count(array_filter($completionFields, static fn($value) => trim((string) $value) !== ''));
    $completion = (int) round(($filled / count($completionFields)) * 100);
}
$completionLabel = $completion >= 100 ? 'Profile complete' : 'Profile ' . $completion . '% complete';

$inviteUrl = Url::to(['/alumni/invite'], true);
$shareText = 'Join me on the ' . Yii::$app->name . ' to reconnect with DBIT batchmates, mentors and opportunities.';
$shareWhatsApp = 'https://wa.me/?text=' . rawurlencode($shareText . ' ' . $inviteUrl);
$shareLinkedIn = 'https://www.linkedin.com/sharing/share-offsite/?url=' . rawurlencode($inviteUrl);
$shareFacebook = 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode($inviteUrl);
$shareX = 'https://twitter.com/intent/tweet?text=' . rawurlencode($shareText) . '&url=' . rawurlencode($inviteUrl);
$shareTelegram = 'https://t.me/share/url?url=' . rawurlencode($inviteUrl) . '&text=' . rawurlencode($shareText);
$shareEmail = 'mailto:?subject=' . rawurlencode('Join the DBIT Alumni Portal')
    . '&body=' . rawurlencode($shareText . "\n\n" . $inviteUrl);

$quickLinks = [
    [
        'label' => 'Post an Update',
        'desc' => 'Share news, photos and updates with the network.',
        'icon' => 'fa-pencil-square-o',
        'url' => '#dbit-community-composer',
        'attr' => 'data-dbit-focus-composer',
    ],
    [
        'label' => 'Business Connect',
        'desc' => 'Discover alumni ventures and services.',
        'icon' => 'fa-briefcase',
        'url' => Url::to(['/alumni/business-connect']),
    ],
    [
        'label' => 'Mentorship',
        'desc' => 'Find a mentor or guide the next batch.',
        'icon' => 'fa-handshake-o',
        'url' => Url::to(['/alumni/mentorship']),
    ],
    [
        'label' => 'Events',
        'desc' => 'Reunions, meets and campus gatherings.',
        'icon' => 'fa-calendar',
        'url' => Url::to(['/alumni/events']),
    ],
];

$quickActions = [
    [
        'title' => 'Startup Owner',
        'desc' => 'Showcase your venture to alumni, students and mentors.',
        'cta' => 'Post',
        'icon_img' => 'action-startup-icon.png',
        'decor_img' => 'action-startup-decor.png',
        'modal' => [
            'type' => Listing::TYPE_BUSINESS,
            'heading' => 'List Your Startup',
            'submit' => 'Post Startup',
            'title_label' => 'Startup Name',
            'org_label' => 'Founder / Organisation',
            'org_placeholder' => 'e.g. Batch of 2015, Founder at Acme Labs',
            'desc_placeholder' => 'Describe your venture, the problem it solves and how alumni can connect or support.',
            'location_label' => 'City',
        ],
    ],
    [
        'title' => 'Job Opening',
        'desc' => 'Share a full-time role with the DBIT network.',
        'cta' => 'Post',
        'icon_img' => 'action-job-icon.png',
        'decor_img' => 'action-job-decor.png',
        'modal' => [
            'type' => Listing::TYPE_JOB,
            'heading' => 'Post a Job Opening',
            'submit' => 'Post Job',
            'title_label' => 'Job Title',
            'org_label' => 'Company / Organisation',
            'org_placeholder' => 'e.g. Acme Technologies',
            'desc_placeholder' => 'Add responsibilities, experience required, salary range and how to apply.',
            'location_label' => 'Job Location',
        ],
    ],
    [
        'title' => 'Looking for Guidance',
        'desc' => 'Ask an alumnus for advice, mentorship or referrals.',
        'cta' => 'Post',
        'icon_img' => 'action-guidance-icon.png',
        'decor_img' => 'action-guidance-decor.png',
        'modal' => [
            'type' => Listing::TYPE_MENTOR,
            'heading' => 'Ask for Guidance',
            'submit' => 'Post Request',
            'title_label' => 'What do you need help with?',
            'org_label' => 'Preferred Mentor / Expertise',
            'org_placeholder' => 'e.g. Product Management, Batch of 2012',
            'desc_placeholder' => 'Share your question, goals and the kind of guidance or referrals you are looking for.',
            'location_label' => 'Location / Mode',
        ],
    ],
    [
        'title' => 'Get Your Story Published',
        'desc' => 'Inspire the community with your DBIT journey.',
        'cta' => 'Post',
        'icon_img' => 'action-story-icon.png',
        'decor_img' => 'action-story-decor.png',
        'modal' => [
            'type' => Listing::TYPE_STORY,
            'heading' => 'Submit Your Alumni Story',
            'submit' => 'Submit Story',
            'title_label' => 'Story Title',
            'org_label' => 'Current Organisation / Batch',
            'org_placeholder' => 'e.g. Batch of 2015, Product Designer',
            'desc_placeholder' => 'Share your journey, milestones and the lessons you want to pass on.',
            'location_label' => 'Current City',
        ],
    ],
    [
        'title' => 'Memories',
        'desc' => 'Relive campus moments and share your favourite photos.',
        'cta' => 'View',
        'icon_fa' => 'fa-camera-retro',
        'decor_svg' => 'memories',
        'url' => Url::to(['/alumni/memories']),
    ],
    [
        'title' => 'Birthdays',
        'desc' => 'Celebrate batchmates with upcoming birthdays.',
        'cta' => 'View',
        'icon_fa' => 'fa-birthday-cake',
        'decor_svg' => 'birthdays',
        'url' => Url::to(['/alumni/birthdays']),
    ],
];

$kpiLabels = [
    'community_members' => 'Community Members',
    'pending_registrations' => 'Pending Registrations',
    'active_clubs' => 'Active Clubs',
    'inactive_clubs' => 'Inactive Clubs',
    'total_clubs' => 'Total Clubs',
    'committee_positions' => 'Committee Positions',
    'verified_alumni' => 'Verified Alumni',
];
?>
<div class="dbit-page dbit-dashboard-page">
    <div class="dbit-dashboard-layout">
        <aside class="dbit-dashboard-side" aria-label="Alumni profile and shortcuts">
            <section class="dbit-card dbit-profile-card" aria-labelledby="dbit-profile-name">
                <div class="dbit-profile-cover" aria-hidden="true">
                    <span class="dbit-profile-cover-mark">DBIT</span>
                </div>
                <div class="dbit-profile-body">
                    <div class="dbit-profile-avatar-wrap">
                        <?= UserImage::widget([
                            'user' => $user,
                            'width' => 92,
                            'link' => false,
                            'hideOnlineStatus' => true,
                            'htmlOptions' => ['class' => 'dbit-profile-avatar'],
                            'imageOptions' => ['alt' => $displayName],
                        ]) ?>
                    </div>
                    <h2 class="dbit-profile-name" id="dbit-profile-name"><?= Html::encode($displayName) ?></h2>
                    <p class="dbit-profile-handle">@<?= Html::encode($user->username) ?></p>
                    <?php if ($designationLine !== ''): ?>
                        <p class="dbit-profile-role"><?= Html::encode($designationLine) ?></p>
                    <?php endif; ?>

                    <div class="dbit-profile-tags">
                        <span class="dbit-chip dbit-chip-role"><?= Html::encode($memberType) ?></span>
                        <?php if ($isVerified): ?>
                            <span class="dbit-chip dbit-chip-verified"><i class="fa fa-check-circle" aria-hidden="true"></i> Verified</span>
                        <?php elseif ($isRejected): ?>
                            <span class="dbit-chip dbit-chip-danger"><i class="fa fa-times-circle" aria-hidden="true"></i> Verification rejected</span>
                        <?php else: ?>
                            <span class="dbit-chip dbit-chip-pending"><i class="fa fa-clock-o" aria-hidden="true"></i> Pending verification</span>
                        <?php endif; ?>
                    </div>

                    <ul class="dbit-profile-details">
                        <?php if ($graduationYear): ?>
                            <li><i class="fa fa-calendar-check-o" aria-hidden="true"></i><span>Batch of <?= (int) $graduationYear ?> (Graduation Year)</span></li>
                        <?php endif; ?>
                        <?php if ($courseName !== ''): ?>
                            <li><i class="fa fa-graduation-cap" aria-hidden="true"></i><span><?= Html::encode($courseName) ?></span></li>
                        <?php endif; ?>
                        <?php if ($departmentName !== ''): ?>
                            <li><i class="fa fa-building-o" aria-hidden="true"></i><span><?= Html::encode($departmentName) ?></span></li>
                        <?php endif; ?>
                        <?php if ($locationLabel !== ''): ?>
                            <li><i class="fa fa-map-marker" aria-hidden="true"></i><span><?= Html::encode($locationLabel) ?></span></li>
                        <?php endif; ?>
                        <?php if ($member === null || $completion < 100): ?>
                            <li><i class="fa fa-info-circle" aria-hidden="true"></i><span>Complete your alumni profile to unlock all community features.</span></li>
                        <?php endif; ?>
                    </ul>

                    <div class="dbit-profile-progress" aria-label="Profile strength">
                        <div class="dbit-progress-head">
                            <span>Profile Strength</span>
                            <strong><?= (int) $completion ?>%</strong>
                        </div>
                        <div class="dbit-progress-track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int) $completion ?>" aria-label="Profile strength">
                            <span style="width: <?= (int) $completion ?>%"></span>
                        </div>
                        <p class="dbit-progress-status"><?= Html::encode($completionLabel) ?></p>
                    </div>

                    <div class="dbit-profile-actions">
                        <?= Html::a('<i class="fa fa-user" aria-hidden="true"></i> View Profile', $profileUrl, ['class' => 'dbit-btn dbit-btn-accent']) ?>
                        <?= Html::a('<i class="fa fa-pencil" aria-hidden="true"></i> Edit Profile', ['/alumni/profile/edit'], ['class' => 'dbit-btn dbit-btn-outline']) ?>
                    </div>

                    <div class="dbit-profile-stats">
                        <a href="<?= Html::encode(Url::to(['/alumni/profile/network', 'id' => (int) $user->id])) ?>">
                            <strong><?= (int) $networkCount ?></strong><span>Connections</span>
                        </a>
                        <a href="<?= Html::encode(Url::to(['/alumni/messages/index'])) ?>">
                            <strong><?= (int) $unreadMessages ?></strong><span>Unread</span>
                        </a>
                        <a href="<?= Html::encode(Url::to(['/alumni/profile/index', 'id' => (int) $user->id])) ?>#work-experience">
                            <strong><?= (int) $workCount ?></strong><span>Experience</span>
                        </a>
                    </div>
                </div>
            </section>

            <section class="dbit-card dbit-quicklinks-card" aria-labelledby="dbit-quicklinks-heading">
                <div class="dbit-card-head">
                    <h2 id="dbit-quicklinks-heading">Quick Links</h2>
                </div>
                <ul class="dbit-quicklinks">
                    <?php foreach ($quickLinks as $link): ?>
                        <li>
                            <a href="<?= Html::encode($link['url']) ?>" <?= isset($link['attr']) ? $link['attr'] : '' ?>>
                                <span class="dbit-quicklink-icon"><i class="fa <?= Html::encode($link['icon']) ?>" aria-hidden="true"></i></span>
                                <span class="dbit-quicklink-copy">
                                    <strong><?= Html::encode($link['label']) ?></strong>
                                    <span class="dbit-quicklink-desc"><?= Html::encode($link['desc']) ?></span>
                                </span>
                                <i class="fa fa-angle-right dbit-quicklink-arrow" aria-hidden="true"></i>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>

            <section class="dbit-card dbit-invite-card" aria-labelledby="dbit-invite-heading">
                <div class="dbit-card-head">
                    <h2 id="dbit-invite-heading">Invite your connections to join the community</h2>
                </div>
                <p class="dbit-muted">Share your invitation link and grow the DBIT alumni network.</p>
                <div class="dbit-share-row">
                    <a class="dbit-share-btn dbit-share-facebook" href="<?= Html::encode($shareFacebook) ?>" target="_blank" rel="noopener" aria-label="Share on Facebook" title="Share on Facebook"><i class="fa fa-facebook" aria-hidden="true"></i></a>
                    <a class="dbit-share-btn dbit-share-whatsapp" href="<?= Html::encode($shareWhatsApp) ?>" target="_blank" rel="noopener" aria-label="Share on WhatsApp" title="Share on WhatsApp"><i class="fa fa-whatsapp" aria-hidden="true"></i></a>
                    <a class="dbit-share-btn dbit-share-linkedin" href="<?= Html::encode($shareLinkedIn) ?>" target="_blank" rel="noopener" aria-label="Share on LinkedIn" title="Share on LinkedIn"><i class="fa fa-linkedin" aria-hidden="true"></i></a>
                    <a class="dbit-share-btn dbit-share-x" href="<?= Html::encode($shareX) ?>" target="_blank" rel="noopener" aria-label="Share on X" title="Share on X"><span class="dbit-share-x-mark" aria-hidden="true">X</span></a>
                    <a class="dbit-share-btn dbit-share-telegram" href="<?= Html::encode($shareTelegram) ?>" target="_blank" rel="noopener" aria-label="Share on Telegram" title="Share on Telegram"><i class="fa fa-telegram" aria-hidden="true"></i></a>
                    <button type="button" class="dbit-share-btn dbit-share-instagram" data-dbit-copy="<?= Html::encode($inviteUrl) ?>" data-dbit-copy-message="Invitation link copied — paste it on Instagram." aria-label="Share on Instagram" title="Share on Instagram"><i class="fa fa-instagram" aria-hidden="true"></i></button>
                </div>
                <button type="button" class="dbit-btn dbit-btn-accent dbit-btn-block dbit-share-copy-btn" data-dbit-copy="<?= Html::encode($inviteUrl) ?>" data-dbit-copy-message="Invitation link copied to clipboard.">
                    <i class="fa fa-link" aria-hidden="true"></i> <span>Copy invitation link</span>
                </button>
            </section>
        </aside>

        <div class="dbit-dashboard-main">
            <section class="dbit-welcome-banner" aria-labelledby="dbit-welcome-heading">
                <div class="dbit-welcome-copy">
                    <span class="dbit-welcome-eyebrow">DBIT Alumni Portal</span>
                    <h1 id="dbit-welcome-heading">Welcome back, <?= Html::encode($firstName) ?></h1>
                    <p>Reconnect with batchmates, share opportunities and stay close to the DBIT community — all in one place.</p>
                    <div class="dbit-welcome-actions">
                        <?= Html::a('<i class="fa fa-address-book" aria-hidden="true"></i> Alumni Directory', ['/alumni/directory/index'], ['class' => 'dbit-btn dbit-btn-gold']) ?>
                        <?= Html::a('<i class="fa fa-comments" aria-hidden="true"></i> Messages', ['/alumni/messages/index'], ['class' => 'dbit-btn dbit-btn-ghost-light']) ?>
                    </div>
                </div>
                <div class="dbit-welcome-art" aria-hidden="true">
                    <img src="<?= Html::encode($assetBase . '/img/dbit/campus-entry-gate-crop.png') ?>" alt="" width="286" height="182">
                </div>
            </section>

            <section class="dbit-card dbit-composer-card" id="dbit-community-composer" aria-labelledby="dbit-composer-heading">
                <div class="dbit-composer-layout">
                    <div class="dbit-composer-art" aria-hidden="true">
                        <img src="<?= Html::encode($assetBase . '/img/dbit/campus-line-art-clean.png') ?>" alt="" width="270" height="145">
                    </div>
                    <div class="dbit-composer-main">
                        <div class="dbit-composer-head">
                            <div>
                                <span class="dbit-eyebrow">Share with the community</span>
                                <h2 id="dbit-composer-heading">Community Composer</h2>
                                <p class="dbit-muted mb-0">Share text, photos, videos or files with the DBIT community.</p>
                            </div>
                            <span class="dbit-live-community"><span aria-hidden="true"></span> Live Community</span>
                        </div>
                        <div class="dbit-composer-body">
                            <?= PostForm::widget(['contentContainer' => $user]) ?>
                        </div>
                        <div class="dbit-composer-toolbar" role="group" aria-label="Post actions">
                            <div class="dbit-composer-tools">
                                <button type="button" class="dbit-composer-icon-btn" data-dbit-composer-action="image" aria-label="Add image" title="Add image">
                                    <i class="fa fa-image" aria-hidden="true"></i>
                                </button>
                                <button type="button" class="dbit-composer-icon-btn" data-dbit-composer-action="file" aria-label="Attach file" title="Attach file">
                                    <i class="fa fa-paperclip" aria-hidden="true"></i>
                                </button>
                            </div>
                            <button type="button" class="dbit-btn dbit-btn-accent dbit-composer-send" data-dbit-composer-send>
                                <i class="fa fa-paper-plane" aria-hidden="true"></i> <span>Send</span>
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            <section class="dbit-quick-actions-section" aria-labelledby="dbit-quick-actions-heading">
                <div class="dbit-section-head">
                    <div>
                        <span class="dbit-eyebrow">Get involved</span>
                        <h2 id="dbit-quick-actions-heading">Alumni Quick Actions</h2>
                        <p class="dbit-section-sub">Share your journey, open doors and stay connected with the DBIT network.</p>
                    </div>
                </div>
                <div class="dbit-action-grid">
                    <?php foreach ($quickActions as $action): ?>
                        <?= $this->render('_quick-action', ['action' => $action, 'assetBase' => $assetBase]) ?>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="dbit-card dbit-activity-card" aria-labelledby="dbit-activity-heading">
                <div class="dbit-card-head dbit-activity-head">
                    <div>
                        <span class="dbit-eyebrow">Stay connected</span>
                        <h2 id="dbit-activity-heading">Community Activities</h2>
                        <p class="dbit-muted mb-0">The latest conversations and updates from DBIT alumni, students and faculty.</p>
                    </div>
                    <div class="dbit-activity-tools">
                        <span class="dbit-live-pill"><span></span> Live stream</span>
                        <?= Html::a('Open Feed <i class="fa fa-arrow-right" aria-hidden="true"></i>', ['/alumni/feed'], ['class' => 'dbit-link']) ?>
                    </div>
                </div>
                <div class="dbit-stream-wrap">
                    <?= StreamViewer::widget([
                        'options' => ['class' => 'dashboard-wall-stream dbit-stream'],
                        'streamAction' => '//dashboard/dashboard/stream',
                        'showFilters' => false,
                        'messageStreamEmpty' => '<b>The community feed is quiet right now.</b><br>Start the conversation by sharing an update above.',
                    ]) ?>
                </div>
            </section>

            <section class="dbit-digital-id-banner" aria-labelledby="dbit-digital-id-heading">
                <span class="dbit-digital-id-icon" aria-hidden="true"><i class="fa fa-id-card-o"></i></span>
                <div class="dbit-digital-id-copy">
                    <span class="dbit-eyebrow">Your alumni identity</span>
                    <h2 id="dbit-digital-id-heading">Digital Alumni Card</h2>
                    <p>Introducing DBIT Alumni Card. Claim your I-Card if not done yet.</p>
                    <div class="dbit-digital-id-meta">
                        <?php if ($isVerified): ?>
                            <span class="dbit-chip dbit-chip-verified"><i class="fa fa-check-circle" aria-hidden="true"></i> Verified Alumni</span>
                        <?php else: ?>
                            <span class="dbit-chip"><i class="fa fa-clock-o" aria-hidden="true"></i> Verification pending</span>
                        <?php endif; ?>
                        <?php if ($graduationYear): ?>
                            <span class="dbit-chip">Batch of <?= (int) $graduationYear ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <?= Html::a('<i class="fa fa-id-card-o" aria-hidden="true"></i> GET I-CARD', ['/alumni/digital-id'], ['class' => 'dbit-btn dbit-id-banner-btn']) ?>
            </section>

            <?php if ($canManagePlatform): ?>
                <section class="dbit-card dbit-admin-snapshot" aria-labelledby="dbit-admin-heading">
                    <div class="dbit-card-head">
                        <div>
                            <span class="dbit-eyebrow">Portal administration</span>
                            <h2 id="dbit-admin-heading">Platform Overview</h2>
                        </div>
                        <?php if ($canAccessAdmin): ?>
                            <?= Html::a('Open Admin Portal', ['/alumni/admin/index'], ['class' => 'dbit-btn dbit-btn-navy dbit-btn-sm']) ?>
                        <?php endif; ?>
                    </div>
                    <div class="dbit-kpi-grid">
                        <?php foreach ($kpiLabels as $key => $label): ?>
                            <div class="dbit-kpi">
                                <strong><?= (int) ($kpis[$key] ?? 0) ?></strong>
                                <span><?= Html::encode($label) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php if ($canManageCore): ?>
                        <div class="dbit-core-admin">
                            <span>Core platform tools</span>
                            <div class="dbit-core-admin-links">
                                <?= Html::a('Pending Approvals', ['/admin/approval'], ['class' => 'dbit-btn dbit-btn-outline dbit-btn-sm']) ?>
                                <?= Html::a('Users', ['/admin/user/list'], ['class' => 'dbit-btn dbit-btn-outline dbit-btn-sm']) ?>
                                <?= Html::a('Groups', ['/admin/group'], ['class' => 'dbit-btn dbit-btn-outline dbit-btn-sm']) ?>
                                <?= Html::a('Spaces', ['/admin/space'], ['class' => 'dbit-btn dbit-btn-outline dbit-btn-sm']) ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endif; ?>

            <?php if (!empty($ledClubs) || !empty($committeeRoles)): ?>
                <section class="dbit-card dbit-role-card" aria-labelledby="dbit-role-heading">
                    <div class="dbit-card-head">
                        <h2 id="dbit-role-heading">My Clubs &amp; Committee Roles</h2>
                        <?= Html::a('All Clubs', ['/alumni/club/index'], ['class' => 'dbit-link']) ?>
                    </div>
                    <ul class="dbit-role-list">
                        <?php foreach ($ledClubs as $ledClub): ?>
                            <li>
                                <i class="fa fa-users" aria-hidden="true"></i>
                                <div>
                                    <strong><?= Html::encode($ledClub->name) ?></strong>
                                    <small>Club Leader <?= $ledClub->isActive() ? '' : '· Inactive (read-only)' ?></small>
                                </div>
                                <?= Html::a('Manage', ['/alumni/club/committee', 'id' => (int) $ledClub->id], ['class' => 'dbit-btn dbit-btn-outline dbit-btn-sm']) ?>
                            </li>
                        <?php endforeach; ?>
                        <?php foreach ($committeeRoles as $role): ?>
                            <?php $roleClub = $role->club; ?>
                            <li>
                                <i class="fa fa-star-o" aria-hidden="true"></i>
                                <div>
                                    <strong><?= Html::encode(ClubPosition::labelFor($role->position) . ($roleClub !== null ? ' — ' . $roleClub->name : '')) ?></strong>
                                    <small>Committee position</small>
                                </div>
                                <?php if ($roleClub !== null): ?>
                                    <?= Html::a('View Committee', ['/alumni/club/committee', 'id' => (int) $roleClub->id], ['class' => 'dbit-btn dbit-btn-outline dbit-btn-sm']) ?>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="modal fade" id="dbitQuickModal" tabindex="-1" aria-labelledby="dbitQuickModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content dbit-modal">
            <?= Html::beginForm(['/alumni/listing/create'], 'post', ['id' => 'dbitQuickForm', 'class' => 'dbit-form']) ?>
                <input type="hidden" name="type" id="dbitQuickType" value="job">
                <input type="hidden" name="returnUrl" value="<?= Html::encode(Url::to(['/alumni/dashboard/index'])) ?>">
                <div class="modal-header">
                    <div>
                        <span class="dbit-eyebrow">Alumni Quick Action</span>
                        <h2 class="modal-title" id="dbitQuickModalLabel">Share with the community</h2>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="dbit-form-grid">
                        <div class="dbit-field dbit-field-full">
                            <label for="dbitQuickTitle" id="dbitQuickTitleLabel">Title</label>
                            <input class="dbit-input" type="text" id="dbitQuickTitle" name="Listing[title]" maxlength="190" required>
                        </div>
                        <div class="dbit-field">
                            <label for="dbitQuickOrg" id="dbitQuickOrgLabel">Organisation</label>
                            <input class="dbit-input" type="text" id="dbitQuickOrg" name="Listing[organization]" maxlength="190">
                        </div>
                        <div class="dbit-field">
                            <label for="dbitQuickLocation" id="dbitQuickLocationLabel">Location</label>
                            <input class="dbit-input" type="text" id="dbitQuickLocation" name="Listing[location]" maxlength="150">
                        </div>
                        <div class="dbit-field dbit-field-full">
                            <label for="dbitQuickDescription">Details</label>
                            <textarea class="dbit-input" id="dbitQuickDescription" name="Listing[description]" rows="5" maxlength="5000" required></textarea>
                        </div>
                        <div class="dbit-field">
                            <label for="dbitQuickEmail">Contact Email</label>
                            <input class="dbit-input" type="email" id="dbitQuickEmail" name="Listing[contact_email]" maxlength="190" placeholder="Optional">
                        </div>
                        <div class="dbit-field">
                            <label for="dbitQuickWebsite">Website</label>
                            <input class="dbit-input" type="url" id="dbitQuickWebsite" name="Listing[website]" maxlength="255" placeholder="https://">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="dbit-btn dbit-btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="dbit-btn dbit-btn-accent" id="dbitQuickSubmit">Post to Portal</button>
                </div>
            <?= Html::endForm() ?>
        </div>
    </div>
</div>
