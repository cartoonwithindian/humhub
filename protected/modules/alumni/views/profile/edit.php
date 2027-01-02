<?php

use humhub\components\View;
use humhub\helpers\Html;
use humhub\libs\Iso3166Codes;
use humhub\modules\alumni\models\Course;
use humhub\modules\alumni\models\Department;
use humhub\modules\alumni\models\Education;
use humhub\modules\alumni\models\GraduationYear;
use humhub\modules\alumni\models\Member;
use humhub\modules\alumni\models\WorkExperience;
use humhub\modules\user\models\Profile;
use humhub\modules\user\models\User;
use humhub\modules\user\widgets\Image as UserImage;
use yii\helpers\ArrayHelper;

/** @var View $this */
/** @var User $user */
/** @var Profile $profile */
/** @var Member $member */
/** @var array $profileFieldLimits */
/** @var WorkExperience[] $workExperiences */
/** @var Education[] $educations */
/** @var Department[] $departments */
/** @var Course[] $courses */
/** @var GraduationYear[] $years */
/** @var WorkExperience $newWork */
/** @var Education $newEducation */

$displayName = $user->displayName ?: $user->username;
$memberTypes = [
    Member::TYPE_STUDENT => 'Student',
    Member::TYPE_ALUMNI => 'Alumni',
    Member::TYPE_FACULTY => 'Faculty',
];
$departmentOptions = ArrayHelper::map($departments, 'id', 'name');
$courseOptions = ArrayHelper::map($courses, 'id', 'name');
$yearOptions = ArrayHelper::map($years, 'id', 'year');
$countryOptions = Iso3166Codes::$countries;
$countryCodes = ['IN' => 'India'] + $countryOptions;
$profileMaxLength = static function (string $internalName) use ($profileFieldLimits): int {
    $limit = (int) ($profileFieldLimits[$internalName] ?? 255);
    return $limit > 0 ? $limit : 255;
};
?>
<div class="dbit-page dbit-edit-profile-page">
    <header class="dbit-page-head">
        <div>
            <span class="dbit-eyebrow">Your alumni record</span>
            <h1>Edit Alumni Profile</h1>
            <p>Keep your DBIT details up to date so batchmates can find and connect with you.</p>
        </div>
        <div class="dbit-page-actions">
            <?= Html::a('<i class="fa fa-eye" aria-hidden="true"></i> View Profile', ['/alumni/profile/index', 'id' => (int) $user->id], ['class' => 'dbit-btn dbit-btn-outline']) ?>
            <?= Html::a('<i class="fa fa-cog" aria-hidden="true"></i> Account Settings', ['/user/account/edit'], ['class' => 'dbit-btn dbit-btn-outline']) ?>
        </div>
    </header>

    <div class="dbit-edit-layout">
        <aside class="dbit-edit-side">
            <section class="dbit-card dbit-edit-profile-summary">
                <?= UserImage::widget([
                    'user' => $user,
                    'width' => 96,
                    'link' => false,
                    'hideOnlineStatus' => true,
                    'imageOptions' => ['alt' => $displayName],
                ]) ?>
                <h2><?= Html::encode($displayName) ?></h2>
                <p>@<?= Html::encode($user->username) ?></p>
                <?= Html::a('<i class="fa fa-camera" aria-hidden="true"></i> Change Profile Photo', ['/user/account/edit'], ['class' => 'dbit-btn dbit-btn-outline dbit-btn-sm']) ?>
                <ul class="dbit-edit-tips">
                    <li><i class="fa fa-check" aria-hidden="true"></i> Complete all sections to strengthen your profile.</li>
                    <li><i class="fa fa-check" aria-hidden="true"></i> Use your current city and chapter to appear in Nearby and Chapters.</li>
                    <li><i class="fa fa-lock" aria-hidden="true"></i> Phone numbers and private contact fields stay private.</li>
                </ul>
            </section>
        </aside>

        <div class="dbit-edit-main">
            <?= Html::errorSummary([$member, $profile], ['class' => 'dbit-alert dbit-alert-danger']) ?>

            <section class="dbit-card">
                <div class="dbit-card-head">
                    <div>
                        <span class="dbit-eyebrow">Personal</span>
                        <h2>Basic Details</h2>
                    </div>
                </div>
                <?= Html::beginForm(['/alumni/profile/edit'], 'post', ['class' => 'dbit-form']) ?>
                    <input type="hidden" name="operation" value="save_profile">
                    <div class="dbit-form-grid">
                        <div class="dbit-field">
                            <label for="profile-firstname">First Name</label>
                            <input class="dbit-input" type="text" id="profile-firstname" name="Profile[firstname]" value="<?= Html::encode((string) $profile->firstname) ?>" maxlength="<?= $profileMaxLength('firstname') ?>">
                            <?= Html::error($profile, 'firstname', ['class' => 'dbit-field-error']) ?>
                        </div>
                        <div class="dbit-field">
                            <label for="profile-lastname">Last Name</label>
                            <input class="dbit-input" type="text" id="profile-lastname" name="Profile[lastname]" value="<?= Html::encode((string) $profile->lastname) ?>" maxlength="<?= $profileMaxLength('lastname') ?>">
                            <?= Html::error($profile, 'lastname', ['class' => 'dbit-field-error']) ?>
                        </div>
                        <div class="dbit-field">
                            <label for="profile-title">Professional Headline</label>
                            <input class="dbit-input" type="text" id="profile-title" name="Profile[title]" value="<?= Html::encode((string) $profile->title) ?>" maxlength="<?= $profileMaxLength('title') ?>" placeholder="e.g. Software Engineer">
                            <?= Html::error($profile, 'title', ['class' => 'dbit-field-error']) ?>
                        </div>
                        <div class="dbit-field">
                            <label for="profile-city">City (HumHub Profile)</label>
                            <input class="dbit-input" type="text" id="profile-city" name="Profile[city]" value="<?= Html::encode((string) $profile->city) ?>" maxlength="<?= $profileMaxLength('city') ?>">
                            <?= Html::error($profile, 'city', ['class' => 'dbit-field-error']) ?>
                        </div>
                        <div class="dbit-field">
                            <label for="profile-country">Country (HumHub Profile)</label>
                            <?php $profileCountry = (string) $profile->country; ?>
                            <select class="dbit-input" id="profile-country" name="Profile[country]">
                                <option value="">Select country</option>
                                <?php foreach ($countryCodes as $code => $label): ?>
                                    <option value="<?= Html::encode((string) $code) ?>"<?= strtoupper($profileCountry) === strtoupper((string) $code) ? ' selected' : '' ?>><?= Html::encode((string) $label) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?= Html::error($profile, 'country', ['class' => 'dbit-field-error']) ?>
                        </div>
                        <div class="dbit-field">
                            <label for="profile-birthday">Birthday</label>
                            <input class="dbit-input" type="date" id="profile-birthday" name="Profile[birthday]" value="<?= Html::encode((string) $profile->birthday) ?>">
                            <?= Html::error($profile, 'birthday', ['class' => 'dbit-field-error']) ?>
                        </div>
                        <div class="dbit-field dbit-field-full">
                            <label for="profile-about">About You</label>
                            <textarea class="dbit-input" id="profile-about" name="Profile[about]" rows="4" maxlength="2000" placeholder="Tell the DBIT community about your journey, interests and how you would like to connect."><?= Html::encode((string) $profile->about) ?></textarea>
                            <?= Html::error($profile, 'about', ['class' => 'dbit-field-error']) ?>
                        </div>
                    </div>

                    <hr class="dbit-divider">

                    <div class="dbit-card-head dbit-card-head-tight">
                        <div>
                            <span class="dbit-eyebrow">DBIT & Career</span>
                            <h2>Alumni Details</h2>
                        </div>
                    </div>
                    <div class="dbit-form-grid">
                        <div class="dbit-field">
                            <label for="member-type">Role</label>
                            <div class="dbit-input" id="member-type" aria-readonly="true"><?= Html::encode($memberTypes[$member->member_type] ?? $member->getTypeLabel()) ?></div>
                            <small class="dbit-field-hint">Role and verification status are managed by administrators.</small>
                        </div>
                        <div class="dbit-field">
                            <label for="member-department">Department</label>
                            <?= Html::activeDropDownList($member, 'department_id', $departmentOptions, ['prompt' => 'Select department', 'class' => 'dbit-input', 'id' => 'member-department']) ?>
                            <?= Html::error($member, 'department_id', ['class' => 'dbit-field-error']) ?>
                        </div>
                        <div class="dbit-field">
                            <label for="member-course">Course / Degree</label>
                            <?= Html::activeDropDownList($member, 'course_id', $courseOptions, ['prompt' => 'Select course', 'class' => 'dbit-input', 'id' => 'member-course']) ?>
                            <?= Html::error($member, 'course_id', ['class' => 'dbit-field-error']) ?>
                        </div>
                        <div class="dbit-field">
                            <label for="member-graduation">Graduation Year</label>
                            <?= Html::activeDropDownList($member, 'graduation_year_id', $yearOptions, ['prompt' => 'Select year', 'class' => 'dbit-input', 'id' => 'member-graduation']) ?>
                            <?= Html::error($member, 'graduation_year_id', ['class' => 'dbit-field-error']) ?>
                        </div>
                        <div class="dbit-field">
                            <label for="member-joining">Year of Joining</label>
                            <input class="dbit-input" type="number" id="member-joining" name="Member[joining_year]" value="<?= Html::encode((string) $member->joining_year) ?>" min="1940" max="2040" placeholder="e.g. 2012">
                            <?= Html::error($member, 'joining_year', ['class' => 'dbit-field-error']) ?>
                        </div>
                        <div class="dbit-field">
                            <label for="member-city">Current City</label>
                            <input class="dbit-input" type="text" id="member-city" name="Member[current_city]" value="<?= Html::encode((string) $member->current_city) ?>" maxlength="120" placeholder="e.g. New Delhi">
                            <?= Html::error($member, 'current_city', ['class' => 'dbit-field-error']) ?>
                        </div>
                        <div class="dbit-field">
                            <label for="member-country">Country</label>
                            <input class="dbit-input" type="text" id="member-country" name="Member[country]" value="<?= Html::encode((string) $member->country) ?>" maxlength="120" placeholder="e.g. India">
                            <?= Html::error($member, 'country', ['class' => 'dbit-field-error']) ?>
                        </div>
                        <div class="dbit-field">
                            <label for="member-hometown">Hometown</label>
                            <input class="dbit-input" type="text" id="member-hometown" name="Member[hometown]" value="<?= Html::encode((string) $member->hometown) ?>" maxlength="120">
                            <?= Html::error($member, 'hometown', ['class' => 'dbit-field-error']) ?>
                        </div>
                        <div class="dbit-field">
                            <label for="member-chapter">Alumni Chapter</label>
                            <input class="dbit-input" type="text" id="member-chapter" name="Member[chapter]" value="<?= Html::encode((string) $member->chapter) ?>" maxlength="150" placeholder="e.g. Delhi NCR Chapter">
                            <?= Html::error($member, 'chapter', ['class' => 'dbit-field-error']) ?>
                        </div>
                        <div class="dbit-field">
                            <label for="member-company">Company</label>
                            <input class="dbit-input" type="text" id="member-company" name="Member[company]" value="<?= Html::encode((string) $member->company) ?>" maxlength="190">
                            <?= Html::error($member, 'company', ['class' => 'dbit-field-error']) ?>
                        </div>
                        <div class="dbit-field">
                            <label for="member-designation">Designation</label>
                            <input class="dbit-input" type="text" id="member-designation" name="Member[designation]" value="<?= Html::encode((string) $member->designation) ?>" maxlength="190">
                            <?= Html::error($member, 'designation', ['class' => 'dbit-field-error']) ?>
                        </div>
                        <div class="dbit-field">
                            <label for="member-industry">Work Industry</label>
                            <input class="dbit-input" type="text" id="member-industry" name="Member[work_industry]" value="<?= Html::encode((string) $member->work_industry) ?>" maxlength="150" placeholder="e.g. Information Technology">
                            <?= Html::error($member, 'work_industry', ['class' => 'dbit-field-error']) ?>
                        </div>
                        <div class="dbit-field dbit-field-full">
                            <label for="member-skills">Skills</label>
                            <textarea class="dbit-input" id="member-skills" name="Member[skills]" rows="2" maxlength="2000" placeholder="Comma-separated, e.g. Product Strategy, Python, Public Speaking"><?= Html::encode((string) $member->skills) ?></textarea>
                            <?= Html::error($member, 'skills', ['class' => 'dbit-field-error']) ?>
                        </div>
                        <div class="dbit-field">
                            <label for="member-other-institute">Other Institute</label>
                            <input class="dbit-input" type="text" id="member-other-institute" name="Member[other_institute]" value="<?= Html::encode((string) $member->other_institute) ?>" maxlength="190">
                            <?= Html::error($member, 'other_institute', ['class' => 'dbit-field-error']) ?>
                        </div>
                        <div class="dbit-field">
                            <label for="member-other-degree">Other Degree</label>
                            <input class="dbit-input" type="text" id="member-other-degree" name="Member[other_degree]" value="<?= Html::encode((string) $member->other_degree) ?>" maxlength="190">
                            <?= Html::error($member, 'other_degree', ['class' => 'dbit-field-error']) ?>
                        </div>
                    </div>
                    <div class="dbit-form-actions">
                        <?= Html::submitButton('<i class="fa fa-save" aria-hidden="true"></i> Save Profile', ['class' => 'dbit-btn dbit-btn-accent']) ?>
                        <?= Html::a('Cancel', ['/alumni/profile/index', 'id' => (int) $user->id], ['class' => 'dbit-btn dbit-btn-light']) ?>
                    </div>
                <?= Html::endForm() ?>
            </section>

            <section class="dbit-card" id="edit-work-experience">
                <div class="dbit-card-head">
                    <div>
                        <span class="dbit-eyebrow">Career history</span>
                        <h2>Work Experience</h2>
                    </div>
                </div>
                <?php if (empty($workExperiences)): ?>
                    <p class="dbit-empty-inline">No work experience added yet. Add your current role below.</p>
                <?php else: ?>
                    <ul class="dbit-edit-list">
                        <?php foreach ($workExperiences as $work): ?>
                            <li>
                                <div>
                                    <strong><?= Html::encode($work->designation) ?></strong>
                                    <span><?= Html::encode($work->company) ?><?= $work->getPeriodLabel() ? ' · ' . Html::encode($work->getPeriodLabel()) : '' ?></span>
                                </div>
                                <?= Html::beginForm(['/alumni/profile/edit'], 'post', ['data-dbit-confirm' => 'Remove this work experience?']) ?>
                                    <input type="hidden" name="operation" value="delete_work">
                                    <input type="hidden" name="id" value="<?= (int) $work->id ?>">
                                    <button type="submit" class="dbit-icon-btn dbit-icon-btn-danger" aria-label="Remove work experience at <?= Html::encode($work->company) ?>"><i class="fa fa-trash" aria-hidden="true"></i></button>
                                <?= Html::endForm() ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <div class="dbit-subsection">
                    <h3>Add Work Experience</h3>
                    <?= Html::beginForm(['/alumni/profile/edit'], 'post', ['class' => 'dbit-form']) ?>
                        <input type="hidden" name="operation" value="add_work">
                        <div class="dbit-form-grid">
                            <div class="dbit-field">
                                <label for="work-company">Company / Organisation</label>
                                <input class="dbit-input" type="text" id="work-company" name="WorkExperience[company]" required maxlength="190">
                            </div>
                            <div class="dbit-field">
                                <label for="work-designation">Designation</label>
                                <input class="dbit-input" type="text" id="work-designation" name="WorkExperience[designation]" required maxlength="190">
                            </div>
                            <div class="dbit-field">
                                <label for="work-industry">Industry</label>
                                <input class="dbit-input" type="text" id="work-industry" name="WorkExperience[industry]" maxlength="150">
                            </div>
                            <div class="dbit-field">
                                <label for="work-location">Location</label>
                                <input class="dbit-input" type="text" id="work-location" name="WorkExperience[location]" maxlength="150">
                            </div>
                            <div class="dbit-field">
                                <label for="work-start">Start Year</label>
                                <input class="dbit-input" type="number" id="work-start" name="WorkExperience[start_year]" min="1940" max="2040" placeholder="e.g. 2019">
                            </div>
                            <div class="dbit-field">
                                <label for="work-end">End Year</label>
                                <input class="dbit-input" type="number" id="work-end" name="WorkExperience[end_year]" min="1940" max="2040" placeholder="Leave blank if current">
                            </div>
                            <div class="dbit-field dbit-field-full">
                                <label class="dbit-check"><input type="checkbox" name="WorkExperience[is_current]" value="1"> I currently work here</label>
                            </div>
                            <div class="dbit-field dbit-field-full">
                                <label for="work-description">Description</label>
                                <textarea class="dbit-input" id="work-description" name="WorkExperience[description]" rows="2" maxlength="2000"></textarea>
                            </div>
                        </div>
                        <?= Html::submitButton('<i class="fa fa-plus" aria-hidden="true"></i> Add Work Experience', ['class' => 'dbit-btn dbit-btn-navy']) ?>
                    <?= Html::endForm() ?>
                </div>
            </section>

            <section class="dbit-card" id="edit-education">
                <div class="dbit-card-head">
                    <div>
                        <span class="dbit-eyebrow">Academics</span>
                        <h2>Education</h2>
                    </div>
                </div>
                <?php if (empty($educations)): ?>
                    <p class="dbit-empty-inline">No additional education added yet.</p>
                <?php else: ?>
                    <ul class="dbit-edit-list">
                        <?php foreach ($educations as $education): ?>
                            <li>
                                <div>
                                    <strong><?= Html::encode($education->degree) ?><?= $education->field_of_study ? ' · ' . Html::encode($education->field_of_study) : '' ?></strong>
                                    <span><?= Html::encode($education->institute) ?><?= $education->getPeriodLabel() ? ' · ' . Html::encode($education->getPeriodLabel()) : '' ?></span>
                                </div>
                                <?= Html::beginForm(['/alumni/profile/edit'], 'post', ['data-dbit-confirm' => 'Remove this education entry?']) ?>
                                    <input type="hidden" name="operation" value="delete_education">
                                    <input type="hidden" name="id" value="<?= (int) $education->id ?>">
                                    <button type="submit" class="dbit-icon-btn dbit-icon-btn-danger" aria-label="Remove education at <?= Html::encode($education->institute) ?>"><i class="fa fa-trash" aria-hidden="true"></i></button>
                                <?= Html::endForm() ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <div class="dbit-subsection">
                    <h3>Add Education</h3>
                    <?= Html::beginForm(['/alumni/profile/edit'], 'post', ['class' => 'dbit-form']) ?>
                        <input type="hidden" name="operation" value="add_education">
                        <div class="dbit-form-grid">
                            <div class="dbit-field">
                                <label for="edu-institute">Institute / University</label>
                                <input class="dbit-input" type="text" id="edu-institute" name="Education[institute]" required maxlength="190">
                            </div>
                            <div class="dbit-field">
                                <label for="edu-degree">Degree</label>
                                <input class="dbit-input" type="text" id="edu-degree" name="Education[degree]" required maxlength="190">
                            </div>
                            <div class="dbit-field">
                                <label for="edu-field">Field of Study</label>
                                <input class="dbit-input" type="text" id="edu-field" name="Education[field_of_study]" maxlength="190">
                            </div>
                            <div class="dbit-field">
                                <label for="edu-start">Start Year</label>
                                <input class="dbit-input" type="number" id="edu-start" name="Education[start_year]" min="1940" max="2040">
                            </div>
                            <div class="dbit-field">
                                <label for="edu-end">End Year</label>
                                <input class="dbit-input" type="number" id="edu-end" name="Education[end_year]" min="1940" max="2040">
                            </div>
                            <div class="dbit-field dbit-field-full">
                                <label for="edu-description">Description</label>
                                <textarea class="dbit-input" id="edu-description" name="Education[description]" rows="2" maxlength="2000"></textarea>
                            </div>
                        </div>
                        <?= Html::submitButton('<i class="fa fa-plus" aria-hidden="true"></i> Add Education', ['class' => 'dbit-btn dbit-btn-navy']) ?>
                    <?= Html::endForm() ?>
                </div>
            </section>
        </div>
    </div>
</div>
