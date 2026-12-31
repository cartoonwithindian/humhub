<?php

use humhub\components\View;
use humhub\helpers\Html;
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

$displayName = $user->displayName ?: $user->username;
$profileUrl = Url::to(['/alumni/profile/index', 'id' => (int) $user->id]);
$memberType = $member !== null ? $member->getTypeLabel() : 'Member';
$graduationYear = $member !== null ? $member->getGraduationYearValue() : null;
$courseName = $member !== null ? $member->getCourseName() : '';
$departmentName = $member !== null && $member->department !== null ? $member->department->name : '';
$locationLabel = $member !== null ? $member->getLocationLabel() : '';
$designationLine = $member !== null
    ? trim(($member->designation ?: '') . ($member->designation && $member->company ? ' at ' : '') . ($member->company ?: ''))
    : '';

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

$inviteUrl = Url::to(['/alumni/invite'], true);
$shareText = 'Join me on the ' . Yii::$app->name . ' to reconnect with DBIT batchmates, mentors and opportunities.';
$shareWhatsApp = 'https://wa.me/?text=' . rawurlencode($shareText . ' ' . $inviteUrl);
$shareLinkedIn = 'https://www.linkedin.com/sharing/share-offsite/?url=' . rawurlencode($inviteUrl);
$shareEmail = 'mailto:?subject=' . rawurlencode('Join the DBIT Alumni Portal')
    . '&body=' . rawurlencode($shareText . "\n\n" . $inviteUrl);

$quickLinks = [
    ['label' => 'Post an Update', 'desc' => 'Share news with the community', 'icon' => 'fa-pencil-square-o', 'url' => '#dbit-community-composer', 'attr' => 'data-dbit-focus-composer'],
    ['label' => 'Business Connect', 'desc' => 'Discover alumni ventures', 'icon' => 'fa-briefcase', 'url' => Url::to(['/alumni/business-connect'])],
    ['label' => 'Mentorship', 'desc' => 'Guide or seek guidance', 'icon' => 'fa-handshake-o', 'url' => Url::to(['/alumni/mentorship'])],
    ['label' => 'Events', 'desc' => 'Reunions and campus meets', 'icon' => 'fa-calendar', 'url' => Url::to(['/alumni/events'])],
    ['label' => 'Jobs & Internships', 'desc' => 'Opportunities from alumni', 'icon' => 'fa-briefcase', 'url' => Url::to(['/alumni/jobs'])],
    ['label' => 'Fund Raising / Contributions', 'desc' => 'Give back to DBIT', 'icon' => 'fa-heart', 'url' => Url::to(['/alumni/contribute'])],
];

