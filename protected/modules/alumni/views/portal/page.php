<?php

use humhub\components\View;
use humhub\helpers\Html;
use humhub\modules\user\models\User;
use humhub\modules\user\widgets\Image as UserImage;
use yii\helpers\Url;

/** @var View $this */
/** @var string $slug */
/** @var string $pageTitle */
/** @var User[] $team */
/** @var string $contactEmail */

$user = Yii::$app->user;
$isGuest = $user->isGuest;
$aboutLinks = [
    ['About the Portal', ['/alumni/about'], 'fa-info-circle'],
    ['DBIT College', ['/alumni/college'], 'fa-university'],
    ["Chairman's Message", ['/alumni/chairman'], 'fa-quote-left'],
    ["Principal's Message", ['/alumni/principal'], 'fa-graduation-cap'],
    ['Key Features', ['/alumni/features'], 'fa-star-o'],
    ['The Team', ['/alumni/team'], 'fa-users'],
];
$faqs = [
    ['Who can use the DBIT Alumni Portal?', 'DBIT alumni, current students, faculty and approved members of the DBIT community can create an account and use the portal.'],
    ['How do I complete my alumni profile?', 'Open your dashboard and choose Edit Profile. Add your batch, course, current city, organisation and skills so batchmates can find you in the directory.'],
    ['How do I find and connect with batchmates?', 'Use Search Alumni or the Alumni Directory to filter by graduation year, course, city, company, chapter and skills. Open a profile and choose Add to Network or Send Message.'],
    ['How do I post a job, business or mentorship request?', 'From your dashboard use Alumni Quick Actions, or open the relevant section such as Jobs, Mentorship or Business Connect and publish a post.'],
    ['What is the Alumni Digital ID?', 'The Digital ID is a shareable card with your DBIT alumni details. Open Services → Digital ID from the navigation and use your browser print option to save it.'],
    ['How do I report incorrect content?', 'Use the Contact page to reach the portal administrators with the page link and details.'],
];
$helpTopics = [
    ['fa-user-plus', 'Create your account and profile', 'Register with your email, verify your account and complete your alumni details in Edit Profile.'],
    ['fa-search', 'Search alumni and apply filters', 'Use the directory filters for year, course, city, chapter, company, designation, industry and skills.'],
    ['fa-envelope-o', 'Send a private message', 'Open Messages from the header or choose Message on any alumni card to start a private conversation.'],
    ['fa-bullhorn', 'Share opportunities and updates', 'Use Community Composer or Alumni Quick Actions to publish stories, memories, jobs, internships and mentorship posts.'],
    ['fa-calendar', 'Attend events and reunions', 'Browse Events under Opportunities for alumni meets, lectures and campus activities.'],
    ['fa-id-card', 'Download your Alumni Digital ID', 'Open Services → Digital ID to view and print your alumni identity card.'],
];
?>
<div class="dbit-page dbit-static-page">
    <header class="dbit-static-hero">
        <div class="dbit-static-hero-inner">
            <nav class="dbit-breadcrumb" aria-label="Breadcrumb">
                <a href="<?= Html::encode(Url::to(['/alumni/dashboard/index'])) ?>">Home</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page"><?= Html::encode($pageTitle) ?></span>
            </nav>
            <span class="dbit-eyebrow">DBIT Alumni Portal</span>
            <h1><?= Html::encode($pageTitle) ?></h1>
            <p>Don Bosco Institute of Technology — connecting alumni, students, faculty and friends for life.</p>
        </div>
    </header>

    <div class="dbit-static-layout">
        <aside class="dbit-card dbit-static-side">
            <div class="dbit-card-head"><h2>About &amp; Help</h2></div>
            <nav class="dbit-side-nav" aria-label="About and help pages">
                <?php foreach ($aboutLinks as [$label, $route, $icon]): ?>
                    <?php $active = strtolower(trim($pageTitle)) === strtolower($label) || ($slug === 'about' && $label === 'About the Portal'); ?>
                    <a href="<?= Html::encode(Url::to($route)) ?>" class="<?= $active ? 'is-active' : '' ?>">
                        <i class="fa <?= Html::encode($icon) ?>" aria-hidden="true"></i> <?= Html::encode($label) ?>
                    </a>
                <?php endforeach; ?>
                <a href="<?= Html::encode(Url::to(['/alumni/help'])) ?>" class="<?= $slug === 'help' ? 'is-active' : '' ?>"><i class="fa fa-life-ring" aria-hidden="true"></i> How Do I</a>
                <a href="<?= Html::encode(Url::to(['/alumni/faqs'])) ?>" class="<?= $slug === 'faqs' ? 'is-active' : '' ?>"><i class="fa fa-question-circle" aria-hidden="true"></i> FAQs</a>
                <a href="<?= Html::encode(Url::to(['/alumni/contact'])) ?>" class="<?= $slug === 'contact' ? 'is-active' : '' ?>"><i class="fa fa-paper-plane" aria-hidden="true"></i> Reach Out To Us</a>
            </nav>
        </aside>

        <div class="dbit-static-content">
            <?php if ($slug === 'about'): ?>
                <section class="dbit-card dbit-prose">
                    <span class="dbit-eyebrow">Our purpose</span>
                    <h2>A lifelong home for the DBIT community</h2>
                    <p>The DBIT Alumni Portal brings together graduates, students, faculty and friends of Don Bosco Institute of Technology on one trusted platform. It is designed to help you reconnect with batchmates, grow your professional network, mentor the next generation and stay close to campus life.</p>
                    <div class="dbit-feature-grid">
                        <div><i class="fa fa-users" aria-hidden="true"></i><h3>Reconnect</h3><p>Find batchmates by year, course, city, chapter and workplace.</p></div>
                        <div><i class="fa fa-handshake-o" aria-hidden="true"></i><h3>Collaborate</h3><p>Exchange opportunities, mentorship, ideas and business connections.</p></div>
                        <div><i class="fa fa-heart" aria-hidden="true"></i><h3>Give Back</h3><p>Support students through guest lectures, internships and contributions.</p></div>
                    </div>
                </section>
                <section class="dbit-card dbit-prose">
                    <h2>What you can do here</h2>
                    <ul class="dbit-check-list">
                        <li><i class="fa fa-check" aria-hidden="true"></i> Build a rich alumni profile with your DBIT and professional journey.</li>
                        <li><i class="fa fa-check" aria-hidden="true"></i> Search the directory and connect privately with alumni.</li>
                        <li><i class="fa fa-check" aria-hidden="true"></i> Share jobs, internships, business ventures, stories and memories.</li>
                        <li><i class="fa fa-check" aria-hidden="true"></i> Join official clubs, chapters, events and mentorship initiatives.</li>
                    </ul>
                </section>
            <?php elseif ($slug === 'features'): ?>
                <section class="dbit-card dbit-prose">
                    <span class="dbit-eyebrow">Platform capabilities</span>
                    <h2>Everything the DBIT network needs</h2>
                    <div class="dbit-feature-grid dbit-feature-grid-2">
                        <div><i class="fa fa-address-book" aria-hidden="true"></i><h3>Alumni Directory</h3><p>Real, filterable alumni records with server-side search and pagination.</p></div>
                        <div><i class="fa fa-id-card-o" aria-hidden="true"></i><h3>Alumni Profiles</h3><p>DBIT experience, work history, education, network and activity in one place.</p></div>
                        <div><i class="fa fa-comments-o" aria-hidden="true"></i><h3>Private Messaging</h3><p>One-to-one conversations with unread counts and a familiar inbox.</p></div>
                        <div><i class="fa fa-briefcase" aria-hidden="true"></i><h3>Opportunities</h3><p>Jobs, internships, mentorship, business connect and couchsurfing.</p></div>
                        <div><i class="fa fa-newspaper-o" aria-hidden="true"></i><h3>Community Feed</h3><p>Posts, photos and updates from alumni, students and faculty.</p></div>
                        <div><i class="fa fa-calendar" aria-hidden="true"></i><h3>Events &amp; Chapters</h3><p>Reunions, campus events, chapters, nearby alumni and yearbook views.</p></div>
                    </div>
                </section>
            <?php elseif ($slug === 'team'): ?>
                <section class="dbit-card dbit-prose">
                    <span class="dbit-eyebrow">Portal administration</span>
                    <h2>People behind the portal</h2>
                    <p>Our portal administrators maintain the community, verify profiles and support alumni across batches.</p>
                    <?php if (empty($team)): ?>
                        <p class="dbit-empty-inline">Team information will be updated soon.</p>
                    <?php else: ?>
                        <div class="dbit-team-grid">
                            <?php foreach ($team as $member): ?>
                                <?php $memberName = $member->displayName ?: $member->username; ?>
                                <article class="dbit-team-card">
                                    <?= UserImage::widget(['user' => $member, 'width' => 76, 'link' => false, 'hideOnlineStatus' => true, 'imageOptions' => ['alt' => $memberName]]) ?>
                                    <strong><?= Html::encode($memberName) ?></strong>
                                    <small>Portal Administrator</small>
                                    <span>@<?= Html::encode($member->username) ?></span>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>
            <?php elseif ($slug === 'college'): ?>
                <section class="dbit-card dbit-prose">
                    <span class="dbit-eyebrow">Our institution</span>
                    <h2>Don Bosco Institute of Technology</h2>
                    <p>Don Bosco Institute of Technology (DBIT) is committed to nurturing technically strong, socially responsible and industry-ready professionals. The alumni community carries that mission forward through mentorship, innovation and service.</p>
                    <h3>Legacy of excellence</h3>
                    <p>From classrooms and laboratories to startups, boardrooms, public service and research, DBIT graduates continue to make a meaningful impact across sectors and geographies.</p>
                    <div class="dbit-quote-card">
                        <i class="fa fa-quote-left" aria-hidden="true"></i>
                        <p>Once a DBITian, always a DBITian. The portal keeps that bond alive across batches, cities and generations.</p>
                    </div>
                </section>
            <?php elseif ($slug === 'chairman'): ?>
                <section class="dbit-card dbit-prose">
                    <span class="dbit-eyebrow">From the Chairman's desk</span>
                    <h2>Building a stronger DBIT community</h2>
                    <p>Dear alumni, students and friends,</p>
                    <p>It gives me immense pride to see the DBIT family grow across the world. Your achievements reflect the values and foundation you received on campus, and your willingness to give back strengthens the institution for generations to come.</p>
                    <p>This portal is a shared space to reconnect, exchange ideas and create opportunities for one another. I invite every member of our community to join, participate and contribute.</p>
                    <p class="dbit-signoff">Warm regards,<br><strong>Chairman</strong><br>Don Bosco Institute of Technology</p>
                </section>
            <?php elseif ($slug === 'principal'): ?>
                <section class="dbit-card dbit-prose">
                    <span class="dbit-eyebrow">From the Principal's desk</span>
                    <h2>Learning never ends</h2>
                    <p>Dear alumni,</p>
                    <p>Our alumni are our proudest ambassadors. The curiosity and commitment you demonstrated at DBIT continue to shape your careers and communities. I encourage you to share your experiences with students and fellow graduates through mentorship, talks and internships.</p>
                    <p>We look forward to welcoming you back to campus and working together through the DBIT Alumni Portal.</p>
                    <p class="dbit-signoff">With best wishes,<br><strong>Principal</strong><br>Don Bosco Institute of Technology</p>
                </section>
            <?php elseif ($slug === 'help'): ?>
                <section class="dbit-card dbit-prose">
                    <span class="dbit-eyebrow">How do I</span>
                    <h2>Quick help for common tasks</h2>
                    <div class="dbit-help-grid">
                        <?php foreach ($helpTopics as [$icon, $title, $text]): ?>
                            <div class="dbit-help-item">
                                <span><i class="fa <?= Html::encode($icon) ?>" aria-hidden="true"></i></span>
                                <div><h3><?= Html::encode($title) ?></h3><p><?= Html::encode($text) ?></p></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="dbit-prose-cta">
                        <p>Still need help? Reach the portal administrators.</p>
                        <?= Html::a('<i class="fa fa-paper-plane" aria-hidden="true"></i> Contact Us', ['/alumni/contact'], ['class' => 'dbit-btn dbit-btn-navy']) ?>
                    </div>
                </section>
            <?php elseif ($slug === 'faqs'): ?>
                <section class="dbit-card dbit-prose">
                    <span class="dbit-eyebrow">Frequently asked questions</span>
                    <h2>Answers at a glance</h2>
                    <div class="dbit-faq-list">
                        <?php foreach ($faqs as $index => [$question, $answer]): ?>
                            <details class="dbit-faq-item" <?= $index === 0 ? 'open' : '' ?>>
                                <summary><?= Html::encode($question) ?><i class="fa fa-angle-down" aria-hidden="true"></i></summary>
                                <p><?= Html::encode($answer) ?></p>
                            </details>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php elseif ($slug === 'contact'): ?>
                <section class="dbit-card dbit-prose">
                    <span class="dbit-eyebrow">Reach out</span>
                    <h2>We are here to help</h2>
                    <p>For profile verification, technical issues, content corrections or partnership queries, write to the portal administrators.</p>
                    <div class="dbit-contact-block">
                        <div><i class="fa fa-envelope-o" aria-hidden="true"></i><span>Email</span>
                            <?php if (!empty($contactEmail)): ?>
                                <a href="mailto:<?= Html::encode($contactEmail) ?>"><?= Html::encode($contactEmail) ?></a>
                            <?php else: ?>
                                <strong>Use the contact form after signing in</strong>
                            <?php endif; ?>
                        </div>
                        <div><i class="fa fa-university" aria-hidden="true"></i><span>Institution</span><strong>Don Bosco Institute of Technology</strong></div>
                    </div>
                    <?php if (!$isGuest && !empty($contactEmail)): ?>
                        <a class="dbit-btn dbit-btn-accent" href="mailto:<?= Html::encode($contactEmail) ?>?subject=<?= rawurlencode('DBIT Alumni Portal Enquiry') ?>"><i class="fa fa-paper-plane" aria-hidden="true"></i> Email the Portal Team</a>
                    <?php endif; ?>
                </section>
            <?php else: ?>
                <section class="dbit-card dbit-prose"><h2><?= Html::encode($pageTitle) ?></h2></section>
            <?php endif; ?>
        </div>
    </div>
</div>
