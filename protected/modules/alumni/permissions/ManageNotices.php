<?php

namespace humhub\modules\alumni\permissions;

use humhub\modules\admin\components\BaseAdminPermission;
use Yii;

class ManageNotices extends BaseAdminPermission
{
    protected $id = 'alumni_manage_notices';
    protected $moduleId = 'alumni';

    public function __construct($config = [])
    {
        parent::__construct($config);
        $this->title = Yii::t('AlumniModule.base', 'Manage Notices');
        $this->description = Yii::t('AlumniModule.base', 'Reserved for alumni notice board management.');
    }
}
