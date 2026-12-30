<?php

namespace humhub\modules\alumni\permissions;

use humhub\modules\admin\components\BaseAdminPermission;
use Yii;

class ManageJobs extends BaseAdminPermission
{
    protected $id = 'alumni_manage_jobs';
    protected $moduleId = 'alumni';

    public function __construct($config = [])
    {
        parent::__construct($config);
        $this->title = Yii::t('AlumniModule.base', 'Manage Jobs');
        $this->description = Yii::t('AlumniModule.base', 'Reserved for alumni job and internship management.');
    }
}
