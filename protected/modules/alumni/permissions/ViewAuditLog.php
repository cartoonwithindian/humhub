<?php

namespace humhub\modules\alumni\permissions;

use humhub\modules\admin\components\BaseAdminPermission;
use Yii;

class ViewAuditLog extends BaseAdminPermission
{
    protected $id = 'alumni_view_audit_log';
    protected $moduleId = 'alumni';

    public function __construct($config = [])
    {
        parent::__construct($config);
        $this->title = Yii::t('AlumniModule.base', 'View Audit Log');
        $this->description = Yii::t('AlumniModule.base', 'Can view the Alumni platform audit log.');
    }
}
