<?php

namespace humhub\modules\alumni\permissions;

use humhub\modules\admin\components\BaseAdminPermission;
use Yii;

class VerifyAlumni extends BaseAdminPermission
{
    protected $id = 'alumni_verify_alumni';
    protected $moduleId = 'alumni';

    public function __construct($config = [])
    {
        parent::__construct($config);
        $this->title = Yii::t('AlumniModule.base', 'Verify Alumni');
        $this->description = Yii::t('AlumniModule.base', 'Can review alumni verification requests and approve or reject alumni status.');
    }
}
