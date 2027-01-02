<?php

namespace humhub\modules\alumni\controllers;

use humhub\components\access\ControllerAccess;
use humhub\modules\alumni\components\AlumniController;
use humhub\modules\alumni\models\Course;
use humhub\modules\alumni\models\Department;
use humhub\modules\alumni\models\Education;
use humhub\modules\alumni\models\GraduationYear;
use humhub\modules\alumni\models\Member;
use humhub\modules\alumni\models\WorkExperience;
use humhub\modules\alumni\services\BlocklistService;
use humhub\modules\friendship\models\Friendship;
use humhub\modules\user\models\ProfileField;
use humhub\modules\user\models\User;
use Yii;
use yii\web\NotFoundHttpException;

class ProfileController extends AlumniController
{
    protected function getAccessRules()
    {
        return [[ControllerAccess::RULE_LOGGED_IN_ONLY]];
    }

    public function actionIndex($id = null)
    {
        $currentUser = Yii::$app->user->identity;
        $userId = $id === null ? (int) $currentUser->id : (int) $id;

        $user = User::find()
            ->where(['id' => $userId, 'status' => User::STATUS_ENABLED])
            ->one();
        if (!$user instanceof User) {
            throw new NotFoundHttpException('Alumni profile not found.');
        }

        if ((int) $user->id !== (int) $currentUser->id
            && BlocklistService::isBlockedBetween($currentUser, $user)) {
            throw new NotFoundHttpException('Alumni profile not found.');
        }

        if ((int) $user->visibility === User::VISIBILITY_HIDDEN
            && (int) $user->id !== (int) $currentUser->id
            && !$currentUser->isSystemAdmin()) {
            throw new NotFoundHttpException('Alumni profile not found.');
        }

        $member = Member::find()->where(['user_id' => $userId])->with(['department', 'course', 'graduationYear'])->one();
        if ($member === null) {
            $member = Member::ensureForUser($userId);
        }

        $workExperiences = WorkExperience::find()
            ->where(['user_id' => $userId])
            ->orderBy(['is_current' => SORT_DESC, 'start_year' => SORT_DESC, 'id' => SORT_DESC])
            ->all();
        $educations = Education::find()
            ->where(['user_id' => $userId])
            ->orderBy(['end_year' => SORT_DESC, 'id' => SORT_DESC])
            ->all();

        $friendsQuery = Friendship::getFriendsQuery($user);
        $networkCount = (int) (clone $friendsQuery)->count();
        $connectedAlumni = $friendsQuery->limit(6)->all();

        $basicFields = [];
        foreach (ProfileField::find()->where(['visible' => 1])->orderBy(['sort_order' => SORT_ASC])->each() as $field) {
            /** @var ProfileField $field */
            // Keep contact/address fields private; they remain available in account settings only.
            if (in_array($field->internal_name, [
                'firstname', 'lastname', 'about', 'email_virtual',
                'phone_private', 'phone_work', 'mobile', 'fax',
                'street', 'zip', 'im_xmpp',
            ], true)) {
                continue;
            }
            $value = $field->getUserValue($user, false, true);
            if ($value !== null && trim(strip_tags((string) $value)) !== '') {
                $basicFields[] = [
                    'title' => $field->title,
                    'value' => $value,
                    'internal_name' => $field->internal_name,
                ];
            }
        }

        $isOwnProfile = (int) $user->id === (int) $currentUser->id;
        $friendshipEnabled = (bool) Yii::$app->getModule('friendship')->isFriendshipEnabled();
        $friendshipState = Friendship::STATE_NONE;
        if (!$isOwnProfile && $friendshipEnabled) {
            $friendshipState = Friendship::getStateForUser($currentUser, $user);
        }
        $isConnected = $friendshipState === Friendship::STATE_FRIENDS;

        $this->view->setPageTitle(($user->displayName ?: $user->username) . ' - Alumni Profile');
        return $this->render('index', [
            'user' => $user,
            'member' => $member,
            'workExperiences' => $workExperiences,
            'educations' => $educations,
            'friendsQuery' => $friendsQuery,
            'networkCount' => $networkCount,
            'connectedAlumni' => $connectedAlumni,
            'basicFields' => $basicFields,
            'isOwnProfile' => $isOwnProfile,
            'isConnected' => $isConnected,
            'friendshipEnabled' => $friendshipEnabled,
            'friendshipState' => $friendshipState,
        ]);
    }

    public function actionNetwork($id = null)
    {
        $currentUser = Yii::$app->user->identity;
        $userId = $id === null ? (int) $currentUser->id : (int) $id;
        $user = User::find()->where(['id' => $userId, 'status' => User::STATUS_ENABLED])->one();
        if (!$user instanceof User) {
            throw new NotFoundHttpException('Alumni profile not found.');
        }
        if ((int) $user->id !== (int) $currentUser->id
            && BlocklistService::isBlockedBetween($currentUser, $user)) {
            throw new NotFoundHttpException('Alumni profile not found.');
        }
        if ((int) $user->visibility === User::VISIBILITY_HIDDEN
            && (int) $user->id !== (int) $currentUser->id
            && !$currentUser->isSystemAdmin()) {
            throw new NotFoundHttpException('Alumni profile not found.');
        }

        $friendsQuery = Friendship::getFriendsQuery($user);
        $pagination = new \yii\data\Pagination([
            'totalCount' => (int) (clone $friendsQuery)->count(),
            'pageSize' => 24,
            'route' => '/alumni/profile/network',
            'params' => ['id' => $userId],
        ]);
        $members = $friendsQuery->offset($pagination->offset)->limit($pagination->limit)->all();

        $this->view->setPageTitle('Alumni Network');
        return $this->render('network', [
            'owner' => $user,
            'members' => $members,
            'pagination' => $pagination,
        ]);
    }

