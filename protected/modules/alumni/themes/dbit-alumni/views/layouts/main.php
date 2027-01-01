<?php

use humhub\assets\AppAsset;
use humhub\components\View;
use humhub\helpers\DeviceDetectorHelper;
use humhub\helpers\Html;
use humhub\modules\alumni\assets\AlumniAsset;
use humhub\modules\alumni\components\NotificationArea;
use humhub\modules\user\widgets\AccountTopMenu;
use humhub\widgets\SiteLogo;
use yii\helpers\Url;

/* @var $this View */
/* @var $content string */

AppAsset::register($this);
$alumniAsset = AlumniAsset::register($this);
$alumniAssetBase = rtrim((string) $alumniAsset->baseUrl, '/');

$route = Yii::$app->controller !== null ? (string) Yii::$app->controller->getRoute() : '';
$route = str_starts_with($route, 'alumni/portal/')
    ? 'alumni/' . substr($route, strlen('alumni/portal/'))
    : $route;
$isLoggedIn = !Yii::$app->user->isGuest;
$canCreateSpace = $isLoggedIn && (
    Yii::$app->user->permissionmanager->can(new \humhub\modules\space\permissions\CreatePublicSpace())
    || Yii::$app->user->permissionmanager->can(new \humhub\modules\space\permissions\CreatePrivateSpace())
);
$spaceNavItems = [
    ['Spaces Directory', ['/space/spaces'], 'fa-dot-circle-o', 'space/spaces'],
];
if ($canCreateSpace) {
    $spaceNavItems[] = ['Create a Space', ['/space/create/create'], 'fa-plus-circle', 'space/create/create'];
}

