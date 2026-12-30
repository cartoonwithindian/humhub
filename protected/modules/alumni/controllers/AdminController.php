<?php

namespace humhub\modules\alumni\controllers;

use DomainException;
use humhub\components\access\ControllerAccess;
use humhub\modules\alumni\components\AlumniController;
use humhub\modules\alumni\models\AuditLog;
use humhub\modules\alumni\models\Club;
use humhub\modules\alumni\models\ClubPosition;
use humhub\modules\alumni\models\Course;
use humhub\modules\alumni\models\Department;
use humhub\modules\alumni\models\GraduationYear;
use humhub\modules\alumni\Module;
use humhub\modules\alumni\permissions\ManageClubs;
use humhub\modules\alumni\permissions\ManagePlatform;
use humhub\modules\alumni\permissions\ViewAuditLog;
use humhub\modules\alumni\services\ClubService;
use humhub\modules\alumni\services\CommitteeService;
use humhub\modules\alumni\services\DashboardService;
use humhub\modules\alumni\services\ReferenceDataService;
use humhub\modules\user\models\User;
use Yii;
use yii\data\Pagination;
use yii\web\NotFoundHttpException;

class AdminController extends AlumniController
{
    /**
     * @inheritdoc
     */
    public $subLayout = '@alumni/views/layouts/admin';

    /**
     * @inheritdoc
     */
    protected function getAccessRules()
    {
        return [
            [ControllerAccess::RULE_LOGGED_IN_ONLY],
            ['permission' => Module::getAdminPermissionClasses(), 'actions' => ['index']],
            [
                'permission' => [ManageClubs::class, ManagePlatform::class],
                'actions' => ['clubs', 'club'],
            ],
            [
                'permission' => [ManageClubs::class],
                'actions' => [
                    'create-club',
                    'assign-leader',
                    'remove-leader',
                    'assign-position',
                    'remove-position',
                    'toggle-club',
                ],
            ],
            [
                'permission' => [ManagePlatform::class],
                'actions' => [
                    'reference',
                    'add-reference',
                    'rename-reference',
                    'toggle-reference',
                ],
            ],
            ['permission' => [ViewAuditLog::class], 'actions' => ['audit']],
        ];
    }

    public function actionIndex()
    {
        $identity = Yii::$app->user->identity;

        return $this->render('index', [
            'stats' => DashboardService::getOverviewStats(),
            'canManageClubs' => Yii::$app->user->can(ManageClubs::class),
            'canManagePlatform' => Yii::$app->user->can(ManagePlatform::class),
            'canViewAudit' => Yii::$app->user->can(ViewAuditLog::class),
            'canManageCore' => $identity !== null && $identity->isSystemAdmin(),
        ]);
    }

    public function actionClubs()
    {
        $clubs = Club::find()
            ->with(['leader', 'space', 'positions'])
            ->orderBy(['sort_order' => SORT_ASC, 'name' => SORT_ASC])
            ->all();

        return $this->render('clubs', [
            'clubs' => $clubs,
            'canManageClubs' => Yii::$app->user->can(ManageClubs::class),
        ]);
    }

    public function actionClub()
    {
        $clubId = $this->getPositiveInt('id');
        $club = $this->findClubOr404($clubId);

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

        $canManageClubs = Yii::$app->user->can(ManageClubs::class);
        $users = [];
        if ($canManageClubs) {
            $users = User::find()
                ->where(['status' => User::STATUS_ENABLED])
                ->orderBy(['username' => SORT_ASC])
                ->all();
        }

        return $this->render('club', [
            'club' => $club,
            'positions' => $positions,
            'singleHolders' => $singleHolders,
            'users' => $users,
            'canManageClubs' => $canManageClubs,
            'managedPositions' => ClubPosition::MANAGED_POSITIONS,
        ]);
    }

    public function actionCreateClub()
    {
        $name = '';
        $focus = '';
        $description = '';

        if (Yii::$app->request->isPost) {
            $this->forcePostRequest();
            $name = trim($this->postString('name'));
            $focus = trim($this->postString('focus'));
            $description = trim($this->postString('description'));

            try {
                $club = ClubService::createClub(
                    $name,
                    $focus !== '' ? $focus : null,
                    $description !== '' ? $description : null,
                    $this->currentUserId()
                );
                $this->flashSuccess('Created club "' . $club->name . '" and its linked HumHub Space.');
                return $this->redirect(['/alumni/admin/club', 'id' => (int) $club->id]);
            } catch (DomainException $e) {
                $this->flashError($e->getMessage());
            }
        }

        return $this->render('create-club', [
            'name' => $name,
            'focus' => $focus,
            'description' => $description,
        ]);
    }

    public function actionAssignLeader()
    {
        $this->forcePostRequest();
        $club = $this->resolvePostClub();

        $userId = $this->postPositiveInt('user_id');
        $clubId = (int) $club->id;

        try {
            $club = CommitteeService::assignLeader($club, $userId, $this->currentUserId());
            $leader = $club->leader;
            $this->flashSuccess(
                'Assigned ' . ($leader !== null ? $leader->username : 'selected user')
                . ' as leader of ' . $club->name . '.'
            );
        } catch (DomainException $e) {
            $this->flashError($e->getMessage());
        }

        return $this->redirect(['/alumni/admin/club', 'id' => $clubId]);
    }

    public function actionRemoveLeader()
    {
        $this->forcePostRequest();
        $club = $this->resolvePostClub();
        $clubId = (int) $club->id;

        try {
            $club = CommitteeService::removeLeader($club, $this->currentUserId());
            $this->flashSuccess('Removed the club leader of ' . $club->name . '.');
        } catch (DomainException $e) {
            $this->flashError($e->getMessage());
        }

        return $this->redirect(['/alumni/admin/club', 'id' => $clubId]);
    }

