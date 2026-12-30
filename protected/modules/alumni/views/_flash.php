<?php

use humhub\helpers\Html;

$success = Yii::$app->session->getFlash('alumni.success');
$error = Yii::$app->session->getFlash('alumni.error');

$normalize = static function ($message): string {
    if (is_array($message)) {
        return implode(' ', array_map('strval', $message));
    }
    return (string) $message;
};
?>
<?php if (!empty($success)): ?>
    <div class="alert alert-success alumni-flash" role="status">
        <?= Html::encode($normalize($success)) ?>
    </div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger alumni-flash" role="alert">
        <?= Html::encode($normalize($error)) ?>
    </div>
<?php endif; ?>
