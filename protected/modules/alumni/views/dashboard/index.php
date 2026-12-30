<?php

use humhub\components\View;
use humhub\helpers\Html;
use humhub\modules\alumni\models\Club;
use humhub\modules\alumni\models\ClubPosition;
use humhub\modules\alumni\models\Member;
use humhub\modules\post\widgets\Form as PostForm;
use humhub\modules\space\permissions\SpaceDirectoryAccess;
use humhub\modules\stream\widgets\StreamViewer;
use humhub\modules\user\models\User;
use humhub\modules\user\permissions\PeopleAccess;
use humhub\modules\user\widgets\Image as UserImage;

/** @var View $this */
/** @var User $user */
/** @var Member|null $member */
/** @var Club[] $ledClubs */
/** @var ClubPosition[] $committeeRoles */
/** @var bool $canAccessAdmin */
/** @var bool $canManagePlatform */
/** @var bool $canManageCore */
/** @var array<string, int> $kpis */

$verificationClass = 'alumni-badge';
if ($member !== null && $member->verification_status === Member::VERIFICATION_VERIFIED) {
    $verificationClass .= ' alumni-badge-active';
} elseif ($member !== null && $member->verification_status === Member::VERIFICATION_REJECTED) {
    $verificationClass .= ' alumni-badge-inactive';
}

$displayName = $user->displayName ?: $user->username;
$profileUrl = $user->createUrl('/user/profile/home');

$canAccessPeople = Yii::$app->user->can(PeopleAccess::class);
$canAccessSpaces = Yii::$app->user->can(SpaceDirectoryAccess::class);
$hasMailModule = Yii::$app->hasModule('mail');

$quickLinks = [
    [
        'label' => 'Browse Clubs',
        'description' => 'Explore official college clubs',
        'icon' => 'fa-users',
        'url' => ['/alumni/club/index'],
    ],
];

if ($canAccessPeople) {
    $quickLinks[] = [
        'label' => 'People',
        'description' => 'Find alumni, students and faculty',
        'icon' => 'fa-user',
        'url' => ['/user/people'],
    ];
}

if ($canAccessSpaces) {
    $quickLinks[] = [
        'label' => 'Spaces',
        'description' => 'Browse community spaces',
        'icon' => 'fa-dot-circle-o',
        'url' => ['/space/spaces'],
    ];
}

if ($hasMailModule) {
    $quickLinks[] = [
        'label' => 'Messages',
        'description' => 'Open your inbox and conversations',
        'icon' => 'fa-envelope',
        'url' => ['/mail/mail/index'],
    ];
}

$quickLinks[] = [
    'label' => 'Notifications',
    'description' => 'Review your latest updates',
    'icon' => 'fa-bell',
    'url' => ['/notification/overview'],
];

$quickLinks[] = [
    'label' => 'Account Settings',
    'description' => 'Manage your profile and preferences',
    'icon' => 'fa-cog',
    'url' => ['/user/account/edit'],
];

