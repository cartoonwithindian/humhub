<?php

/**
 * Small CLI helper for QF-01..QF-05 remediation tests.
 *
 * Runs inside the HumHub container against an isolated test database (passed
 * through HUMHUB_CONFIG__* environment variables).
 *
 * Usage:
 *   php protected/modules/alumni/tests/qf_cli.php <command> [args...]
 */

use humhub\modules\alumni\controllers\ListingController;
use humhub\modules\alumni\models\Member;
use humhub\modules\alumni\services\BlocklistService;
use humhub\modules\user\models\Password;
use humhub\modules\user\models\Profile;
use humhub\modules\user\models\User;

require '/var/www/html/protected/vendor/autoload.php';
require '/var/www/html/protected/vendor/yiisoft/yii2/Yii.php';
require '/var/www/html/protected/humhub/services/BootstrapService.php';
defined('YII_DEBUG') or define('YII_DEBUG', false);
defined('YII_ENV') or define('YII_ENV', 'prod');
defined('STDIN') or define('STDIN', fopen('php://stdin', 'r'));
defined('STDOUT') or define('STDOUT', fopen('php://stdout', 'w'));
Yii::setAlias('@humhub', '/var/www/html/protected/humhub');
$bootstrap = new \humhub\services\BootstrapService();
$app = new \humhub\components\console\Application($bootstrap->getConfig('console'));

$command = $argv[1] ?? '';
$fail = static function (string $message): void {
    fwrite(STDERR, $message . "\n");
    exit(1);
};

$findUser = static function (string $username): User {
    $user = User::findOne(['username' => $username]);
    if (!$user instanceof User) {
        fwrite(STDERR, "User not found: $username\n");
        exit(1);
    }
    return $user;
};

switch ($command) {
    case 'create-user':
        $username = $argv[2] ?? null;
        $passwordPlain = $argv[3] ?? null;
        $firstname = $argv[4] ?? null;
        $lastname = $argv[5] ?? null;
        $memberType = $argv[6] ?? Member::TYPE_STUDENT;
        $verified = (bool) ($argv[7] ?? false);
        if (!$username || !$passwordPlain) {
            $fail('Usage: create-user username password [firstname] [lastname] [member_type] [verified]');
        }
        $user = new User();
        $user->username = $username;
        $user->email = $username . '@example.test';
        $user->status = User::STATUS_ENABLED;
        $user->language = 'en';
        $user->time_zone = 'UTC';
        $user->allowAssignDefaultGroup(true);
        if (!$user->save(false)) {
            $fail('Could not save user: ' . json_encode($user->getErrors()));
        }
        $profile = new Profile();
        $profile->user_id = $user->id;
        $profile->firstname = $firstname ?: 'Qf';
        $profile->lastname = $lastname ?: 'User';
        if (!$profile->save(false)) {
            $fail('Could not save profile: ' . json_encode($profile->getErrors()));
        }
        $user->populateRelation('profile', $profile);
        $password = new Password();
        $password->user_id = $user->id;
        $password->setPassword($passwordPlain);
        if (!$password->save(false)) {
            $fail('Could not save password: ' . json_encode($password->getErrors()));
        }
        // The alumni module creates the member row on user insert.
        $member = Member::findOne(['user_id' => $user->id]);
        if ($member === null) {
            $member = new Member();
            $member->user_id = $user->id;
        }
        $member->member_type = in_array($memberType, Member::TYPES, true) ? $memberType : Member::TYPE_STUDENT;
        $member->verification_status = $verified ? Member::VERIFICATION_VERIFIED : Member::VERIFICATION_UNVERIFIED;
        if (!$member->save(false)) {
            $fail('Could not save member: ' . json_encode($member->getErrors()));
        }
        echo $user->id . "\n";
        break;

    case 'approve-user':
        $user = $findUser($argv[2] ?? '');
        $user->status = User::STATUS_ENABLED;
        if (!$user->save(false)) {
            $fail('Could not approve user');
        }
        echo "OK\n";
        break;

    case 'set-setting':
        $name = $argv[2] ?? null;
        $value = $argv[3] ?? null;
        if ($name === null || $value === null) {
            $fail('Usage: set-setting name value');
        }
        Yii::$app->getModule('user')->settings->set($name, $value === '1' || $value === 'true' ? 1 : ($value === '0' || $value === 'false' ? 0 : $value));
        echo "OK\n";
        break;

    case 'block':
        $blocker = $findUser($argv[2] ?? '');
        $target = $findUser($argv[3] ?? '');
        // Native semantics: called on the profile container (target) for the blocking user.
        $ok = $target->blockForUser($blocker);
        echo $ok ? "OK\n" : "FAIL\n";
        exit($ok ? 0 : 1);

    case 'unblock':
        $blocker = $findUser($argv[2] ?? '');
        $target = $findUser($argv[3] ?? '');
        $ok = $target->unblockForUser($blocker);
        echo $ok ? "OK\n" : "FAIL\n";
        exit($ok ? 0 : 1);

    case 'url-check':
        $safe = ListingController::isSafeReturnUrl((string) ($argv[2] ?? ''));
        echo $safe ? "SAFE\n" : "UNSAFE\n";
        exit($safe ? 0 : 2);

    case 'blocklist-check':
        $a = $findUser($argv[2] ?? '');
        $b = $findUser($argv[3] ?? '');
        if (!class_exists(BlocklistService::class)) {
            $fail('BlocklistService missing');
        }
        echo json_encode([
            'a_blocked_b' => BlocklistService::hasBlocked($a, $b),
            'b_blocked_a' => BlocklistService::hasBlocked($b, $a),
            'between' => BlocklistService::isBlockedBetween($a, $b),
            'a_excluded' => BlocklistService::excludedUserIds($a),
        ]) . "\n";
        break;

    default:
        $fail('Unknown command: ' . $command);
}
