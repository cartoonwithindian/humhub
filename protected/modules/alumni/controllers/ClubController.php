<?php

namespace humhub\modules\alumni\controllers;

use DomainException;
use humhub\components\access\ControllerAccess;
use humhub\modules\alumni\components\AlumniController;
use humhub\modules\alumni\models\Club;
use humhub\modules\alumni\models\ClubPosition;
use humhub\modules\alumni\permissions\ManageClubs;
use humhub\modules\alumni\services\CommitteeService;
use humhub\modules\user\models\User;
use Yii;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;

class ClubController extends AlumniController
{
    /**
     * @inheritdoc
     */
    protected function getAccessRules()
    {
        return [
            [ControllerAccess::RULE_LOGGED_IN_ONLY],
        ];
    }

    public function actionIndex()
    {
        $isManager = Yii::$app->user->can(ManageClubs::class);

        $query = Club::find()
            ->with(['leader', 'space'])
            ->orderBy(['sort_order' => SORT_ASC, 'name' => SORT_ASC]);

        if (!$isManager) {
            $query->andWhere(['status' => Club::STATUS_ACTIVE]);
        }

        $clubs = $query->all();

        return $this->render('index', [
            'clubs' => $clubs,
            'isManager' => $isManager,
        ]);
    }

    public function actionCommittee()
    {
        $userId = $this->currentUserId();
        $canManageClubs = Yii::$app->user->can(ManageClubs::class);
        $rawId = Yii::$app->request->get('id');
        $clubId = $this->getPositiveInt('id');

        if ($clubId === 0) {
            if ($rawId !== null && (!is_scalar($rawId) || trim((string) $rawId) !== '')) {
                throw new NotFoundHttpException('Club not found.');
            }
            $ledClub = Club::find()
                ->where([
                    'leader_user_id' => $userId,
                    'status' => Club::STATUS_ACTIVE,
                ])
                ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC])
                ->one();

            if ($ledClub !== null) {
                return $this->redirect(['/alumni/club/committee', 'id' => (int) $ledClub->id]);
            }

            if ($canManageClubs) {
                return $this->redirect(['/alumni/club/index']);
            }

            throw new ForbiddenHttpException('You do not lead an active club.');
        }

        $club = $this->findClubOr404($clubId);

        // Non-managers cannot view inactive clubs at all.
        if (!$club->isActive() && !$canManageClubs) {
            throw new NotFoundHttpException('Club not found.');
        }

        $isLeader = $club->leader_user_id !== null && (int) $club->leader_user_id === $userId;
        $canManageActive = $club->isActive() && ($canManageClubs || $isLeader);

        $positions = ClubPosition::find()
            ->where(['club_id' => $club->id])
            ->with(['user'])
            ->all();

        usort($positions, static function (ClubPosition $a, ClubPosition $b): int {
            $rankCompare = ClubPosition::rankOf($a->position) <=> ClubPosition::rankOf($b->position);
            if ($rankCompare !== 0) {
                return $rankCompare;
            }
            $aName = $a->user !== null ? $a->user->username : '';
            $bName = $b->user !== null ? $b->user->username : '';
            return strcasecmp($aName, $bName);
        });

        $singleHolders = [];
        foreach ($positions as $position) {
            if (in_array($position->position, ClubPosition::SINGLE_HOLDER_POSITIONS, true)) {
                $singleHolders[$position->position] = $position;
            }
        }

        $users = [];
        if ($canManageActive) {
            $users = User::find()
                ->where(['status' => User::STATUS_ENABLED])
                ->orderBy(['username' => SORT_ASC])
                ->all();
        }

        return $this->render('committee', [
            'club' => $club,
            'positions' => $positions,
            'singleHolders' => $singleHolders,
            'canManageActive' => $canManageActive,
            'canManageClubs' => $canManageClubs,
            'isLeader' => $isLeader,
            'managedPositions' => ClubPosition::MANAGED_POSITIONS,
            'users' => $users,
        ]);
    }

    public function actionAssignPosition()
    {
        $this->forcePostRequest();

        $club = $this->resolvePostClub();
        $userId = $this->postPositiveInt('user_id');
        $position = $this->postString('position');

        try {
            $positionModel = CommitteeService::assignPosition($club, $userId, $position, $this->currentUserId());
            $this->flashSuccess(
                'Assigned ' . ($positionModel->user !== null ? $positionModel->user->username : 'user')
                . ' as ' . ClubPosition::labelFor($positionModel->position)
                . ' in ' . $club->name . '.'
            );
        } catch (DomainException $e) {
            $this->flashError($e->getMessage());
        }

        return $this->redirectAfterCommitteeMutation($club);
    }

    public function actionRemovePosition()
    {
        $this->forcePostRequest();

        $club = $this->resolvePostClub();
        $userId = $this->postPositiveInt('user_id');
        $user = $userId > 0 ? User::findOne(['id' => $userId]) : null;

        try {
            CommitteeService::removePosition($club, $userId, $this->currentUserId());
            $this->flashSuccess(
                'Removed ' . ($user !== null ? $user->username : 'user')
                . ' from the committee of ' . $club->name . '.'
            );
        } catch (DomainException $e) {
            $this->flashError($e->getMessage());
        }

        return $this->redirectAfterCommitteeMutation($club);
    }

    private function resolvePostClub(): Club
    {
        $clubId = $this->postPositiveInt('club_id');
        if ($clubId === 0) {
            $clubId = $this->postPositiveInt('id');
        }

        if ($clubId === 0) {
            throw new NotFoundHttpException('Club not found.');
        }

        return $this->findClubOr404($clubId);
    }

    private function redirectAfterCommitteeMutation(Club $club)
    {
        $isManager = Yii::$app->user->can(ManageClubs::class);

        if ($club->isActive() || $isManager) {
            return $this->redirect(['/alumni/club/committee', 'id' => (int) $club->id]);
        }

        return $this->redirect(['/alumni/club/index']);
    }

    private function findClubOr404(int $id): Club
    {
        $club = $id > 0 ? Club::findOne(['id' => $id]) : null;
        if ($club === null) {
            throw new NotFoundHttpException('Club not found.');
        }

        return $club;
    }

    private function getPositiveInt(string $key): int
    {
        $value = Yii::$app->request->get($key);
        if (!is_scalar($value)) {
            return 0;
        }
        $value = trim((string) $value);
        if ($value === '' || !ctype_digit($value)) {
            return 0;
        }

        return (int) $value;
    }

    private function postPositiveInt(string $key): int
    {
        $value = Yii::$app->request->post($key);
        if (!is_scalar($value)) {
            return 0;
        }
        $value = trim((string) $value);
        if ($value === '' || !ctype_digit($value)) {
            return 0;
        }

        return (int) $value;
    }

    private function postString(string $key): string
    {
        $value = Yii::$app->request->post($key, '');
        return is_scalar($value) ? (string) $value : '';
    }
}