$quickActions = [
    [
        'label' => 'Startup Owner',
        'desc' => 'Showcase your venture to alumni, students and mentors.',
        'icon' => 'fa-rocket',
        'type' => Listing::TYPE_BUSINESS,
        'heading' => 'Share Your Startup or Business',
        'submit' => 'Publish Venture',
        'title_label' => 'Startup / Business Name',
        'org_label' => 'Industry / Sector',
        'org_placeholder' => 'e.g. FinTech, SaaS, Education',
        'desc_placeholder' => 'Describe what you do, who you serve and how the DBIT community can connect with you.',
        'location_label' => 'City / Location',
    ],
    [
        'label' => 'Job Opening',
        'desc' => 'Share a full-time role with the DBIT network.',
        'icon' => 'fa-briefcase',
        'type' => Listing::TYPE_JOB,
        'heading' => 'Post a Job Opening',
        'submit' => 'Post Job',
        'title_label' => 'Job Title',
        'org_label' => 'Company / Organisation',
        'org_placeholder' => 'e.g. Acme Technologies',
        'desc_placeholder' => 'Add responsibilities, experience required, salary range and how to apply.',
        'location_label' => 'Job Location',
    ],
    [
        'label' => 'Looking for Guidance',
        'desc' => 'Ask an alumnus for advice, mentorship or referrals.',
        'icon' => 'fa-compass',
        'type' => Listing::TYPE_MENTOR,
        'heading' => 'Request Guidance or Offer Mentorship',
        'submit' => 'Post Request',
        'title_label' => 'Area You Need Help With',
        'org_label' => 'Focus Area / Domain',
        'org_placeholder' => 'e.g. Career switch, Product management',
        'desc_placeholder' => 'Tell alumni what kind of guidance you are looking for and how they can help.',
        'location_label' => 'Preferred Mode / Location',
    ],
    [
        'label' => 'Get Your Story Published',
        'desc' => 'Inspire the community with your DBIT journey.',
        'icon' => 'fa-newspaper-o',
        'type' => Listing::TYPE_STORY,
        'heading' => 'Submit Your Alumni Story',
        'submit' => 'Submit Story',
        'title_label' => 'Story Title',
        'org_label' => 'Current Organisation / Batch',
        'org_placeholder' => 'e.g. Batch of 2015, Product Designer',
        'desc_placeholder' => 'Share your journey, milestones and the lessons you want to pass on.',
        'location_label' => 'Current City',
    ],
    [
        'label' => 'Memories',
        'desc' => 'Revisit a favourite moment from campus life.',
        'icon' => 'fa-camera-retro',
        'type' => Listing::TYPE_MEMORY,
        'heading' => 'Share a DBIT Memory',
        'submit' => 'Post Memory',
        'title_label' => 'Memory Title',
        'org_label' => 'Campus / Era',
        'org_placeholder' => 'e.g. Fest 2014, Hostel evenings',
        'desc_placeholder' => 'Tell us about the people, places and moments that made DBIT special.',
        'location_label' => 'Location / Year',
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
            <section class="dbit-card dbit-profile-card">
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
                    <h1 class="dbit-profile-name"><?= Html::encode($displayName) ?></h1>
                    <p class="dbit-profile-handle">@<?= Html::encode($user->username) ?></p>
                    <?php if ($designationLine !== ''): ?>
                        <p class="dbit-profile-role"><?= Html::encode($designationLine) ?></p>
                    <?php endif; ?>
                    <div class="dbit-profile-tags">
                        <span class="dbit-chip dbit-chip-navy"><?= Html::encode($memberType) ?></span>
                        <?php if ($member !== null && $member->verification_status === Member::VERIFICATION_VERIFIED): ?>
                            <span class="dbit-chip dbit-chip-verified"><i class="fa fa-check-circle" aria-hidden="true"></i> Verified</span>
                        <?php endif; ?>
                        <?php if ($graduationYear): ?>
                            <span class="dbit-chip">Batch of <?= (int) $graduationYear ?></span>
                        <?php endif; ?>
                    </div>

                    <ul class="dbit-profile-details">
                        <?php if ($courseName !== ''): ?>
                            <li><i class="fa fa-graduation-cap" aria-hidden="true"></i><span><?= Html::encode($courseName) ?></span></li>
                        <?php endif; ?>
                        <?php if ($departmentName !== ''): ?>
                            <li><i class="fa fa-building-o" aria-hidden="true"></i><span><?= Html::encode($departmentName) ?></span></li>
                        <?php endif; ?>
                        <?php if ($locationLabel !== ''): ?>
                            <li><i class="fa fa-map-marker" aria-hidden="true"></i><span><?= Html::encode($locationLabel) ?></span></li>
                        <?php endif; ?>
                        <?php if ($member === null || $completion === 0): ?>
                            <li><i class="fa fa-info-circle" aria-hidden="true"></i><span>Complete your alumni profile to appear in the directory.</span></li>
                        <?php endif; ?>
                    </ul>

                    <div class="dbit-profile-progress" aria-label="Profile completion">
                        <div class="dbit-progress-head">
                            <span>Profile strength</span>
                            <strong><?= (int) $completion ?>%</strong>
                        </div>
                        <div class="dbit-progress-track"><span style="width: <?= (int) $completion ?>%"></span></div>
                    </div>

                    <div class="dbit-profile-actions">
                        <?= Html::a('<i class="fa fa-user" aria-hidden="true"></i> View Profile', $profileUrl, ['class' => 'dbit-btn dbit-btn-navy']) ?>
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

            <section class="dbit-card dbit-quicklinks-card">
                <div class="dbit-card-head">
                    <h2>Quick Links</h2>
                </div>
                <ul class="dbit-quicklinks">
                    <?php foreach ($quickLinks as $link): ?>
                        <li>
                            <a href="<?= Html::encode($link['url']) ?>" <?= isset($link['attr']) ? $link['attr'] : '' ?>>
                                <span class="dbit-quicklink-icon"><i class="fa <?= Html::encode($link['icon']) ?>" aria-hidden="true"></i></span>
                                <span class="dbit-quicklink-copy">
                                    <strong><?= Html::encode($link['label']) ?></strong>
                                    <small><?= Html::encode($link['desc']) ?></small>
                                </span>
                                <i class="fa fa-angle-right dbit-quicklink-arrow" aria-hidden="true"></i>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>

            <section class="dbit-card dbit-invite-card">
                <div class="dbit-card-head">
                    <h2>Invite Connections</h2>
                </div>
                <p class="dbit-muted">Bring your batchmates into the DBIT network.</p>
                <div class="dbit-share-row">
                    <a class="dbit-share-btn dbit-share-whatsapp" href="<?= Html::encode($shareWhatsApp) ?>" target="_blank" rel="noopener" aria-label="Share on WhatsApp"><i class="fa fa-whatsapp" aria-hidden="true"></i></a>
                    <a class="dbit-share-btn dbit-share-linkedin" href="<?= Html::encode($shareLinkedIn) ?>" target="_blank" rel="noopener" aria-label="Share on LinkedIn"><i class="fa fa-linkedin" aria-hidden="true"></i></a>
                    <a class="dbit-share-btn dbit-share-email" href="<?= Html::encode($shareEmail) ?>" aria-label="Share by email"><i class="fa fa-envelope" aria-hidden="true"></i></a>
                    <button type="button" class="dbit-share-btn dbit-share-copy" data-dbit-copy="<?= Html::encode($inviteUrl) ?>" aria-label="Copy invite link"><i class="fa fa-link" aria-hidden="true"></i></button>
                </div>
                <div class="dbit-invite-actions">
                    <?= Html::a('<i class="fa fa-user-plus" aria-hidden="true"></i> Invite Alumni', ['/alumni/invite'], ['class' => 'dbit-btn dbit-btn-accent dbit-btn-block']) ?>
                    <button type="button" class="dbit-btn dbit-btn-outline dbit-btn-block" data-dbit-copy="<?= Html::encode($inviteUrl) ?>">
                        <i class="fa fa-copy" aria-hidden="true"></i> Copy Invite Link
                    </button>
                </div>
            </section>
        </aside>

        <div class="dbit-dashboard-main">
            <header class="dbit-welcome">
                <div>
                    <span class="dbit-eyebrow">DBIT Alumni Portal</span>
                    <h2>Welcome back, <?= Html::encode($user->profile !== null && $user->profile->firstname ? $user->profile->firstname : $user->username) ?></h2>
                    <p>Stay connected with your batchmates, share updates and explore opportunities from the DBIT community.</p>
                </div>
                <div class="dbit-welcome-actions">
                    <?= Html::a('<i class="fa fa-users" aria-hidden="true"></i> Alumni Directory', ['/alumni/directory/index'], ['class' => 'dbit-btn dbit-btn-navy']) ?>
                    <?= Html::a('<i class="fa fa-envelope" aria-hidden="true"></i> Messages' . ($unreadMessages > 0 ? ' (' . (int) $unreadMessages . ')' : ''), ['/alumni/messages/index'], ['class' => 'dbit-btn dbit-btn-outline']) ?>
                </div>
            </header>

            <section class="dbit-card dbit-composer-card" id="dbit-community-composer" aria-labelledby="dbit-composer-heading">
                <div class="dbit-card-head dbit-composer-head">
                    <div>
                        <h2 id="dbit-composer-heading">Community Composer</h2>
                        <p class="dbit-muted mb-0">Share text, photos, videos or files with the DBIT community.</p>
                    </div>
                    <span class="dbit-live-pill"><span></span> Live community</span>
                </div>
                <div class="dbit-composer-body">
                    <?= PostForm::widget(['contentContainer' => $user]) ?>
                </div>
            </section>

            <section class="dbit-quick-actions-section" aria-labelledby="dbit-quick-actions-heading">
                <div class="dbit-section-head">
                    <div>
                        <span class="dbit-eyebrow">Make a contribution</span>
                        <h2 id="dbit-quick-actions-heading">Alumni Quick Actions</h2>
                    </div>
                </div>
                <div class="dbit-action-grid">
                    <?php foreach ($quickActions as $action): ?>
                        <button type="button"
                                class="dbit-action-card"
                                data-dbit-quick-action
                                data-type="<?= Html::encode($action['type']) ?>"
                                data-heading="<?= Html::encode($action['heading']) ?>"
                                data-submit="<?= Html::encode($action['submit']) ?>"
                                data-title-label="<?= Html::encode($action['title_label']) ?>"
                                data-org-label="<?= Html::encode($action['org_label']) ?>"
                                data-org-placeholder="<?= Html::encode($action['org_placeholder']) ?>"
                                data-location-label="<?= Html::encode($action['location_label']) ?>"
                                data-desc-placeholder="<?= Html::encode($action['desc_placeholder']) ?>">
                            <span class="dbit-action-icon"><i class="fa <?= Html::encode($action['icon']) ?>" aria-hidden="true"></i></span>
                            <span class="dbit-action-copy">
                                <strong><?= Html::encode($action['label']) ?></strong>
                                <span><?= Html::encode($action['desc']) ?></span>
                            </span>
                            <span class="dbit-action-cta">Post <i class="fa fa-arrow-right" aria-hidden="true"></i></span>
                        </button>
                    <?php endforeach; ?>
                    <a class="dbit-action-card dbit-action-card-link" href="<?= Html::encode(Url::to(['/alumni/birthdays'])) ?>">
                        <span class="dbit-action-icon dbit-action-icon-accent"><i class="fa fa-birthday-cake" aria-hidden="true"></i></span>
                        <span class="dbit-action-copy">
                            <strong>Birthdays</strong>
                            <span>Celebrate batchmates marking their special day this month.</span>
                        </span>
                        <span class="dbit-action-cta">View <i class="fa fa-arrow-right" aria-hidden="true"></i></span>
                    </a>
                </div>
            </section>

            <section class="dbit-card dbit-activity-card" aria-labelledby="dbit-activity-heading">
                <div class="dbit-card-head dbit-activity-head">
                    <div>
                        <h2 id="dbit-activity-heading">Community Activity</h2>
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

            <?php if ($canManagePlatform): ?>
                <section class="dbit-card dbit-admin-snapshot">
                    <div class="dbit-card-head">
                        <div>
                            <span class="dbit-eyebrow">Portal administration</span>
                            <h2>Platform Overview</h2>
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
                <section class="dbit-card dbit-role-card">
                    <div class="dbit-card-head">
                        <h2>My Clubs & Committee Roles</h2>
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
                <input type="hidden" name="type" id="dbitQuickType" value="business">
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
