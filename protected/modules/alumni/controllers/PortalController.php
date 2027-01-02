<?php

namespace humhub\modules\alumni\controllers;

use humhub\components\access\ControllerAccess;
use humhub\modules\alumni\components\AlumniController;
use humhub\modules\alumni\models\Listing;
use humhub\modules\alumni\models\Member;
use humhub\modules\alumni\services\BlocklistService;
use humhub\modules\alumni\services\DirectoryService;
use humhub\modules\user\models\Group;
use humhub\modules\user\models\Profile;
use humhub\modules\user\models\User;
use Yii;
use yii\data\Pagination;
use yii\db\Expression;
use yii\db\Query;

class PortalController extends AlumniController
{
    protected $access = ControllerAccess::class;

    protected function getAccessRules()
    {
        return [
            [ControllerAccess::RULE_LOGGED_IN_ONLY, 'actions' => ['feed', 'nearby', 'digital-id']],
        ];
    }

    public function actionFeed()
    {
        $user = Yii::$app->user->identity;
        $this->view->setPageTitle('Community Feed');
        return $this->render('feed', ['user' => $user]);
    }

    public function actionAbout()
    {
        return $this->renderStatic('about', 'About the DBIT Alumni Portal');
    }

    public function actionFeatures()
    {
        return $this->renderStatic('features', 'Key Features');
    }

    public function actionTeam()
    {
        $adminGroupId = Group::getAdminGroupId();
        $team = User::find()
            ->innerJoin('group_user gu', 'gu.user_id = user.id')
            ->where(['gu.group_id' => $adminGroupId, 'user.status' => User::STATUS_ENABLED])
            ->orderBy(['user.id' => SORT_ASC])
            ->limit(12)
            ->all();
        return $this->renderStatic('team', 'The Team', ['team' => $team]);
    }

    public function actionCollege()
    {
        return $this->renderStatic('college', 'DBIT College');
    }

    public function actionChairman()
    {
        return $this->renderStatic('chairman', "Chairman's Message");
    }

    public function actionPrincipal()
    {
        return $this->renderStatic('principal', "Principal's Message");
    }

    public function actionEvents()
    {
        return $this->renderListings(Listing::TYPE_EVENT, 'Events', 'Reunions, lectures, meets and campus moments.');
    }

    public function actionGalleries()
    {
        $rows = (new Query())
            ->select(['f.id', 'f.guid', 'f.file_name', 'f.title', 'f.mime_type', 'c.created_at', 'c.created_by'])
            ->from('file f')
            ->innerJoin('content c', 'c.id = f.content_id')
            ->where(['c.state' => 1, 'c.visibility' => 1, 'c.hidden' => 0])
            ->andWhere(['like', 'f.mime_type', 'image/'])
            ->orderBy(['c.created_at' => SORT_DESC, 'f.id' => SORT_DESC])
            ->limit(60)
            ->all();

        $files = [];
        foreach ($rows as $row) {
            $file = \humhub\modules\file\models\File::findOne(['id' => (int) $row['id']]);
            if ($file === null) {
                continue;
            }
            $uploader = User::findOne(['id' => (int) $row['created_by']]);
            $files[] = ['file' => $file, 'uploader' => $uploader, 'created_at' => $row['created_at']];
        }

        $this->view->setPageTitle('Galleries');
        return $this->render('galleries', ['files' => $files]);
    }

