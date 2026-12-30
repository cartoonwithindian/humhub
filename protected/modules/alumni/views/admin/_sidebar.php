<?php

use humhub\helpers\ControllerHelper;
use humhub\helpers\Html;
use humhub\modules\alumni\permissions\ManageClubs;
use humhub\modules\alumni\permissions\ManagePlatform;
use humhub\modules\alumni\permissions\ViewAuditLog;

$canManageClubs = Yii::$app->user->can(ManageClubs::class);
$canManagePlatform = Yii::$app->user->can(ManagePlatform::class);
$canViewAudit = Yii::$app->user->can(ViewAuditLog::class);

$overviewActive = ControllerHelper::isActivePath('alumni', 'admin', ['index']);
$clubsActive = ControllerHelper::isActivePath('alumni', 'admin', ['clubs', 'club', 'create-club']);
$referenceActive = ControllerHelper::isActivePath('alumni', 'admin', ['reference']);
$auditActive = ControllerHelper::isActivePath('alumni', 'admin', ['audit']);
?>
<div class="alumni-panel">
    <div class="alumni-panel-title">Alumni Admin Portal</div>
    <nav class="nav flex-column alumni-admin-nav" aria-label="Alumni administration">
        <?= Html::a(
            'Overview',
            ['/alumni/admin/index'],
            ['class' => 'nav-link' . ($overviewActive ? ' active' : '')]
        ) ?>

        <?php if ($canManageClubs || $canManagePlatform): ?>
            <?= Html::a(
                'Clubs & Committees',
                ['/alumni/admin/clubs'],
                ['class' => 'nav-link' . ($clubsActive ? ' active' : '')]
            ) ?>
        <?php endif; ?>

        <?php if ($canManagePlatform): ?>
            <?= Html::a(
                'Reference Data',
                ['/alumni/admin/reference'],
                ['class' => 'nav-link' . ($referenceActive ? ' active' : '')]
            ) ?>
        <?php endif; ?>

        <?php if ($canViewAudit): ?>
            <?= Html::a(
                'Audit Log',
                ['/alumni/admin/audit'],
                ['class' => 'nav-link' . ($auditActive ? ' active' : '')]
            ) ?>
        <?php endif; ?>
    </nav>
    <hr>
    <div class="d-grid gap-2">
        <?= Html::a('Alumni Hub', ['/alumni/dashboard'], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
        <?= Html::a('Club Directory', ['/alumni/club/index'], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
    </div>
</div>
