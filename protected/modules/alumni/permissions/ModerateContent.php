<?php

namespace humhub\modules\alumni\permissions;

use humhub\modules\admin\components\BaseAdminPermission;
use Yii;

class ModerateContent extends BaseAdminPermission
{
    protected $id = 'alumni_moderate_content';
    protected $moduleId = 'alumni';

    public function __construct($config = [])
    {
        parent::__construct($config);
        $this->title = Yii::t('AlumniModule.base', 'Moderate Content');
        $this->description = Yii::t('AlumniModule.base', 'Reserved for moderation of alumni-generated content.');
    }
}
