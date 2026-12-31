<?php

/**
 * The stock Sign Up screen uses an email-link workflow which cannot send mail
 * in this local environment. Render the direct DBIT sign-up form instead.
 */

use humhub\modules\alumni\models\forms\SignupForm;

/* @var $this humhub\components\View */

echo $this->render('@alumni/views/registration/index', ['model' => new SignupForm()]);
