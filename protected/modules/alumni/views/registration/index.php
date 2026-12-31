<?php

use humhub\components\View;
use humhub\helpers\Html;
use humhub\modules\alumni\models\forms\SignupForm;
use humhub\widgets\bootstrap\Alert;
use humhub\widgets\bootstrap\Button;
use humhub\widgets\form\ActiveForm;
use humhub\widgets\SiteLogo;
use yii\helpers\Url;

$this->pageTitle = 'Sign Up';

/* @var $this View */
/* @var $model SignupForm */

?>
<div id="user-auth-signup" class="dbit-auth-shell">
    <section class="dbit-auth-hero" aria-label="Create your account">
        <?= SiteLogo::widget(['place' => SiteLogo::PLACE_LOGIN]) ?>

        <div class="dbit-auth-hero-copy">
            <span class="dbit-auth-eyebrow">DBIT Alumni Network</span>
            <h1>Create your alumni account</h1>
            <p>Sign up to reconnect with batchmates, join official clubs and stay updated with campus life.</p>
            <ul class="dbit-auth-features">
                <li>
                    <i class="fa fa-graduation-cap" aria-hidden="true"></i>
                    <span>Stay connected with alumni, students and faculty</span>
                </li>
                <li>
                    <i class="fa fa-users" aria-hidden="true"></i>
                    <span>Participate in official clubs and committees</span>
                </li>
                <li>
                    <i class="fa fa-bell" aria-hidden="true"></i>
                    <span>Follow updates, messages and campus activity</span>
                </li>
            </ul>
        </div>

        <div class="dbit-auth-hero-foot">DBIT Alumni Portal</div>
    </section>

    <section class="dbit-auth-panel" aria-label="Sign Up">
        <div class="dbit-auth-card animated bounceIn" id="signup-form">
            <h2 class="dbit-auth-title">Create an account</h2>
            <p class="dbit-auth-subtitle">Fill in your details to set up your DBIT alumni account.</p>

            <?php if (Yii::$app->session->hasFlash('error')): ?>
                <?= Alert::danger(Yii::$app->session->getFlash('error'))->closeButton(false) ?>
            <?php endif; ?>

            <?php $form = ActiveForm::begin([
                'id' => 'account-signup-form',
                'action' => Url::to(['/alumni/registration/index']),
                'enableClientValidation' => false,
            ]) ?>
                <?= $form->field($model, 'username')->textInput([
                    'id' => 'signup-username',
                    'placeholder' => 'Choose a username',
                    'autocomplete' => 'username',
                    'autofocus' => true,
                ]) ?>

                <div class="row g-2">
                    <div class="col-12 col-sm-6">
                        <?= $form->field($model, 'firstname')->textInput([
                            'id' => 'signup-firstname',
                            'placeholder' => 'First name',
                            'autocomplete' => 'given-name',
                        ]) ?>
                    </div>
                    <div class="col-12 col-sm-6">
                        <?= $form->field($model, 'lastname')->textInput([
                            'id' => 'signup-lastname',
                            'placeholder' => 'Last name',
                            'autocomplete' => 'family-name',
                        ]) ?>
                    </div>
                </div>

                <?= $form->field($model, 'email')->input('email', [
                    'id' => 'signup-email',
                    'placeholder' => 'you@example.com',
                    'autocomplete' => 'email',
                ]) ?>

                <div class="row g-2">
                    <div class="col-12 col-sm-6">
                        <?= $form->field($model, 'password')->passwordInput([
                            'id' => 'signup-password',
                            'placeholder' => 'At least 5 characters',
                            'autocomplete' => 'new-password',
                        ]) ?>
                    </div>
                    <div class="col-12 col-sm-6">
                        <?= $form->field($model, 'passwordConfirm')->passwordInput([
                            'id' => 'signup-password-confirm',
                            'placeholder' => 'Repeat password',
                            'autocomplete' => 'new-password',
                        ]) ?>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-6">
                        <?= Button::light('Sign In')
                            ->link(Url::to(['/user/auth/login']))
                            ->cssClass('w-100')
                            ->pjax(false) ?>
                    </div>
                    <div class="col-6">
                        <?= Button::save('Create Account')
                            ->id('signup-button')
                            ->submit()
                            ->cssClass('w-100') ?>
                    </div>
                </div>
            <?php ActiveForm::end() ?>

            <div class="text-center mt-3">
                <small>
                    Already have an account?
                    <?= Html::a('Sign In', Url::to(['/user/auth/login']), ['class' => 'link-accent']) ?>
                </small>
            </div>
        </div>
    </section>
</div>

<script <?= Html::nonce() ?>>
    $(function () {
        $('#signup-username').focus();
    });
</script>