if ($canAccessAdmin) {
    $quickLinks[] = [
        'label' => 'Admin Portal',
        'description' => 'Manage clubs, members and platform data',
        'icon' => 'fa-cogs',
        'url' => ['/alumni/admin/index'],
    ];
}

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
<div class="alumni-dashboard">
    <header class="alumni-hero">
        <div class="alumni-hero-copy">
            <span class="alumni-eyebrow alumni-eyebrow-light">SRCC Alumni Network</span>
            <h1>Alumni Hub</h1>
            <p class="alumni-hero-sub mb-0">
                Signed in as <?= Html::encode($displayName) ?>
                (<?= Html::encode($user->username) ?>)
            </p>
        </div>
        <div class="alumni-hero-actions">
            <?= Html::a(
                '<i class="fa fa-users" aria-hidden="true"></i> Browse Clubs',
                ['/alumni/club/index'],
                ['class' => 'btn btn-light btn-sm alumni-hero-btn']
            ) ?>
            <?php if ($canAccessAdmin): ?>
                <?= Html::a(
                    '<i class="fa fa-cog" aria-hidden="true"></i> Admin Portal',
                    ['/alumni/admin/index'],
                    ['class' => 'btn btn-primary btn-sm alumni-hero-btn alumni-hero-btn-accent']
                ) ?>
            <?php endif; ?>
        </div>
    </header>

    <div class="alumni-dashboard-grid">
        <aside class="alumni-dashboard-sidebar" aria-label="Profile and memberships">
            <section class="alumni-card alumni-profile-card">
                <div class="alumni-profile-banner" aria-hidden="true"></div>
                <div class="alumni-profile-body">
                    <div class="alumni-profile-avatar">
                        <?= UserImage::widget([
                            'user' => $user,
                            'width' => 88,
                            'link' => false,
                            'hideOnlineStatus' => true,
                            'htmlOptions' => ['class' => 'alumni-avatar'],
                        ]) ?>
                    </div>
                    <h2 class="alumni-profile-name"><?= Html::encode($displayName) ?></h2>
                    <p class="alumni-profile-handle">@<?= Html::encode($user->username) ?></p>

                    <?php if ($member !== null): ?>
                        <div class="alumni-profile-badges">
                            <span class="alumni-badge alumni-badge-role"><?= Html::encode($member->getTypeLabel()) ?></span>
                            <span class="<?= Html::encode($verificationClass) ?>"><?= Html::encode($member->getVerificationStatusLabel()) ?></span>
                        </div>
                    <?php endif; ?>

                    <div class="alumni-profile-actions">
                        <?= Html::a(
                            '<i class="fa fa-user" aria-hidden="true"></i> View Profile',
                            $profileUrl,
                            ['class' => 'btn btn-outline-primary btn-sm']
                        ) ?>
                        <?= Html::a(
                            '<i class="fa fa-cog" aria-hidden="true"></i> Account Settings',
                            ['/user/account/edit'],
                            ['class' => 'btn btn-outline-secondary btn-sm']
                        ) ?>
                    </div>
                </div>
            </section>

            <section class="alumni-card alumni-sidebar-card">
                <h3 class="alumni-card-title">My Membership</h3>
                <?php if ($member === null): ?>
                    <p class="alumni-empty mb-0">No membership record was found for your account.</p>
                <?php else: ?>
                    <ul class="alumni-meta-list">
                        <li>
                            <span class="alumni-meta-label">Member Type</span><br>
                            <span class="alumni-badge alumni-badge-role"><?= Html::encode($member->getTypeLabel()) ?></span>
                        </li>
                        <li>
                            <span class="alumni-meta-label">Verification Status</span><br>
                            <span class="<?= Html::encode($verificationClass) ?>"><?= Html::encode($member->getVerificationStatusLabel()) ?></span>
                        </li>
                        <?php if ($member->department !== null): ?>
                            <li>
                                <span class="alumni-meta-label">Department</span><br>
                                <?= Html::encode($member->department->name) ?>
                            </li>
                        <?php endif; ?>
                        <?php if ($member->course !== null): ?>
                            <li>
                                <span class="alumni-meta-label">Course</span><br>
                                <?= Html::encode($member->course->name) ?>
                            </li>
                        <?php endif; ?>
                        <?php if ($member->graduationYear !== null): ?>
                            <li>
                                <span class="alumni-meta-label">Graduation Year</span><br>
                                <?= (int) $member->graduationYear->year ?>
                            </li>
                        <?php endif; ?>
                    </ul>
                <?php endif; ?>
            </section>

            <section class="alumni-card alumni-sidebar-card">
                <h3 class="alumni-card-title">Clubs I Lead</h3>
                <?php if (empty($ledClubs)): ?>
                    <p class="alumni-empty mb-0">You are not leading any club.</p>
                <?php else: ?>
                    <ul class="alumni-meta-list">
                        <?php foreach ($ledClubs as $ledClub): ?>
                            <li>
                                <?php if ($ledClub->isActive()): ?>
                                    <?= Html::a(
                                        Html::encode($ledClub->name),
                                        ['/alumni/club/committee', 'id' => (int) $ledClub->id]
                                    ) ?>
                                    <span class="alumni-badge alumni-badge-active ms-1">Active</span>
                                <?php else: ?>
                                    <span><?= Html::encode($ledClub->name) ?></span>
                                    <span class="alumni-badge alumni-badge-inactive ms-1">Inactive</span>
                                    <span class="alumni-muted small d-block">Inactive clubs are read-only.</span>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>

            <section class="alumni-card alumni-sidebar-card">
                <h3 class="alumni-card-title">My Committee Roles</h3>
                <?php if (empty($committeeRoles)): ?>
                    <p class="alumni-empty mb-0">You do not hold any committee positions.</p>
                <?php else: ?>
                    <ul class="alumni-meta-list">
                        <?php foreach ($committeeRoles as $role): ?>
                            <?php $roleClub = $role->club; ?>
                            <li>
                                <?php $roleText = ClubPosition::labelFor($role->position)
                                    . ($roleClub !== null ? ' — ' . $roleClub->name : ''); ?>
                                <?php if ($roleClub !== null && $roleClub->isActive()): ?>
                                    <?= Html::a(
                                        Html::encode($roleText),
                                        ['/alumni/club/committee', 'id' => (int) $roleClub->id]
                                    ) ?>
                                <?php else: ?>
                                    <span><?= Html::encode($roleText) ?></span>
                                    <?php if ($roleClub !== null && !$roleClub->isActive()): ?>
                                        <span class="alumni-badge alumni-badge-inactive ms-1">Inactive</span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>

            <?php if ($canAccessAdmin): ?>
                <section class="alumni-card alumni-sidebar-card alumni-admin-card">
                    <h3 class="alumni-card-title">Administration</h3>
                    <p class="alumni-muted">
                        You have Alumni administration permissions. Open the Admin Portal to manage clubs, committees,
                        reference data and audit records available to your role.
                    </p>
                    <?= Html::a('Open Admin Portal', ['/alumni/admin/index'], ['class' => 'btn btn-primary btn-sm']) ?>
                </section>
            <?php endif; ?>
        </aside>

        <div class="alumni-dashboard-main">
            <section class="alumni-card alumni-activity-card" aria-labelledby="alumni-activity-heading">
                <div class="alumni-card-head">
                    <div>
                        <span class="alumni-eyebrow">Community Feed</span>
                        <h2 class="alumni-card-title" id="alumni-activity-heading">Activity</h2>
                    </div>
                </div>

                <div class="alumni-composer">
                    <?= PostForm::widget(['contentContainer' => $user]) ?>
                </div>

                <?= StreamViewer::widget([
                    'options' => ['class' => 'dashboard-wall-stream alumni-dashboard-stream'],
                    'streamAction' => '//dashboard/dashboard/stream',
                    'showFilters' => false,
                    'messageStreamEmpty' => Yii::t(
                        'DashboardModule.base',
                        '<b>Your dashboard is empty!</b><br>Post something on your profile or join some spaces!'
                    ),
                ]) ?>
            </section>

            <section class="alumni-card alumni-quick-card" aria-labelledby="alumni-quick-heading">
                <div class="alumni-card-head">
                    <div>
                        <span class="alumni-eyebrow">Shortcuts</span>
                        <h2 class="alumni-card-title" id="alumni-quick-heading">Quick Access</h2>
                    </div>
                </div>

                <div class="alumni-quick-grid">
                    <?php foreach ($quickLinks as $link): ?>
                        <?= Html::a(
                            '<span class="alumni-quick-icon" aria-hidden="true"><i class="fa ' . Html::encode($link['icon']) . '"></i></span>'
                            . '<span class="alumni-quick-copy">'
                            . '<span class="alumni-quick-label">' . Html::encode($link['label']) . '</span>'
                            . '<span class="alumni-quick-desc">' . Html::encode($link['description']) . '</span>'
                            . '</span>',
                            $link['url'],
                            ['class' => 'alumni-quick-link']
                        ) ?>
                    <?php endforeach; ?>
                </div>
            </section>
        </div>
    </div>

    <?php if ($canManagePlatform): ?>
        <section class="alumni-section alumni-overview mt-4">
            <div class="alumni-section-head">
                <div>
                    <span class="alumni-eyebrow">Platform</span>
                    <h2 class="h4 mb-0">Platform Overview</h2>
                </div>
            </div>

            <div class="alumni-kpi-grid">
                <?php foreach ($kpiLabels as $key => $label): ?>
                    <div class="alumni-kpi">
                        <div class="alumni-kpi-value"><?= (int) ($kpis[$key] ?? 0) ?></div>
                        <div class="alumni-kpi-label"><?= Html::encode($label) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ($canManageCore): ?>
                <div class="alumni-panel alumni-core-admin">
                    <div>
                        <h3 class="alumni-panel-title">Core Administration</h3>
                        <p class="alumni-muted mb-0">Jump directly to HumHub platform management tools.</p>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <?= Html::a('Pending Approvals', ['/admin/approval'], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
                        <?= Html::a('Users', ['/admin/user/list'], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
                        <?= Html::a('Groups', ['/admin/group'], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
                        <?= Html::a('Spaces', ['/admin/space'], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
                    </div>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</div>