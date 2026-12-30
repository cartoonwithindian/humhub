<?php

use humhub\components\View;
use humhub\modules\alumni\assets\AlumniAsset;

/** @var View $this */
/** @var string $content */

AlumniAsset::register($this);
?>
<div class="container alumni-module alumni-admin-layout">
    <div class="row">
        <div class="col-lg-3 mb-3">
            <?= $this->render('@alumni/views/admin/_sidebar') ?>
        </div>
        <div class="col-lg-9">
            <?= $this->render('@alumni/views/_flash') ?>
            <?= $content ?>
        </div>
    </div>
</div>
