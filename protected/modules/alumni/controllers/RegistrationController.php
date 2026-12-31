<?php

namespace humhub\modules\alumni\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use humhub\modules\alumni\models\forms\SignupForm;
use Yii;

/**
 * Direct self-registration for the local alumni portal.
 */
class RegistrationController extends Controller
{
    public $layout = '@humhub/modules/user/views/layouts/main';

    protected $access = ControllerAccess::class;

    public function actionIndex()
    {
        if (!Yii::$app->user->isGuest) {
            return $this->redirect(['/alumni/dashboard/index']);
        }

        $model = new SignupForm();

        if (
            Yii::$app->request->isPost
            && $model->load(Yii::$app->request->post())
            && ($user = $model->register()) !== null
        ) {
            // Password::afterSave() rotates the stored auth_key on a separately
            // loaded User instance. Refresh so the session stores the current
            // key and the user stays authenticated on the next request.
            $user->refresh();
            Yii::$app->user->login($user);
            return $this->redirect(['/alumni/dashboard/index']);
        }

        $this->view->setPageTitle('Sign Up');
        return $this->render('index', ['model' => $model]);
    }
}