$navGroups = [
    [
        'id' => 'about',
        'label' => 'ABOUT',
        'items' => [
            ['About the Portal', ['/alumni/about'], 'fa-info-circle', 'alumni/about'],
            ['DBIT College', ['/alumni/college'], 'fa-university', 'alumni/college'],
            ["Chairman's Message", ['/alumni/chairman'], 'fa-quote-left', 'alumni/chairman'],
            ["Principal's Message", ['/alumni/principal'], 'fa-graduation-cap', 'alumni/principal'],
            ['Key Features', ['/alumni/features'], 'fa-star-o', 'alumni/features'],
            ['The Team', ['/alumni/team'], 'fa-users', 'alumni/team'],
            ['Contact', ['/alumni/contact'], 'fa-paper-plane', 'alumni/contact'],
        ],
    ],
    [
        'id' => 'messages',
        'label' => 'MESSAGES',
        'items' => [
            ['Inbox', ['/alumni/messages/index'], 'fa-inbox', 'alumni/messages/index'],
            ['New Message', ['/alumni/messages/compose'], 'fa-pencil-square-o', 'alumni/messages/compose'],
        ],
    ],
    [
        'id' => 'feeds',
        'label' => 'FEEDS',
        'items' => [
            ['Community Feed', ['/alumni/feed'], 'fa-rss', 'alumni/feed'],
            ['Dashboard Activity', ['/alumni/dashboard/index'], 'fa-th-large', 'alumni/dashboard/index'],
        ],
    ],
    [
        'id' => 'view',
        'label' => 'VIEW',
        'items' => [
            ['Dashboard', ['/alumni/dashboard/index'], 'fa-th-large', 'alumni/dashboard/index'],
            ['My Profile', ['/alumni/profile/index'], 'fa-user', 'alumni/profile/index'],
            ['Edit Profile', ['/alumni/profile/edit'], 'fa-pencil', 'alumni/profile/edit'],
            ['Alumni Directory', ['/alumni/directory/index'], 'fa-address-book', 'alumni/directory/index'],
            ['Nearby Alumni', ['/alumni/nearby'], 'fa-map-marker', 'alumni/nearby'],
            ['Yearbook', ['/alumni/yearbook'], 'fa-book', 'alumni/yearbook'],
            ['Galleries', ['/alumni/galleries'], 'fa-camera-retro', 'alumni/galleries'],
            ['Birthdays', ['/alumni/birthdays'], 'fa-birthday-cake', 'alumni/birthdays'],
            ['Digital ID Card', ['/alumni/digital-id'], 'fa-id-card-o', 'alumni/digital-id'],
        ],
    ],
    [
        'id' => 'batchmates',
        'label' => 'BATCHMATES',
        'items' => [
            ['Search Alumni', ['/alumni/directory/index'], 'fa-search', 'alumni/directory/index'],
            ['Alumni Chapters', ['/alumni/chapters'], 'fa-globe', 'alumni/chapters'],
            ['Nearby Alumni', ['/alumni/nearby'], 'fa-map-marker', 'alumni/nearby'],
            ['Yearbook', ['/alumni/yearbook'], 'fa-book', 'alumni/yearbook'],
            ['Birthdays', ['/alumni/birthdays'], 'fa-birthday-cake', 'alumni/birthdays'],
            ['My Network', ['/alumni/profile/network'], 'fa-users', 'alumni/profile/network'],
            ['Invite Batchmates', ['/alumni/invite'], 'fa-user-plus', 'alumni/invite'],
        ],
    ],
    [
        'id' => 'opportunities',
        'label' => 'OPPORTUNITIES',
        'items' => [
            ['Business Connect', ['/alumni/business-connect'], 'fa-briefcase', 'alumni/business-connect'],
            ['Mentorship', ['/alumni/mentorship'], 'fa-handshake-o', 'alumni/mentorship'],
            ['Jobs', ['/alumni/jobs'], 'fa-briefcase', 'alumni/jobs'],
            ['Internships', ['/alumni/internships'], 'fa-graduation-cap', 'alumni/internships'],
            ['Couchsurfing', ['/alumni/couchsurfing'], 'fa-home', 'alumni/couchsurfing'],
            ['Contribute to DBIT', ['/alumni/contribute'], 'fa-heart', 'alumni/contribute'],
            ['Events', ['/alumni/events'], 'fa-calendar', 'alumni/events'],
        ],
    ],
    [
        'id' => 'services',
        'label' => 'SERVICES',
        'items' => [
            ['Events', ['/alumni/events'], 'fa-calendar', 'alumni/events'],
            ['Alumni Stories', ['/alumni/stories'], 'fa-newspaper-o', 'alumni/stories'],
            ['Memories', ['/alumni/memories'], 'fa-camera-retro', 'alumni/memories'],
            ['Galleries', ['/alumni/galleries'], 'fa-picture-o', 'alumni/galleries'],
            ['Clubs', ['/alumni/club/index'], 'fa-users', 'alumni/club/index'],
            ['Digital ID Card', ['/alumni/digital-id'], 'fa-id-card-o', 'alumni/digital-id'],
            ['Fund Raising / Contributions', ['/alumni/contribute'], 'fa-heart', 'alumni/contribute'],
            ['Couchsurfing', ['/alumni/couchsurfing'], 'fa-home', 'alumni/couchsurfing'],
        ],
    ],
    [
        'id' => 'help',
        'label' => 'HELP',
        'items' => [
            ['How Do I', ['/alumni/help'], 'fa-life-ring', 'alumni/help'],
            ['FAQs', ['/alumni/faqs'], 'fa-question-circle', 'alumni/faqs'],
            ['Reach Out To Us', ['/alumni/contact'], 'fa-paper-plane', 'alumni/contact'],
            ['About DBIT Alumni Portal', ['/alumni/about'], 'fa-info-circle', 'alumni/about'],
        ],
    ],
    [
        'id' => 'spaces',
        'label' => 'SPACES',
        'items' => $spaceNavItems,
    ],
];

$activeGroupId = null;
foreach ($navGroups as $group) {
    foreach ($group['items'] as $item) {
        if ($route === $item[3] || str_starts_with($route, $item[3] . '/')) {
            $activeGroupId = $group['id'];
            break 2;
        }
    }
}

$isItemActive = static function (array $item) use ($route): bool {
    return $route === $item[3] || str_starts_with($route, $item[3] . '/');
};