    public function actionChapters()
    {
        $excluded = $this->excludedUserIds();
        $rows = (new Query())
            ->select([
                'name' => new Expression("COALESCE(NULLIF(m.chapter, ''), NULLIF(m.current_city, ''), NULLIF(p.city, ''))"),
                'cnt' => new Expression('COUNT(*)'),
                'is_city' => new Expression("CASE WHEN NULLIF(m.chapter, '') IS NULL THEN 1 ELSE 0 END"),
            ])
            ->from('alumni_member m')
            ->innerJoin('user u', 'u.id = m.user_id')
            ->leftJoin('profile p', 'p.user_id = u.id')
            ->where(['u.status' => User::STATUS_ENABLED])
            ->andWhere(['!=', 'u.visibility', User::VISIBILITY_HIDDEN])
            ->andWhere("COALESCE(NULLIF(m.chapter, ''), NULLIF(m.current_city, ''), NULLIF(p.city, '')) IS NOT NULL")
            ->andFilterWhere(['not in', 'u.id', $excluded])
            ->groupBy(new Expression("COALESCE(NULLIF(m.chapter, ''), NULLIF(m.current_city, ''), NULLIF(p.city, ''))"))
            ->orderBy(['cnt' => SORT_DESC, 'name' => SORT_ASC])
            ->all();

        $this->view->setPageTitle('Alumni Chapters');
        return $this->render('chapters', ['chapters' => $rows]);
    }

    public function actionNearby()
    {
        $user = Yii::$app->user->identity;
        $member = Member::findOne(['user_id' => (int) $user->id]);
        $city = '';
        if ($member !== null && trim((string) $member->current_city) !== '') {
            $city = trim((string) $member->current_city);
        } elseif ($user->profile !== null && trim((string) $user->profile->city) !== '') {
            $city = trim((string) $user->profile->city);
        }

        $members = [];
        $total = 0;
        if ($city !== '') {
            $query = DirectoryService::buildQuery(['current_city' => $city]);
            $query->andWhere(['!=', 'm.user_id', (int) $user->id]);
            $total = (int) (clone $query)->count();
            $members = $query->limit(24)->all();
        }

        $this->view->setPageTitle('Alumni Nearby');
        return $this->render('nearby', [
            'city' => $city,
            'members' => $members,
            'total' => $total,
        ]);
    }

    public function actionYearbook()
    {
        $excluded = $this->excludedUserIds();
        $rows = (new Query())
            ->select(['year' => 'gy.year', 'cnt' => new Expression('COUNT(*)')])
            ->from('alumni_member m')
            ->innerJoin('user u', 'u.id = m.user_id')
            ->innerJoin('alumni_graduation_year gy', 'gy.id = m.graduation_year_id')
            ->where(['u.status' => User::STATUS_ENABLED])
            ->andWhere(['!=', 'u.visibility', User::VISIBILITY_HIDDEN])
            ->andFilterWhere(['not in', 'u.id', $excluded])
            ->groupBy('gy.year')
            ->orderBy(['gy.year' => SORT_DESC])
            ->all();

        $this->view->setPageTitle('Yearbook');
        return $this->render('yearbook', ['years' => $rows]);
    }

    public function actionInvite()
    {
        $this->view->setPageTitle('Invite Batchmates');
        return $this->render('invite');
    }

    public function actionBusinessConnect()
    {
        return $this->renderListings(Listing::TYPE_BUSINESS, 'Business Connect', 'Discover startups, ventures and businesses run by DBIT alumni.');
    }

    public function actionContribute()
    {
        return $this->renderListings(Listing::TYPE_CONTRIBUTION, 'Contribute to DBIT', 'Offer mentoring, guest lectures, internships, resources or support to the DBIT community.');
    }

    public function actionMentorship()
    {
        return $this->renderListings(Listing::TYPE_MENTOR, 'Mentorship', 'Become a mentor or find an alumnus who can guide your next step.');
    }

    public function actionJobs()
    {
        return $this->renderListings(Listing::TYPE_JOB, 'Jobs', 'Post or find opportunities shared by the DBIT alumni network.');
    }

    public function actionInternships()
    {
        return $this->renderListings(Listing::TYPE_INTERNSHIP, 'Internships', 'Internship openings and early-career opportunities from alumni.');
    }

    public function actionCouchsurfing()
    {
        return $this->renderListings(Listing::TYPE_COUCH, 'Couchsurfing', 'Travel-friendly connections offered by alumni for fellow members.');
    }

