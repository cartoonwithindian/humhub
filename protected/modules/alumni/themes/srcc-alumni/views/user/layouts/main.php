<?php

use humhub\assets\AppAsset;
use humhub\helpers\Html;
use humhub\widgets\FooterMenu;
use yii\web\View;

/* @var $this View */
/* @var $content string */

AppAsset::register($this);
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Yii::$app->language ?>">
<head>
    <title><?= Html::encode($this->pageTitle) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php $this->head() ?>
    <?= $this->render('@humhub/views/layouts/head'); ?>
    <meta charset="<?= Yii::$app->charset ?>">
</head>

<body class="login-container srcc-login-body">
<?php $this->beginBody() ?>
<main class="srcc-login-main">
    <?= $content; ?>
</main>
<div class="srcc-login-footer">
    <?= FooterMenu::widget(['location' => FooterMenu::LOCATION_LOGIN]); ?>
</div>
<?php $this->endBody() ?>
</body>

</html>
<?php $this->endPage() ?>