    public function actionEdit()
    {
        $user = Yii::$app->user->identity;
        $userId = (int) $user->id;
        $member = Member::find()->where(['user_id' => $userId])->one() ?: Member::ensureForUser($userId);
        $profile = $user->profile;
        $profile->scenario = \humhub\modules\user\models\Profile::SCENARIO_EDIT_PROFILE;
        $member->scenario = Member::SCENARIO_PROFILE_EDIT;

        if (Yii::$app->request->isPost) {
            $post = Yii::$app->request->post();
            $operation = (string) ($post['operation'] ?? 'save_profile');

            if ($operation === 'save_profile') {
                $memberPost = isset($post['Member']) && is_array($post['Member']) ? $post['Member'] : [];
                $profilePost = isset($post['Profile']) && is_array($post['Profile']) ? $post['Profile'] : [];
                $member->load($post);
                $profile->load($post);
                $member->user_id = $userId;

                // Validate only submitted attributes. Existing values for fields
                // that are not part of this form (for example private native
                // profile fields or legacy over-length values) must never block
                // unrelated edits or be cleared by the save.
                $memberAttrs = array_values(array_intersect($member->safeAttributes(), array_keys($memberPost)));
                $profileAttrs = array_values(array_intersect($profile->safeAttributes(), array_keys($profilePost)));
                $valid = $memberAttrs !== [] ? $member->validate($memberAttrs) : true;
                $valid = ($profileAttrs !== [] ? $profile->validate($profileAttrs) : true) && $valid;
                if ($valid) {
                    $transaction = Yii::$app->db->beginTransaction();
                    try {
                        if (!$member->save(false) || !$profile->save(false)) {
                            throw new \RuntimeException('Unable to save profile.');
                        }
                        $transaction->commit();
                        $this->flashSuccess('Your alumni profile has been updated.');
                        return $this->redirect(['/alumni/profile/edit']);
                    } catch (\Throwable $e) {
                        $transaction->rollBack();
                        Yii::error('Alumni profile save failed: ' . $e->getMessage(), 'alumni');
                        $this->flashError('Profile could not be saved. Please try again.');
                    }
                } else {
                    $this->flashError('Please correct the highlighted fields.');
                }
            } elseif ($operation === 'add_work') {
                $work = new WorkExperience();
                $work->load($post);
                $work->user_id = $userId;
                if ($work->save()) {
                    $this->syncWorkToMember($member, $work);
                    $this->flashSuccess('Work experience added.');
                    return $this->redirect(['/alumni/profile/edit']);
                }
                $this->flashError($this->firstError($work));
            } elseif ($operation === 'delete_work') {
                $work = WorkExperience::findOne(['id' => (int) ($post['id'] ?? 0), 'user_id' => $userId]);
                if ($work !== null) {
                    $work->delete();
                    $this->flashSuccess('Work experience removed.');
                }
                return $this->redirect(['/alumni/profile/edit']);
            } elseif ($operation === 'add_education') {
                $education = new Education();
                $education->load($post);
                $education->user_id = $userId;
                if ($education->save()) {
                    $this->flashSuccess('Education added.');
                    return $this->redirect(['/alumni/profile/edit']);
                }
                $this->flashError($this->firstError($education));
            } elseif ($operation === 'delete_education') {
                $education = Education::findOne(['id' => (int) ($post['id'] ?? 0), 'user_id' => $userId]);
                if ($education !== null) {
                    $education->delete();
                    $this->flashSuccess('Education removed.');
                }
                return $this->redirect(['/alumni/profile/edit']);
            }
        }

        $workExperiences = WorkExperience::find()->where(['user_id' => $userId])->orderBy(['start_year' => SORT_DESC, 'id' => SORT_DESC])->all();
        $educations = Education::find()->where(['user_id' => $userId])->orderBy(['end_year' => SORT_DESC, 'id' => SORT_DESC])->all();

        $profileFieldLimits = [];
        foreach (ProfileField::find()->where(['internal_name' => ['firstname', 'lastname', 'title', 'city']])->all() as $field) {
            /** @var ProfileField $field */
            $type = $field->getFieldType();
            if ($type !== null && isset($type->maxLength) && (int) $type->maxLength > 0) {
                $profileFieldLimits[$field->internal_name] = (int) $type->maxLength;
            }
        }

        $this->view->setPageTitle('Edit Alumni Profile');
        return $this->render('edit', [
            'user' => $user,
            'profile' => $profile,
            'member' => $member,
            'profileFieldLimits' => $profileFieldLimits,
            'workExperiences' => $workExperiences,
            'educations' => $educations,
            'departments' => Department::find()->where(['is_active' => 1])->orderBy(['sort_order' => SORT_ASC, 'name' => SORT_ASC])->all(),
            'courses' => Course::find()->where(['is_active' => 1])->orderBy(['sort_order' => SORT_ASC, 'name' => SORT_ASC])->all(),
            'years' => GraduationYear::find()->where(['is_active' => 1])->orderBy(['year' => SORT_DESC])->all(),
            'newWork' => new WorkExperience(),
            'newEducation' => new Education(),
        ]);
    }

    private function syncWorkToMember(Member $member, WorkExperience $work): void
    {
        if ($work->is_current || $member->company === null || $member->company === '') {
            $member->company = $work->company;
            $member->designation = $work->designation;
            if ($work->industry !== null && $work->industry !== '') {
                $member->work_industry = $work->industry;
            }
            $member->save(false);
        }
    }

    private function firstError($model): string
    {
        foreach ($model->errors as $errors) {
            if (!empty($errors)) {
                return (string) reset($errors);
            }
        }
        return 'Please check the form fields.';
    }
}
