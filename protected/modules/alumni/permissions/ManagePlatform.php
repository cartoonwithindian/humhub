<?php

namespace humhub\modules\alumni\permissions;

use humhub\modules\admin\components\BaseAdminPermission;
use Yii;

class ManagePlatform extends BaseAdminPermission
{
    protected $id = 'alumni_manage_platform';
    protected $moduleId = 'alumni';

    public function __construct($config = [])
    {
        parent::__construct($config);
        $this->title = Yii::t('AlumniModule.base', 'Manage Alumni Platform');
        $this->description = Yii::t('AlumniModule.base', 'Can configure the Alumni platform, reference data and view platform KPIs.');
    }
}
