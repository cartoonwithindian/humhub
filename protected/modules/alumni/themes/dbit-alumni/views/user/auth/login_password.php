<?php

use humhub\components\View;
use humhub\helpers\Html;
use humhub\modules\user\models\forms\LoginPassword;
use humhub\widgets\bootstrap\Button;
use humhub\widgets\bootstrap\Link;
use humhub\widgets\form\ActiveForm;
use humhub\widgets\LanguageChooser;
use humhub\widgets\SiteLogo;

$this->pageTitle = Yii::t('UserModule.auth', 'Sign In');

/* @var $this View */
/* @var $model LoginPassword */
/* @var $passwordRecoveryRoute string|array|null */
/* @var $signUpAllowed bool */

?>
<div id="user-auth-login" class="dbit-auth-shell">
    <section class="dbit-auth-hero" aria-label="<?= Html::encode(Yii::t('base', 'Welcome')) ?>">
        <?= SiteLogo::widget(['place' => SiteLogo::PLACE_LOGIN]) ?>

        <div class="dbit-auth-hero-copy">
            <span class="dbit-auth-eyebrow">DBIT Alumni Network</span>
            <h1><?= Yii::t('UserModule.auth', 'Welcome back') ?></h1>
            <p><?= Yii::t('UserModule.auth', 'Your alumni network is ready. Sign in to continue to your dashboard, clubs and messages.') ?></p>
            <ul class="dbit-auth-features">
                <li>
                    <i class="fa fa-graduation-cap" aria-hidden="true"></i>
                    <span><?= Yii::t('UserModule.auth', 'Stay connected with alumni, students and faculty') ?></span>
                </li>
                <li>
                    <i class="fa fa-users" aria-hidden="true"></i>
                    <span><?= Yii::t('UserModule.auth', 'Participate in official clubs and committees') ?></span>
                </li>
                <li>
                    <i class="fa fa-bell" aria-hidden="true"></i>
                    <span><?= Yii::t('UserModule.auth', 'Follow updates, messages and campus activity') ?></span>
                </li>
            </ul>
        </div>

        <div class="dbit-auth-hero-foot">DBIT Alumni Portal</div>
    </section>

    <section class="dbit-auth-panel" aria-label="<?= Html::encode(Yii::t('UserModule.auth', 'Sign In')) ?>">
        <div class="dbit-auth-card animated bounceIn" id="login-form">
            <h2 class="dbit-auth-title"><?= Yii::t('UserModule.auth', 'Sign In') ?></h2>
            <p class="dbit-auth-subtitle"><?= Yii::t('UserModule.auth', 'Enter your password to continue.') ?></p>

            <?php $form = ActiveForm::begin(['id' => 'account-login-form', 'enableClientValidation' => false]) ?>
                <div class="d-flex align-items-baseline gap-1 mb-3 text-nowrap dbit-auth-user">
                    <?= Yii::t('UserModule.auth', 'Sign In as {username}', [
                        // Real (read-only) username field, so browser password managers pair it with the password
                        'username' => Html::textInput('Login[username]', $model->username, [
                            'id' => 'login_username',
                            'autocomplete' => 'username',
                            'readonly' => true,
                            'tabindex' => -1,
                            'title' => $model->username,
                            'aria-label' => $model->getAttributeLabel('username'),
                            'class' => 'form-control-plaintext fw-bold p-0 flex-grow-1',
                            'style' => 'min-width: 0',
                        ]),
                    ]) ?>
                </div>
                <p class="mb-2"><?= $model->getAttributeLabel('password') ?></p>
                <?= $form->field($model, 'password')->passwordInput([
                    'id' => 'login_password',
                    'placeholder' => $model->getAttributeLabel('password'),
                    'aria-label' => $model->getAttributeLabel('password'),
                    'autocomplete' => 'current-password',
                    'autofocus' => true,
                ])->label(false) ?>

                <?= $model->hideRememberMe ? '' : $form->field($model, 'rememberMe')->checkbox() ?>

                <div class="row g-3">
                    <div class="col-6">
                        <?= Button::light(Yii::t('UserModule.auth', 'Back'))
                            ->link(['/user/auth/login', 'forget' => 1])
                            ->cssClass('w-100')
                            ->pjax(false) ?>
                    </div>
                    <div class="col-6">
                        <?= Button::save(Yii::t('UserModule.auth', 'Sign In'))
                            ->id('login-button')
                            ->submit()
                            ->cssClass('w-100') ?>
                    </div>
                </div>

                <?php if ($passwordRecoveryRoute) : ?>
                    <div class="text-center mt-3">
                        <?= Link::to(Yii::t('UserModule.auth', 'Forgot password?'), $passwordRecoveryRoute)
                            ->id('password-recovery-link')
                            ->target(is_array($passwordRecoveryRoute) ? '_self' : '_blank')
                            ->cssClass('link-accent')
                            ->pjax(false) ?>
                    </div>
                <?php endif; ?>

                <?php if ($signUpAllowed && $model->hasErrors()): ?>
                    <div class="text-center mt-2">
                        <small>
                            <?= Yii::t('UserModule.auth', "Don't have an account?") ?>
                            <?= Link::to(Yii::t('UserModule.auth', 'Sign Up'), ['/alumni/registration/index'])
                                ->id('register-link')
                                ->cssClass('link-accent')
                                ->pjax(false) ?>
                        </small>
                    </div>
                <?php endif; ?>
            <?php ActiveForm::end(); ?>
        </div>

        <div class="dbit-auth-lang">
            <?= LanguageChooser::widget(['vertical' => true]) ?>
        </div>
    </section>
</div>

<script <?= Html::nonce() ?>>
    $(function () {
        $('#login_password').focus();
    });

    <?php if ($model->hasErrors()) { ?>
    $('#login-form').removeClass('bounceIn').addClass('shake');
    $('#app-title').removeClass('fadeIn');
    <?php } ?>
</script>