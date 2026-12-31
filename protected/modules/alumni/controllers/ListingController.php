<?php

namespace humhub\modules\alumni\controllers;

use humhub\components\access\ControllerAccess;
use humhub\modules\alumni\components\AlumniController;
use humhub\modules\alumni\models\Listing;
use Yii;

class ListingController extends AlumniController
{
    protected function getAccessRules()
    {
        return [[ControllerAccess::RULE_LOGGED_IN_ONLY]];
    }

    public function actionCreate($type = Listing::TYPE_JOB)
    {
        $this->forcePostRequest();
        $postedType = (string) Yii::$app->request->post('type', '');
        if ($postedType !== '') {
            $type = $postedType;
        }
        if (!in_array($type, Listing::TYPES, true)) {
            $this->flashError('Unknown listing type.');
            return $this->redirect(['/alumni/dashboard/index']);
        }

        $listing = new Listing();
        $listing->user_id = $this->currentUserId();
        $listing->type = $type;
        $listing->status = Listing::STATUS_ACTIVE;
        $listing->load(Yii::$app->request->post());

        if ($listing->save()) {
            $this->flashSuccess(Listing::typeLabel($type) . ' posted to the portal.');
        } else {
            $errors = [];
            foreach ($listing->errors as $fieldErrors) {
                foreach ($fieldErrors as $error) {
                    $errors[] = $error;
                }
            }
            $this->flashError(implode(' ', array_slice($errors, 0, 3)) ?: 'Please check the form fields.');
        }

        $return = (string) Yii::$app->request->post('returnUrl', '');
        if ($return !== '' && str_starts_with($return, '/') && !str_starts_with($return, '//')) {
            return $this->redirect($return);
        }
        return $this->redirect(['/alumni/dashboard/index']);
    }

    public function actionDelete($id = null)
    {
        $this->forcePostRequest();
        $id = $id !== null ? (int) $id : (int) Yii::$app->request->post('id', 0);
        $listing = Listing::findOne(['id' => $id]);
        if ($listing === null) {
            $this->flashError('Listing not found.');
            return $this->redirect(['/alumni/dashboard/index']);
        }
        $user = Yii::$app->user->identity;
        if ((int) $listing->user_id !== $this->currentUserId() && !$user->isSystemAdmin()) {
            $this->flashError('You cannot remove this listing.');
            return $this->redirect(['/alumni/dashboard/index']);
        }
        $listing->delete();
        $this->flashSuccess('Listing removed.');

        $return = (string) Yii::$app->request->post('returnUrl', '');
        if ($return !== '' && str_starts_with($return, '/') && !str_starts_with($return, '//')) {
            return $this->redirect($return);
        }
        return $this->redirect(['/alumni/dashboard/index']);
    }
}
