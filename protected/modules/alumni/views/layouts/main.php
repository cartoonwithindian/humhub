<?php

use humhub\components\View;
use humhub\modules\alumni\assets\AlumniAsset;

/** @var View $this */
/** @var string $content */

AlumniAsset::register($this);
?>
<div class="container alumni-module">
    <?= $this->render('@alumni/views/_flash') ?>
    <?= $content ?>
</div>
