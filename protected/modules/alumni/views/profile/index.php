<?php

use humhub\components\View;
use humhub\helpers\Html;
use humhub\modules\alumni\models\Education;
use humhub\modules\alumni\models\Member;
use humhub\modules\alumni\models\WorkExperience;
use humhub\modules\friendship\models\Friendship;
use humhub\modules\user\models\User;
use humhub\modules\user\widgets\Image as UserImage;
use humhub\modules\user\widgets\StreamViewer;
use yii\helpers\Url;

/** @var View $this */
/** @var User $user */
/** @var Member $member */
/** @var WorkExperience[] $workExperiences */
/** @var Education[] $educations */
/** @var int $networkCount */
/** @var User[] $connectedAlumni */
/** @var array $basicFields */
/** @var bool $isOwnProfile */
/** @var bool $isConnected */
/** @var bool $friendshipEnabled */
/** @var string $friendshipState */

$displayName = $user->displayName ?: $user->username;
$profileUrl = Url::to(['/alumni/profile/index', 'id' => (int) $user->id], true);
$graduationYear = $member->getGraduationYearValue();
$courseName = $member->getCourseName();
$departmentName = $member->department !== null ? (string) $member->department->name : '';
$locationLabel = $member->getLocationLabel();
$headline = trim(($member->designation ?: '') . ($member->designation && $member->company ? ' at ' : '') . ($member->company ?: ''));
$about = $user->profile !== null ? trim((string) $user->profile->about) : '';
$coreProfileUrl = $user->createUrl('/user/profile/home');
$experienceRows = array_filter([
    ['label' => 'Department', 'value' => $departmentName, 'icon' => 'fa-building-o'],
    ['label' => 'Course / Degree', 'value' => $courseName, 'icon' => 'fa-graduation-cap'],
    ['label' => 'Graduation Year', 'value' => $graduationYear ? 'Batch of ' . $graduationYear : '', 'icon' => 'fa-calendar-check-o'],
    ['label' => 'Year of Joining', 'value' => $member->joining_year ? (string) $member->joining_year : '', 'icon' => 'fa-calendar-plus-o'],
    ['label' => 'Role', 'value' => $member->getTypeLabel(), 'icon' => 'fa-id-badge'],
    ['label' => 'Current City', 'value' => (string) $member->current_city, 'icon' => 'fa-map-marker'],
    ['label' => 'Country', 'value' => (string) $member->country, 'icon' => 'fa-globe'],
    ['label' => 'Hometown', 'value' => (string) $member->hometown, 'icon' => 'fa-home'],
    ['label' => 'Alumni Chapter', 'value' => (string) $member->chapter, 'icon' => 'fa-users'],
    ['label' => 'Work Industry', 'value' => (string) $member->work_industry, 'icon' => 'fa-industry'],
    ['label' => 'Skills', 'value' => (string) $member->skills, 'icon' => 'fa-lightbulb-o'],
    ['label' => 'Other Institute', 'value' => (string) $member->other_institute, 'icon' => 'fa-university'],
    ['label' => 'Other Degree', 'value' => (string) $member->other_degree, 'icon' => 'fa-certificate'],
], static fn(array $row): bool => trim((string) $row['value']) !== '');
?>
<div class="dbit-page dbit-profile-page">
    <div class="dbit-profile-layout">
        <aside class="dbit-profile-side">
            <section class="dbit-card dbit-profile-hero-card">
                <div class="dbit-profile-cover" aria-hidden="true"><span class="dbit-profile-cover-mark">DBIT</span></div>
                <div class="dbit-profile-body">
                    <div class="dbit-profile-avatar-wrap">
                        <?= UserImage::widget([
                            'user' => $user,
                            'width' => 108,
                            'link' => false,
                            'hideOnlineStatus' => true,
                            'htmlOptions' => ['class' => 'dbit-profile-avatar'],
                            'imageOptions' => ['alt' => $displayName],
                        ]) ?>
                    </div>
                    <h1 class="dbit-profile-name"><?= Html::encode($displayName) ?></h1>
                    <p class="dbit-profile-handle">@<?= Html::encode($user->username) ?></p>
                    <?php if ($headline !== ''): ?>
                        <p class="dbit-profile-role"><?= Html::encode($headline) ?></p>
                    <?php endif; ?>
                    <div class="dbit-profile-tags">
                        <span class="dbit-chip dbit-chip-navy"><?= Html::encode($member->getTypeLabel()) ?></span>
                        <?php if ($member->verification_status === Member::VERIFICATION_VERIFIED): ?>
                            <span class="dbit-chip dbit-chip-verified"><i class="fa fa-check-circle" aria-hidden="true"></i> Verified Alumni</span>
                        <?php elseif ($member->verification_status === Member::VERIFICATION_UNVERIFIED): ?>
                            <span class="dbit-chip">Unverified</span>
                        <?php else: ?>
                            <span class="dbit-chip dbit-chip-danger">Verification Rejected</span>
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
                    </ul>

                    <div class="dbit-profile-actions">
                        <?php if ($isOwnProfile): ?>
                            <?= Html::a('<i class="fa fa-pencil" aria-hidden="true"></i> Edit Alumni Profile', ['/alumni/profile/edit'], ['class' => 'dbit-btn dbit-btn-navy dbit-btn-grow']) ?>
                        <?php else: ?>
                            <?php if ($friendshipEnabled): ?>
                                <?php if ($friendshipState === Friendship::STATE_FRIENDS): ?>
                                    <?= Html::beginForm(['/friendship/request/delete', 'userId' => (int) $user->id], 'post', ['class' => 'dbit-inline-form', 'data-dbit-confirm' => 'Remove ' . $displayName . ' from your network?']) ?>
                                        <button type="submit" class="dbit-btn dbit-btn-success dbit-btn-grow"><i class="fa fa-check" aria-hidden="true"></i> In Your Network</button>
                                    <?= Html::endForm() ?>
                                <?php elseif ($friendshipState === Friendship::STATE_REQUEST_SENT): ?>
                                    <?= Html::beginForm(['/friendship/request/delete', 'userId' => (int) $user->id], 'post', ['class' => 'dbit-inline-form', 'data-dbit-confirm' => 'Cancel your network request?']) ?>
                                        <button type="submit" class="dbit-btn dbit-btn-outline dbit-btn-grow"><i class="fa fa-clock-o" aria-hidden="true"></i> Request Pending</button>
                                    <?= Html::endForm() ?>
                                <?php elseif ($friendshipState === Friendship::STATE_REQUEST_RECEIVED): ?>
                                    <?= Html::beginForm(['/friendship/request/add', 'userId' => (int) $user->id], 'post', ['class' => 'dbit-inline-form']) ?>
                                        <button type="submit" class="dbit-btn dbit-btn-navy dbit-btn-grow"><i class="fa fa-user-plus" aria-hidden="true"></i> Accept Network Request</button>
                                    <?= Html::endForm() ?>
                                    <?= Html::beginForm(['/friendship/request/delete', 'userId' => (int) $user->id], 'post', ['class' => 'dbit-inline-form', 'data-dbit-confirm' => 'Decline this network request?']) ?>
                                        <button type="submit" class="dbit-btn dbit-btn-outline dbit-btn-grow">Decline</button>
                                    <?= Html::endForm() ?>
                                <?php else: ?>
                                    <?= Html::beginForm(['/friendship/request/add', 'userId' => (int) $user->id], 'post', ['class' => 'dbit-inline-form']) ?>
                                        <button type="submit" class="dbit-btn dbit-btn-navy dbit-btn-grow"><i class="fa fa-user-plus" aria-hidden="true"></i> Add to Network</button>
                                    <?= Html::endForm() ?>
                                <?php endif; ?>
                            <?php endif; ?>
                            <?= Html::a('<i class="fa fa-envelope-o" aria-hidden="true"></i> Send Message', ['/alumni/messages/compose', 'to' => (int) $user->id], ['class' => 'dbit-btn dbit-btn-accent dbit-btn-grow']) ?>
                        <?php endif; ?>
                    </div>

                    <div class="dbit-profile-actions dbit-profile-actions-secondary">
                        <div class="dropdown">
                            <button type="button" class="dbit-btn dbit-btn-outline dbit-btn-grow" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fa fa-ellipsis-h" aria-hidden="true"></i> More Actions
                            </button>
                            <ul class="dropdown-menu dbit-dropdown-menu">
                                <li><?= Html::a('<i class="fa fa-user-o" aria-hidden="true"></i> HumHub Profile', $coreProfileUrl, ['class' => 'dropdown-item']) ?></li>
                                <?php if ($isOwnProfile): ?>
                                    <li><?= Html::a('<i class="fa fa-cog" aria-hidden="true"></i> Account Settings', ['/user/account/edit'], ['class' => 'dropdown-item']) ?></li>
                                <?php endif; ?>
                                <li><button type="button" class="dropdown-item" data-dbit-copy="<?= Html::encode($profileUrl) ?>"><i class="fa fa-link" aria-hidden="true"></i> Copy Profile Link</button></li>
                                <li><?= Html::a('<i class="fa fa-users" aria-hidden="true"></i> Back to Directory', ['/alumni/directory/index'], ['class' => 'dropdown-item']) ?></li>
                            </ul>
                        </div>
                    </div>

                    <div class="dbit-profile-stats">
                        <a href="<?= Html::encode(Url::to(['/alumni/profile/network', 'id' => (int) $user->id])) ?>">
                            <strong><?= (int) $networkCount ?></strong><span>Network</span>
                        </a>
                        <a href="#work-experience">
                            <strong><?= count($workExperiences) ?></strong><span>Experience</span>
                        </a>
                        <a href="#education">
                            <strong><?= count($educations) ?></strong><span>Education</span>
                        </a>
                    </div>
                </div>
            </section>

            <section class="dbit-card dbit-info-card" aria-labelledby="dbit-basic-info-heading">
                <div class="dbit-card-head">
                    <h2 id="dbit-basic-info-heading">Basic Information</h2>
                    <?php if ($isOwnProfile): ?>
                        <?= Html::a('Edit', ['/alumni/profile/edit'], ['class' => 'dbit-link']) ?>
                    <?php endif; ?>
                </div>
                <?php if ($about !== ''): ?>
                    <div class="dbit-about-block">
                        <span class="dbit-label">About</span>
                        <p><?= nl2br(Html::encode($about)) ?></p>
                    </div>
                <?php endif; ?>
                <?php if (empty($basicFields) && $about === ''): ?>
                    <p class="dbit-empty-inline">No basic information has been shared yet.</p>
                <?php elseif (!empty($basicFields)): ?>
                    <dl class="dbit-info-list">
                        <?php foreach ($basicFields as $field): ?>
                            <div>
                                <dt><?= Html::encode($field['title']) ?></dt>
                                <dd><?= $field['value'] /* encoded by ProfileField::getUserValue */ ?></dd>
                            </div>
                        <?php endforeach; ?>
                    </dl>
                <?php endif; ?>
            </section>

            <section class="dbit-card dbit-network-card" aria-labelledby="dbit-network-heading">
                <div class="dbit-card-head">
                    <h2 id="dbit-network-heading">Network <span class="dbit-count-pill"><?= (int) $networkCount ?></span></h2>
                    <?php if ($networkCount > 0): ?>
                        <?= Html::a('See All', ['/alumni/profile/network', 'id' => (int) $user->id], ['class' => 'dbit-link']) ?>
                    <?php endif; ?>
                </div>
                <?php if (empty($connectedAlumni)): ?>
                    <p class="dbit-empty-inline">No network connections yet. Connect with batchmates to grow this alumni network.</p>
                <?php else: ?>
                    <ul class="dbit-network-list">
                        <?php foreach ($connectedAlumni as $connection): ?>
                            <?php
                            $connectionName = $connection->displayName ?: $connection->username;
                            $connectionUrl = Url::to(['/alumni/profile/index', 'id' => (int) $connection->id]);
                            ?>
                            <li>
                                <?= UserImage::widget([
                                    'user' => $connection,
                                    'width' => 44,
                                    'link' => $connectionUrl,
                                    'hideOnlineStatus' => true,
                                ]) ?>
                                <div class="dbit-network-copy">
                                    <a href="<?= Html::encode($connectionUrl) ?>"><?= Html::encode($connectionName) ?></a>
                                    <small><?= Html::encode($connection->displayNameSub !== '' ? $connection->displayNameSub : '@' . $connection->username) ?></small>
                                </div>
                                <?php if ((int) $connection->id !== (int) Yii::$app->user->id): ?>
                                    <?= Html::a('<i class="fa fa-envelope-o" aria-hidden="true"></i>', ['/alumni/messages/compose', 'to' => (int) $connection->id], [
                                        'class' => 'dbit-icon-link',
                                        'aria-label' => 'Message ' . $connectionName,
                                        'title' => 'Message ' . $connectionName,
                                    ]) ?>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        </aside>

        <div class="dbit-profile-main">
            <section class="dbit-card" aria-labelledby="dbit-dbit-exp-heading">
                <div class="dbit-card-head">
                    <div>
                        <span class="dbit-eyebrow">Alumni record</span>
                        <h2 id="dbit-dbit-exp-heading">DBIT Related Experience</h2>
                    </div>
                </div>
                <?php if (empty($experienceRows)): ?>
                    <div class="dbit-empty-state dbit-empty-compact">
                        <div class="dbit-empty-icon"><i class="fa fa-graduation-cap" aria-hidden="true"></i></div>
                        <p>No DBIT-related details have been added yet.</p>
                        <?php if ($isOwnProfile): ?>
                            <?= Html::a('Complete Your Profile', ['/alumni/profile/edit'], ['class' => 'dbit-btn dbit-btn-navy dbit-btn-sm']) ?>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="dbit-experience-grid">
                        <?php foreach ($experienceRows as $row): ?>
                            <div class="dbit-experience-item">
                                <span class="dbit-experience-icon"><i class="fa <?= Html::encode($row['icon']) ?>" aria-hidden="true"></i></span>
                                <div>
                                    <span class="dbit-label"><?= Html::encode($row['label']) ?></span>
                                    <strong><?= Html::encode($row['value']) ?></strong>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <section class="dbit-card" id="work-experience" aria-labelledby="dbit-work-heading">
                <div class="dbit-card-head">
                    <div>
                        <span class="dbit-eyebrow">Career</span>
                        <h2 id="dbit-work-heading">Work Experience</h2>
                    </div>
                    <?php if ($isOwnProfile): ?>
                        <?= Html::a('<i class="fa fa-plus" aria-hidden="true"></i> Add Experience', ['/alumni/profile/edit'], ['class' => 'dbit-btn dbit-btn-outline dbit-btn-sm']) ?>
                    <?php endif; ?>
                </div>
                <?php if (empty($workExperiences)): ?>
                    <div class="dbit-empty-state dbit-empty-compact">
                        <div class="dbit-empty-icon"><i class="fa fa-briefcase" aria-hidden="true"></i></div>
                        <p>No work experience has been added<?= $isOwnProfile ? ' yet' : '' ?>.</p>
                        <?php if ($isOwnProfile): ?>
                            <?= Html::a('Add Work Experience', ['/alumni/profile/edit'], ['class' => 'dbit-btn dbit-btn-navy dbit-btn-sm']) ?>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <ol class="dbit-timeline">
                        <?php foreach ($workExperiences as $work): ?>
                            <li>
                                <span class="dbit-timeline-dot" aria-hidden="true"><i class="fa fa-briefcase"></i></span>
                                <div class="dbit-timeline-content">
                                    <div class="dbit-timeline-head">
                                        <div>
                                            <h3><?= Html::encode($work->designation) ?></h3>
                                            <p class="dbit-timeline-org"><?= Html::encode($work->company) ?></p>
                                        </div>
                                        <span class="dbit-date-pill"><?= Html::encode($work->getPeriodLabel() ?: 'Present') ?></span>
                                    </div>
                                    <?php if ($work->location || $work->industry): ?>
                                        <p class="dbit-timeline-meta">
                                            <?php if ($work->location): ?><span><i class="fa fa-map-marker" aria-hidden="true"></i> <?= Html::encode($work->location) ?></span><?php endif; ?>
                                            <?php if ($work->industry): ?><span><i class="fa fa-industry" aria-hidden="true"></i> <?= Html::encode($work->industry) ?></span><?php endif; ?>
                                        </p>
                                    <?php endif; ?>
                                    <?php if ($work->description): ?>
                                        <p class="dbit-timeline-desc"><?= nl2br(Html::encode($work->description)) ?></p>
                                    <?php endif; ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>
            </section>

            <section class="dbit-card" id="education" aria-labelledby="dbit-education-heading">
                <div class="dbit-card-head">
                    <div>
                        <span class="dbit-eyebrow">Academics</span>
                        <h2 id="dbit-education-heading">Education</h2>
                    </div>
                    <?php if ($isOwnProfile): ?>
                        <?= Html::a('<i class="fa fa-plus" aria-hidden="true"></i> Add Education', ['/alumni/profile/edit'], ['class' => 'dbit-btn dbit-btn-outline dbit-btn-sm']) ?>
                    <?php endif; ?>
                </div>
                <?php if (empty($educations)): ?>
                    <div class="dbit-empty-state dbit-empty-compact">
                        <div class="dbit-empty-icon"><i class="fa fa-graduation-cap" aria-hidden="true"></i></div>
                        <p>No additional education has been added<?= $isOwnProfile ? ' yet' : '' ?>.</p>
                        <?php if ($isOwnProfile): ?>
                            <?= Html::a('Add Education', ['/alumni/profile/edit'], ['class' => 'dbit-btn dbit-btn-navy dbit-btn-sm']) ?>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <ol class="dbit-timeline">
                        <?php foreach ($educations as $education): ?>
                            <li>
                                <span class="dbit-timeline-dot" aria-hidden="true"><i class="fa fa-graduation-cap"></i></span>
                                <div class="dbit-timeline-content">
                                    <div class="dbit-timeline-head">
                                        <div>
                                            <h3><?= Html::encode($education->degree) ?><?= $education->field_of_study ? ' · ' . Html::encode($education->field_of_study) : '' ?></h3>
                                            <p class="dbit-timeline-org"><?= Html::encode($education->institute) ?></p>
                                        </div>
                                        <span class="dbit-date-pill"><?= Html::encode($education->getPeriodLabel() ?: 'Completed') ?></span>
                                    </div>
                                    <?php if ($education->description): ?>
                                        <p class="dbit-timeline-desc"><?= nl2br(Html::encode($education->description)) ?></p>
                                    <?php endif; ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>
            </section>

            <section class="dbit-card dbit-profile-activity" aria-labelledby="dbit-profile-activity-heading">
                <div class="dbit-card-head">
                    <div>
                        <span class="dbit-eyebrow">Posts & updates</span>
                        <h2 id="dbit-profile-activity-heading">Activity</h2>
                    </div>
                    <?= Html::a('View HumHub Profile', $coreProfileUrl, ['class' => 'dbit-link']) ?>
                </div>
                <div class="dbit-stream-wrap">
                    <?= StreamViewer::widget([
                        'id' => 'dbitProfileStream',
                        'contentContainer' => $user,
                        'options' => ['class' => 'dbit-stream'],
                        'showFilters' => false,
                        'messageStreamEmpty' => $isOwnProfile
                            ? '<b>Your activity stream is empty.</b><br>Share an update from your dashboard to get started.'
                            : '<b>No public activity yet.</b>',
                    ]) ?>
                </div>
            </section>
        </div>
    </div>
</div>
