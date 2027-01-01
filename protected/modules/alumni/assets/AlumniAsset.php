<?php

namespace humhub\modules\alumni\assets;

use yii\web\AssetBundle;

class AlumniAsset extends AssetBundle
{
    public $sourcePath = '@alumni/resources';

    public $css = [
        'css/alumni.css',
        'css/dashboard.css',
    ];

    public $js = [
        'js/alumni.js',
    ];

    public $depends = [];
}
