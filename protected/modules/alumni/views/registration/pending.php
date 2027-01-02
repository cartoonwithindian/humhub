<?php

use humhub\components\View;
use humhub\helpers\Html;
use humhub\modules\user\models\User;
use yii\helpers\Url;

/** @var View $this */
/** @var User $user */

$this->pageTitle = 'Sign Up Pending Approval';
?>
<div id="user-auth-signup-pending" class="dbit-auth-shell">
    <section class="dbit-auth-panel" aria-label="Account pending approval">
        <div class="dbit-auth-card animated bounceIn" id="signup-pending">
            <h2 class="dbit-auth-title">Account created</h2>
            <p class="dbit-auth-subtitle">
                Your account is waiting for administrator approval. You cannot sign in until an administrator approves your account.
            </p>
            <div class="text-center mt-3">
                <?= Html::a('Back to Sign In', Url::to(['/user/auth/login']), ['class' => 'link-accent']) ?>
            </div>
        </div>
    </section>
</div>
