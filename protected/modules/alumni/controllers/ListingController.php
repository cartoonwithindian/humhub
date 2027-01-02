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
        if (self::isSafeReturnUrl($return)) {
            return $this->redirect($return);
        }
        return $this->redirect(['/alumni/dashboard/index']);
    }

    /**
     * Accepts only internal absolute-path return URLs and rejects external,
     * malformed, control-character, backslash and encoded redirect variants.
     */
    public static function isSafeReturnUrl(string $url): bool
    {
        $url = trim($url);
        if ($url === '' || !str_starts_with($url, '/') || str_starts_with($url, '//')) {
            return false;
        }

        // Inspect the raw value and up to three decoded layers so encoded
        // backslashes / slashes cannot smuggle an off-site redirect.
        $candidate = $url;
        for ($i = 0; $i < 4; $i++) {
            if (preg_match('/[\x00-\x1F\x7F]/', $candidate) || str_contains($candidate, '\\') || preg_match('#(^|/)\.\.?(/|$)#', $candidate)) {
                return false;
            }
            if (!str_starts_with($candidate, '/') || str_starts_with($candidate, '//')) {
                return false;
            }
            $parsed = parse_url($candidate);
            if ($parsed === false || isset($parsed['scheme']) || isset($parsed['host']) || isset($parsed['user']) || isset($parsed['pass'])) {
                return false;
            }
            $decoded = rawurldecode($candidate);
            if ($decoded === $candidate) {
                break;
            }
            $candidate = $decoded;
        }

        return true;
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
        if (self::isSafeReturnUrl($return)) {
            return $this->redirect($return);
        }
        return $this->redirect(['/alumni/dashboard/index']);
    }
}
