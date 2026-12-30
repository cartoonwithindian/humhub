<?php

namespace humhub\modules\alumni\permissions;

use humhub\modules\admin\components\BaseAdminPermission;
use Yii;

class ExportData extends BaseAdminPermission
{
    protected $id = 'alumni_export_data';
    protected $moduleId = 'alumni';

    public function __construct($config = [])
    {
        parent::__construct($config);
        $this->title = Yii::t('AlumniModule.base', 'Export Data');
        $this->description = Yii::t('AlumniModule.base', 'Reserved for exporting alumni platform data.');
    }
}