    public function actionAssignPosition()
    {
        $this->forcePostRequest();
        $club = $this->resolvePostClub();

        $userId = $this->postPositiveInt('user_id');
        $position = $this->postString('position');
        $clubId = (int) $club->id;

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

        return $this->redirect(['/alumni/admin/club', 'id' => $clubId]);
    }

    public function actionRemovePosition()
    {
        $this->forcePostRequest();
        $club = $this->resolvePostClub();

        $userId = $this->postPositiveInt('user_id');
        $clubId = (int) $club->id;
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

        return $this->redirect(['/alumni/admin/club', 'id' => $clubId]);
    }

    public function actionToggleClub()
    {
        $this->forcePostRequest();
        $club = $this->resolvePostClub();
        $clubId = (int) $club->id;

        try {
            $newStatus = ClubService::toggleClubStatus($club, $this->currentUserId());
            $this->flashSuccess(
                ($newStatus === Club::STATUS_ACTIVE ? 'Activated' : 'Deactivated')
                . ' club "' . $club->name . '".'
            );
        } catch (DomainException $e) {
            $this->flashError($e->getMessage());
        }

        return $this->redirect(['/alumni/admin/club', 'id' => $clubId]);
    }

    public function actionReference()
    {
        $type = $this->referenceType(Yii::$app->request->get('type'));
        $modelClass = $this->referenceModelClass($type);

        $query = $modelClass::find();
        if ($type === ReferenceDataService::TYPE_YEAR) {
            $query->orderBy(['year' => SORT_DESC]);
        } else {
            $query->orderBy(['name' => SORT_ASC]);
        }

        return $this->render('reference', [
            'type' => $type,
            'label' => ReferenceDataService::label($type),
            'entries' => $query->all(),
        ]);
    }

    public function actionAddReference()
    {
        $this->forcePostRequest();
        $type = $this->referenceType($this->postString('type'));
        $value = $this->postString('value');

        try {
            $model = ReferenceDataService::add($type, $value, $this->currentUserId());
            $this->flashSuccess(
                'Added ' . strtolower(ReferenceDataService::label($type))
                . ' "' . ReferenceDataService::displayValue($model) . '".'
            );
        } catch (DomainException $e) {
            $this->flashError($e->getMessage());
        }

        return $this->redirect(['/alumni/admin/reference', 'type' => $type]);
    }

    public function actionRenameReference()
    {
        $this->forcePostRequest();
        $type = $this->referenceType($this->postString('type'));
        $id = $this->postPositiveInt('id');
        $value = $this->postString('value');

        try {
            if ($id === 0) {
                throw new DomainException('Selected ' . strtolower(ReferenceDataService::label($type)) . ' no longer exists.');
            }
            $model = ReferenceDataService::rename($type, $id, $value, $this->currentUserId());
            $this->flashSuccess(
                'Renamed ' . strtolower(ReferenceDataService::label($type))
                . ' to "' . ReferenceDataService::displayValue($model) . '".'
            );
        } catch (DomainException $e) {
            $this->flashError($e->getMessage());
        }

        return $this->redirect(['/alumni/admin/reference', 'type' => $type]);
    }

    public function actionToggleReference()
    {
        $this->forcePostRequest();
        $type = $this->referenceType($this->postString('type'));
        $id = $this->postPositiveInt('id');

        try {
            if ($id === 0) {
                throw new DomainException('Selected ' . strtolower(ReferenceDataService::label($type)) . ' no longer exists.');
            }
            $model = ReferenceDataService::toggle($type, $id, $this->currentUserId());
            $this->flashSuccess(
                ((bool) $model->is_active ? 'Activated ' : 'Deactivated ')
                . strtolower(ReferenceDataService::label($type))
                . ' "' . ReferenceDataService::displayValue($model) . '".'
            );
        } catch (DomainException $e) {
            $this->flashError($e->getMessage());
        }

        return $this->redirect(['/alumni/admin/reference', 'type' => $type]);
    }

    public function actionAudit()
    {
        $pagination = new Pagination([
            'totalCount' => (int) AuditLog::find()->count(),
            'pageSize' => 50,
            'defaultPageSize' => 50,
        ]);

        $entries = AuditLog::find()
            ->with(['actor'])
            ->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC])
            ->offset($pagination->offset)
            ->limit($pagination->limit)
            ->all();

        return $this->render('audit', [
            'entries' => $entries,
            'pagination' => $pagination,
        ]);
    }

    private function referenceType($value): string
    {
        if (is_scalar($value) && in_array((string) $value, ReferenceDataService::TYPES, true)) {
            return (string) $value;
        }

        return ReferenceDataService::TYPE_DEPARTMENT;
    }

    private function referenceModelClass(string $type): string
    {
        switch ($type) {
            case ReferenceDataService::TYPE_COURSE:
                return Course::class;
            case ReferenceDataService::TYPE_YEAR:
                return GraduationYear::class;
            case ReferenceDataService::TYPE_DEPARTMENT:
            default:
                return Department::class;
        }
    }

    private function resolvePostClub(): Club
    {
        $clubId = $this->postPositiveInt('club_id');
        if ($clubId === 0) {
            $clubId = $this->postPositiveInt('id');
        }

        if ($clubId === 0) {
            $this->flashError('Club not found.');
            throw new NotFoundHttpException('Club not found.');
        }

        $club = Club::findOne(['id' => $clubId]);
        if ($club === null) {
            $this->flashError('Club not found.');
            throw new NotFoundHttpException('Club not found.');
        }

        return $club;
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