$searchUrl = Url::to(['/alumni/directory/index']) . '#directory-search';
$bodyClasses = DeviceDetectorHelper::getBodyClasses();
$bodyClasses[] = 'dbit-body';
if ($route === 'alumni/dashboard/index') {
    $bodyClasses[] = 'dbit-dashboard-body';
}
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Yii::$app->language ?>">
    <head>
        <title><?= Html::encode($this->pageTitle) ?></title>
        <meta charset="<?= Yii::$app->charset ?>">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="theme-color" content="#3a0066">
        <?php $this->head() ?>
        <?= $this->render('head') ?>
    </head>

    <?= Html::beginTag('body', ['class' => $bodyClasses]) ?>
        <?php $this->beginBody() ?>

        <a class="dbit-skip-link" href="#main-content">Skip to main content</a>

        <!-- Branded header -->
        <div id="topbar-first" class="topbar fixed-top navbar dbit-header">
            <div class="container dbit-header-inner">
                <button type="button" class="dbit-menu-toggle" data-dbit-menu-toggle aria-controls="dbit-mobile-nav" aria-expanded="false">
                    <i class="fa fa-bars" aria-hidden="true"></i>
                    <span class="visually-hidden">Open navigation menu</span>
                </button>

                <div class="topbar-brand">
                    <?= SiteLogo::widget() ?>
                </div>

                <div class="dbit-header-tagline">
                    <span>Don Bosco Institute of Technology</span>
                    <small>Alumni Network</small>
                </div>

                <div class="dbit-header-right">
                    <a class="dbit-header-messages" href="<?= Html::encode(Url::to(['/alumni/messages/index'])) ?>" aria-label="Messages" title="Messages">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                            <path d="M4.2 6.2A2.6 2.6 0 0 1 6.8 3.6h10.4a2.6 2.6 0 0 1 2.6 2.6v7.2a2.6 2.6 0 0 1-2.6 2.6h-5.9l-4.2 3.2a.5.5 0 0 1-.8-.4V16h-.1a2.6 2.6 0 0 1-2.6-2.6V6.2Z"/>
                        </svg>
                        <span>Messages</span>
                    </a>

                    <div class="notifications">
                        <?= NotificationArea::widget() ?>
                    </div>

                    <div class="topbar-actions">
                        <?= AccountTopMenu::widget() ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Deep purple primary navigation -->
        <div id="topbar-second" class="topbar fixed-top navbar dbit-primary-bar">
            <div class="container dbit-primary-inner">
                <nav class="dbit-primary-nav" aria-label="Primary navigation">
                    <ul class="dbit-nav-list">
                        <?php foreach ($navGroups as $group): ?>
                            <?php $groupActive = $group['id'] === $activeGroupId; ?>
                            <li class="dbit-nav-item has-dropdown<?= $groupActive ? ' is-active' : '' ?>">
                                <button type="button" class="dbit-nav-toggle" aria-expanded="false" aria-haspopup="true">
                                    <?= Html::encode($group['label']) ?> <i class="fa fa-angle-down" aria-hidden="true"></i>
                                </button>
                                <ul class="dbit-nav-dropdown">
                                    <?php foreach ($group['items'] as $item): ?>
                                        <?php
                                        $itemActive = $group['id'] === $activeGroupId && $isItemActive($item);
                                        if ($group['id'] === 'messages' && $item[3] === 'alumni/messages/compose' && $route === 'alumni/messages/index') {
                                            $itemActive = false;
                                        }
                                        ?>
                                        <li>
                                            <a href="<?= Html::encode(Url::to($item[1])) ?>" class="<?= $itemActive ? 'is-active' : '' ?>"<?= $itemActive ? ' aria-current="page"' : '' ?>>
                                                <i class="fa <?= Html::encode($item[2]) ?>" aria-hidden="true"></i>
                                                <span><?= Html::encode($item[0]) ?></span>
                                            </a>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </li>
                        <?php endforeach; ?>
                        <li class="dbit-nav-item dbit-nav-search-item">
                            <a class="dbit-nav-search" href="<?= Html::encode($searchUrl) ?>">
                                <i class="fa fa-search" aria-hidden="true"></i> SEARCH ALUMNI
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>
        </div>

        <!-- Mobile navigation drawer -->
        <div class="dbit-mobile-backdrop" data-dbit-menu-close hidden></div>
        <aside class="dbit-mobile-nav" id="dbit-mobile-nav" aria-label="Mobile navigation" aria-hidden="true">
            <div class="dbit-mobile-head">
                <div class="dbit-brand dbit-mobile-brand">
                    <span class="dbit-brand-text">
                        <span class="dbit-brand-title">DBIT</span>
                        <span class="dbit-brand-subtitle">Alumni Portal</span>
                    </span>
                </div>
                <button type="button" class="dbit-mobile-close" data-dbit-menu-close aria-label="Close navigation menu">
                    <i class="fa fa-times" aria-hidden="true"></i>
                </button>
            </div>
            <div class="dbit-mobile-body">
                <?php if (!$isLoggedIn): ?>
                    <a class="dbit-btn dbit-btn-accent dbit-btn-block" href="<?= Html::encode(Url::to(['/user/auth/login'])) ?>"><i class="fa fa-sign-in" aria-hidden="true"></i> Sign In</a>
                <?php else: ?>
                    <a class="dbit-btn dbit-btn-accent dbit-btn-block" href="<?= Html::encode(Url::to(['/alumni/dashboard/index'])) ?>"><i class="fa fa-th-large" aria-hidden="true"></i> My Dashboard</a>
                <?php endif; ?>
                <form class="dbit-mobile-search" method="get" action="<?= Html::encode(Url::to(['/alumni/directory/index'])) ?>" role="search">
                    <input type="hidden" name="r" value="alumni/directory/index">
                    <label class="visually-hidden" for="dbit-mobile-search-input">Search alumni</label>
                    <i class="fa fa-search" aria-hidden="true"></i>
                    <input id="dbit-mobile-search-input" type="search" name="keyword" placeholder="Search alumni...">
                    <button type="submit">Go</button>
                </form>
                <?php
                $mobileExploreItems = [
                    ['label' => 'Home', 'img' => 'nav_home.png', 'url' => ['/alumni/dashboard/index']],
                    ['label' => 'Messages', 'img' => 'nav_messages.png', 'url' => ['/alumni/messages/index']],
                    ['label' => 'Feeds', 'img' => 'nav_feeds.png', 'url' => ['/alumni/feed']],
                    ['label' => 'Batchmates', 'img' => 'nav_batchmates.png', 'url' => ['/alumni/directory/index']],
                    ['label' => 'Opportunities', 'img' => 'nav_opportunities.png', 'url' => ['/alumni/business-connect']],
                    ['label' => 'Services', 'img' => 'nav_services.png', 'url' => ['/alumni/digital-id']],
                    ['label' => 'Events', 'img' => 'nav_events.png', 'url' => ['/alumni/events']],
                    ['label' => 'Alumni', 'img' => 'nav_alumni.png', 'url' => ['/alumni/about']],
                    ['label' => 'Community', 'img' => 'nav_community.png', 'url' => ['/alumni/club/index']],
                    ['label' => 'Help', 'img' => 'nav_help.png', 'url' => ['/alumni/help']],
                ];
                ?>
                <section class="dbit-mobile-explore" aria-label="Explore the portal">
                    <h2>Explore</h2>
                    <ul>
                        <?php foreach ($mobileExploreItems as $exploreItem): ?>
                            <li>
                                <a href="<?= Html::encode(Url::to($exploreItem['url'])) ?>">
                                    <img src="<?= Html::encode($alumniAssetBase . '/img/dbit/nav/' . $exploreItem['img']) ?>" alt="" loading="lazy">
                                    <span class="visually-hidden"><?= Html::encode($exploreItem['label']) ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>
                <?php foreach ($navGroups as $group): ?>
                    <section class="dbit-mobile-group">
                        <h2><?= Html::encode($group['label']) ?></h2>
                        <ul>
                            <?php foreach ($group['items'] as $item): ?>
                                <?php $mobileItemActive = $group['id'] === $activeGroupId && $isItemActive($item); ?>
                                <li>
                                    <a href="<?= Html::encode(Url::to($item[1])) ?>" class="<?= $mobileItemActive ? 'is-active' : '' ?>"<?= $mobileItemActive ? ' aria-current="page"' : '' ?>>
                                        <i class="fa <?= Html::encode($item[2]) ?>" aria-hidden="true"></i> <?= Html::encode($item[0]) ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </section>
                <?php endforeach; ?>
            </div>
        </aside>

        <main id="main-content" class="dbit-main">
            <?= $content ?>
        </main>

        <footer class="dbit-site-footer">
            <div class="container">
                <div class="dbit-footer-grid">
                    <div class="dbit-footer-brand">
                        <a class="dbit-footer-logo" href="<?= Html::encode(Url::to(['/alumni/dashboard/index'])) ?>">
                            <span>DBIT</span>
                            <small>Alumni Portal</small>
                        </a>
                        <p>Don Bosco Institute of Technology's official alumni community — connecting graduates, students and faculty for life.</p>
                    </div>
                    <div class="dbit-footer-col">
                        <h2>Explore</h2>
                        <ul>
                            <li><a href="<?= Html::encode(Url::to(['/alumni/dashboard/index'])) ?>">Dashboard</a></li>
                            <li><a href="<?= Html::encode(Url::to(['/alumni/directory/index'])) ?>">Alumni Directory</a></li>
                            <li><a href="<?= Html::encode(Url::to(['/alumni/chapters'])) ?>">Chapters</a></li>
                            <li><a href="<?= Html::encode(Url::to(['/alumni/nearby'])) ?>">Nearby Alumni</a></li>
                            <li><a href="<?= Html::encode(Url::to(['/alumni/yearbook'])) ?>">Yearbook</a></li>
                            <li><a href="<?= Html::encode(Url::to(['/alumni/galleries'])) ?>">Galleries</a></li>
                        </ul>
                    </div>
                    <div class="dbit-footer-col">
                        <h2>Community</h2>
                        <ul>
                            <li><a href="<?= Html::encode(Url::to(['/alumni/business-connect'])) ?>">Business Connect</a></li>
                            <li><a href="<?= Html::encode(Url::to(['/alumni/mentorship'])) ?>">Mentorship</a></li>
                            <li><a href="<?= Html::encode(Url::to(['/alumni/jobs'])) ?>">Jobs &amp; Internships</a></li>
                            <li><a href="<?= Html::encode(Url::to(['/alumni/events'])) ?>">Events</a></li>
                            <li><a href="<?= Html::encode(Url::to(['/alumni/stories'])) ?>">Alumni Stories</a></li>
                            <li><a href="<?= Html::encode(Url::to(['/alumni/contribute'])) ?>">Contribute to DBIT</a></li>
                        </ul>
                    </div>
                    <div class="dbit-footer-col">
                        <h2>Help</h2>
                        <ul>
                            <li><a href="<?= Html::encode(Url::to(['/alumni/help'])) ?>">How Do I</a></li>
                            <li><a href="<?= Html::encode(Url::to(['/alumni/faqs'])) ?>">FAQs</a></li>
                            <li><a href="<?= Html::encode(Url::to(['/alumni/contact'])) ?>">Contact Us</a></li>
                            <li><a href="<?= Html::encode(Url::to(['/alumni/invite'])) ?>">Invite Batchmates</a></li>
                            <li><a href="<?= Html::encode(Url::to(['/alumni/digital-id'])) ?>">Digital ID Card</a></li>
                        </ul>
                    </div>
                </div>
                <div class="dbit-footer-bottom">
                    <span>&copy; <?= date('Y') ?> DBIT Alumni Portal. Don Bosco Institute of Technology.</span>
                    <span>Built for the DBIT alumni community.</span>
                </div>
            </div>
        </footer>

        <button type="button" class="dbit-back-top" data-dbit-back-top aria-label="Back to top" hidden>
            <i class="fa fa-angle-up" aria-hidden="true"></i>
        </button>

        <div class="dbit-toast" id="dbitToast" role="status" aria-live="polite" hidden></div>

        <?php if ($isLoggedIn && $route === 'alumni/dashboard/index'): ?>
            <aside class="dbit-feedback-widget" data-dbit-feedback-widget aria-label="Portal feedback">
                <button type="button" class="dbit-feedback-toggle" data-dbit-feedback-toggle aria-expanded="false" aria-controls="dbitFeedbackPanel">
                    <i class="fa fa-comment-o" aria-hidden="true"></i><span>Feedback</span>
                </button>
                <div class="dbit-feedback-panel" id="dbitFeedbackPanel">
                    <button type="button" class="dbit-feedback-close" data-dbit-feedback-close aria-label="Close feedback invitation">
                        <i class="fa fa-times" aria-hidden="true"></i>
                    </button>
                    <span class="dbit-feedback-icon" aria-hidden="true"><i class="fa fa-comment-o"></i></span>
                    <div class="dbit-feedback-copy">
                        <strong>We'd love your feedback</strong>
                        <span>Help us improve the DBIT Alumni Portal.</span>
                    </div>
                    <a class="dbit-btn dbit-btn-accent dbit-btn-sm" href="<?= Html::encode(Url::to(['/alumni/contact'])) ?>">
                        Continue <i class="fa fa-arrow-right" aria-hidden="true"></i>
                    </a>
                </div>
            </aside>
        <?php endif; ?>

        <?php $this->endBody() ?>
    <?= Html::endTag('body') ?>
</html>
<?php $this->endPage() ?>
