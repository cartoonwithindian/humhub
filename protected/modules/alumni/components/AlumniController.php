<?php

namespace humhub\modules\alumni\components;

use humhub\components\Controller;
use Yii;

abstract class AlumniController extends Controller
{
    /**
     * @inheritdoc
     */
    public $subLayout = '@alumni/views/layouts/main';

    protected function flashSuccess(string $message): void
    {
        Yii::$app->session->setFlash('alumni.success', $message);
    }

    protected function flashError(string $message): void
    {
        Yii::$app->session->setFlash('alumni.error', $message);
    }

    protected function currentUserId(): int
    {
        return (int) Yii::$app->user->id;
    }
}
