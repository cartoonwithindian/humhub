<?php

namespace humhub\modules\alumni\permissions;

use humhub\modules\admin\components\BaseAdminPermission;
use Yii;

class ManageEvents extends BaseAdminPermission
{
    protected $id = 'alumni_manage_events';
    protected $moduleId = 'alumni';

    public function __construct($config = [])
    {
        parent::__construct($config);
        $this->title = Yii::t('AlumniModule.base', 'Manage Events');
        $this->description = Yii::t('AlumniModule.base', 'Reserved for alumni event management.');
    }
}
