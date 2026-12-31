<?php

namespace humhub\modules\alumni\controllers;

use humhub\components\access\ControllerAccess;
use humhub\modules\alumni\components\AlumniController;
use humhub\modules\alumni\services\DirectoryService;
use humhub\modules\user\permissions\PeopleAccess;
use Yii;
use yii\data\Pagination;

class DirectoryController extends AlumniController
{
    protected function getAccessRules()
    {
        return [
            [ControllerAccess::RULE_LOGGED_IN_ONLY],
            ['permissions' => [PeopleAccess::class]],
        ];
    }

    public function actionIndex()
    {
        $filters = DirectoryService::normalizedFilters();
        $query = DirectoryService::buildQuery($filters);

        $total = (int) (clone $query)->count();
        $paginationParams = DirectoryService::queryString($filters);
        $paginationParams['page'] = max(1, (int) Yii::$app->request->get('page', 1));
        $pagination = new Pagination([
            'totalCount' => $total,
            'pageSize' => DirectoryService::PAGE_SIZE,
            'route' => '/alumni/directory/index',
            'params' => $paginationParams,
            'pageParam' => 'page',
        ]);

        $members = $query->offset($pagination->offset)->limit($pagination->limit)->all();
        $options = DirectoryService::getFilterOptions();

        $this->view->setPageTitle('Alumni Directory');
        return $this->render('index', [
            'members' => $members,
            'total' => $total,
            'pagination' => $pagination,
            'filters' => $filters,
            'options' => $options,
            'hasActiveFilters' => count(DirectoryService::queryString($filters)) > 0,
        ]);
    }
}
