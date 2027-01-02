<?php

namespace humhub\modules\alumni\models\forms;

use humhub\modules\user\controllers\AuthController;
use humhub\modules\user\models\Password;
use humhub\modules\user\models\Profile;
use humhub\modules\user\models\User;
use Throwable;
use Yii;
use yii\base\Model;

/**
 * Direct self-registration form for the local alumni portal.
 *
 * HumHub's stock self-registration is invite-by-email only. In this local
 * environment outbound mail is not configured, so that flow fails while sending
 * the confirmation email. This form creates the account directly with the core
 * User, Profile and Password models, respecting the native registration
 * settings (anonymous registration and admin approval).
 */
class SignupForm extends Model
{
    public $username;
    public $email;
    public $firstname;
    public $lastname;
    public $password;
    public $passwordConfirm;

    /** @var User|null */
    private $_user;

    /** @var Profile|null */
    private $_profile;

    /** @var Password|null */
    private $_password;

    public function rules()
    {
        // Required so Model::load() accepts the submitted fields; the actual
        // validation is delegated to the core User, Profile and Password models.
        return [
            [['username', 'email', 'firstname', 'lastname', 'password', 'passwordConfirm'], 'safe'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'username' => 'Username',
            'email' => 'Email address',
            'firstname' => 'First name',
            'lastname' => 'Last name',
            'password' => 'Password',
            'passwordConfirm' => 'Confirm password',
        ];
    }

    /**
     * Validates the input using the same core models and rules as HumHub's
     * registration flow, mapping any errors back to this form's attributes.
     */
    public function validate($attributeNames = null, $clearErrors = true)
    {
        if (!AuthController::isSelfRegistrationEnabled()) {
            $this->addError('username', 'New user registration is currently disabled.');
            return false;
        }

        $valid = parent::validate($attributeNames, $clearErrors);

        $user = $this->getUserModel();
        $user->scenario = User::SCENARIO_REGISTRATION_EMAIL;
        $user->username = trim((string) $this->username);
        $user->email = trim((string) $this->email);
        $user->language = Yii::$app->language;

        if (!$user->validate()) {
            $this->copyErrors($user, ['username' => 'username', 'email' => 'email']);
            $valid = false;
        } elseif (!$user->hasErrors('username')) {
            // The forbidden-username rule only runs in the default registration scenario.
            $user->validateForbiddenUsername('username', []);
            if ($user->hasErrors('username')) {
                $this->copyErrors($user, ['username' => 'username']);
                $valid = false;
            }
        }

        $profile = $this->getProfileModel();
        $profile->scenario = Profile::SCENARIO_REGISTRATION;
        $profile->firstname = trim((string) $this->firstname);
        $profile->lastname = trim((string) $this->lastname);

        if (!$profile->validate()) {
            $this->copyErrors($profile, ['firstname' => 'firstname', 'lastname' => 'lastname']);
            $valid = false;
        }

        $password = $this->getPasswordModel();
        $password->scenario = 'registration';
        $password->newPassword = (string) $this->password;
        $password->newPasswordConfirm = (string) $this->passwordConfirm;

        if (!$password->validate()) {
            $this->copyErrors($password, [
                'newPassword' => 'password',
                'newPasswordConfirm' => 'passwordConfirm',
            ]);
            $valid = false;
        }

        return $valid;
    }

    /**
     * Creates the account. Returns the new User on success.
     */
    public function register(): ?User
    {
        if (!$this->validate()) {
            return null;
        }

        $user = $this->getUserModel();
        $profile = $this->getProfileModel();
        $password = $this->getPasswordModel();

        $transaction = Yii::$app->db->beginTransaction();

        try {
            // Respect the native admin-approval setting. Pending accounts cannot
            // log in until an administrator approves them.
            $needApproval = (bool) Yii::$app->getModule('user')->settings->get('auth.needApproval');
            $user->status = $needApproval ? User::STATUS_NEED_APPROVAL : User::STATUS_ENABLED;
            $user->allowAssignDefaultGroup(true);

            if (!$user->save(false)) {
                throw new \RuntimeException('Unable to save user.');
            }

            $profile->user_id = (int) $user->id;
            if (!$profile->save(false)) {
                throw new \RuntimeException('Unable to save profile.');
            }
            $user->populateRelation('profile', $profile);

            $password->user_id = (int) $user->id;
            $password->setPassword((string) $this->password);
            if (!$password->save(false)) {
                throw new \RuntimeException('Unable to save password.');
            }

            $transaction->commit();

            return $user;
        } catch (Throwable $e) {
            $transaction->rollBack();
            Yii::error('Alumni sign-up failed: ' . $e->getMessage(), 'alumni');
            $this->addError('username', 'We could not create your account right now. Please try again.');
            return null;
        }
    }

    private function getUserModel(): User
    {
        if ($this->_user === null) {
            $this->_user = new User();
        }
        return $this->_user;
    }

    private function getProfileModel(): Profile
    {
        if ($this->_profile === null) {
            $user = $this->getUserModel();
            $profile = $user->profile;
            $profile->scenario = Profile::SCENARIO_REGISTRATION;
            $profile->populateRelation('user', $user);
            $this->_profile = $profile;
        }
        return $this->_profile;
    }

    private function getPasswordModel(): Password
    {
        if ($this->_password === null) {
            $this->_password = new Password();
            $this->_password->scenario = 'registration';
        }
        return $this->_password;
    }

    private function copyErrors(Model $source, array $map): void
    {
        foreach ($map as $sourceAttribute => $targetAttribute) {
            foreach ($source->getErrors($sourceAttribute) as $message) {
                $this->addError($targetAttribute, $message);
            }
        }
    }
}