    public function actionStories()
    {
        return $this->renderListings(Listing::TYPE_STORY, 'Alumni Stories', 'Achievements, journeys and experiences shared by the community.');
    }

    public function actionMemories()
    {
        return $this->renderListings(Listing::TYPE_MEMORY, 'Memories', 'Campus memories and moments shared by DBIT alumni.');
    }

    public function actionBirthdays()
    {
        $month = (int) date('n');
        $excluded = $this->excludedUserIds();
        $rows = (new Query())
            ->select(['p.user_id', 'p.birthday', 'day' => new Expression('DAY(p.birthday)')])
            ->from('profile p')
            ->innerJoin('user u', 'u.id = p.user_id')
            ->where(['u.status' => User::STATUS_ENABLED])
            ->andWhere(['!=', 'u.visibility', User::VISIBILITY_HIDDEN])
            ->andWhere(['not', ['p.birthday' => null]])
            ->andFilterWhere(['not in', 'p.user_id', $excluded])
            ->andWhere(new Expression('MONTH(p.birthday) = :month', [':month' => $month]))
            ->orderBy(['day' => SORT_ASC])
            ->all();

        $birthdays = [];
        foreach ($rows as $row) {
            $user = User::findOne(['id' => (int) $row['user_id']]);
            if ($user !== null) {
                $birthdays[] = ['user' => $user, 'day' => (int) $row['day']];
            }
        }
        $this->view->setPageTitle('Birthdays');
        return $this->render('birthdays', ['birthdays' => $birthdays, 'monthName' => date('F')]);
    }

    public function actionDigitalId()
    {
        $user = Yii::$app->user->identity;
        $member = Member::find()->where(['user_id' => (int) $user->id])->with(['course', 'department', 'graduationYear'])->one();
        $this->view->setPageTitle('Alumni Digital ID Card');
        return $this->render('digital-id', ['user' => $user, 'member' => $member]);
    }

    public function actionHelp()
    {
        return $this->renderStatic('help', 'How Do I');
    }

    public function actionFaqs()
    {
        return $this->renderStatic('faqs', 'FAQs');
    }

    public function actionContact()
    {
        $adminGroupId = Group::getAdminGroupId();
        $admin = User::find()
            ->innerJoin('group_user gu', 'gu.user_id = user.id')
            ->where(['gu.group_id' => $adminGroupId, 'user.status' => User::STATUS_ENABLED])
            ->orderBy(['user.id' => SORT_ASC])
            ->one();
        $contactEmail = $admin !== null ? (string) $admin->email : '';
        return $this->renderStatic('contact', 'Reach Out To Us', ['contactEmail' => $contactEmail]);
    }

    private function renderStatic(string $slug, string $title, array $params = [])
    {
        $this->view->setPageTitle($title);
        return $this->render('page', array_merge([
            'slug' => $slug,
            'pageTitle' => $title,
        ], $params));
    }

    private function excludedUserIds(): array
    {
        return BlocklistService::excludedUserIds(Yii::$app->user->identity);
    }

    private function renderListings(string $type, string $title, string $intro)
    {
        $excluded = $this->excludedUserIds();
        $query = Listing::find()
            ->where(['type' => $type, 'status' => Listing::STATUS_ACTIVE])
            ->with(['user.profile'])
            ->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC]);
        if ($excluded !== []) {
            $query->andWhere(['not in', 'user_id', $excluded]);
        }

        $pagination = new Pagination([
            'totalCount' => (int) (clone $query)->count(),
            'pageSize' => 12,
            'route' => Yii::$app->controller->getRoute(),
            'params' => Yii::$app->request->getQueryParams(),
        ]);
        $listings = $query->offset($pagination->offset)->limit($pagination->limit)->all();

        $this->view->setPageTitle($title);
        return $this->render('listings', [
            'type' => $type,
            'pageTitle' => $title,
            'intro' => $intro,
            'listings' => $listings,
            'pagination' => $pagination,
            'returnUrl' => Yii::$app->request->url,
        ]);
    }
}
