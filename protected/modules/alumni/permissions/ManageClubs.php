<?php

namespace humhub\modules\alumni\permissions;

use humhub\modules\admin\components\BaseAdminPermission;
use Yii;

class ManageClubs extends BaseAdminPermission
{
    protected $id = 'alumni_manage_clubs';
    protected $moduleId = 'alumni';

    public function __construct($config = [])
    {
        parent::__construct($config);
        $this->title = Yii::t('AlumniModule.base', 'Manage Clubs');
        $this->description = Yii::t('AlumniModule.base', 'Can create clubs, assign or remove club leaders, manage club committees and change club status.');
    }
}
