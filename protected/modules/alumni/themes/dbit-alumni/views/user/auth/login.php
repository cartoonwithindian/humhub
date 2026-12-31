<?php

use humhub\components\View;
use humhub\helpers\Html;
use humhub\modules\user\models\forms\LoginIdentity;
use humhub\modules\user\widgets\AuthChoice;
use humhub\widgets\bootstrap\Alert;
use humhub\widgets\bootstrap\Button;
use humhub\widgets\form\ActiveForm;
use humhub\widgets\LanguageChooser;
use humhub\widgets\SiteLogo;
use yii\helpers\Url;

$this->pageTitle = Yii::t('UserModule.auth', 'Sign In');

/* @var $this View */
/* @var $model LoginIdentity */
/* @var $signUpAllowed bool */
/* @var $showLoginForm bool */

?>
<div id="user-auth-login" class="dbit-auth-shell">
    <section class="dbit-auth-hero" aria-label="<?= Html::encode(Yii::t('base', 'Welcome')) ?>">
        <?= SiteLogo::widget(['place' => SiteLogo::PLACE_LOGIN]) ?>

        <div class="dbit-auth-hero-copy">
            <span class="dbit-auth-eyebrow">DBIT Alumni Network</span>
            <h1><?= Yii::t('UserModule.auth', 'Welcome to your alumni community') ?></h1>
            <p><?= Yii::t('UserModule.auth', 'Sign in to connect with classmates, follow official clubs and stay engaged with campus life.') ?></p>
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
            <p class="dbit-auth-subtitle"><?= Yii::t('UserModule.auth', 'Enter your username or email address to continue.') ?></p>

            <?php if (Yii::$app->session->hasFlash('error')): ?>
                <?= Alert::danger(Yii::$app->session->getFlash('error'))->closeButton(false) ?>
            <?php endif; ?>

            <?php if ($showLoginForm): ?>
                <?php $form = ActiveForm::begin(['id' => 'account-login-form', 'enableClientValidation' => false]) ?>
                    <p class="mb-2"><?= $model->getAttributeLabel('username') ?></p>
                    <?= $form->field($model, 'username')->textInput([
                        'id' => 'login_username',
                        'placeholder' => $model->getAttributeLabel('username'),
                        'aria-label' => $model->getAttributeLabel('username'),
                        'autocomplete' => 'username',
                        'autofocus' => true,
                    ])->label(false) ?>

                    <?= Html::submitButton(
                        Yii::t('UserModule.auth', 'Continue'),
                        ['id' => 'continue-button', 'data-ui-loader' => '', 'class' => 'btn btn-large btn-primary w-100'],
                    ) ?>

                    <?php if ($signUpAllowed): ?>
                        <?= Button::light(Yii::t('UserModule.auth', 'Sign Up'))
                            ->link(Url::to(['/alumni/registration/index']))
                            ->cssClass('w-100 mt-2')
                            ->id('register-button')
                            ->pjax(false) ?>
                    <?php endif; ?>
                <?php ActiveForm::end() ?>
            <?php endif; ?>
        </div>

        <?php if (AuthChoice::hasClients()): ?>
            <div class="dbit-auth-alt" id="auth-choice-panel">
                <?php if ($showLoginForm): ?>
                    <p class="dbit-auth-alt-title mb-2">
                        <?= Yii::t('UserModule.auth', 'Or continue with') ?>
                    </p>
                <?php endif; ?>
                <?= AuthChoice::widget() ?>
            </div>
        <?php endif; ?>

        <div class="dbit-auth-lang">
            <?= LanguageChooser::widget(['vertical' => true]) ?>
        </div>
    </section>
</div>

<script <?= Html::nonce() ?>>
    $(function () {
        $('#login_username').focus();
    });

    <?php if ($model->hasErrors()) { ?>
    $('#login-form').removeClass('bounceIn').addClass('shake');
    $('#app-title').removeClass('fadeIn');
    <?php } ?>
</script>