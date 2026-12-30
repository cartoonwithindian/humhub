<?php

use humhub\components\View;
use humhub\helpers\Html;

/** @var View $this */
/** @var array $stats */
/** @var bool $canManageClubs */
/** @var bool $canManagePlatform */
/** @var bool $canViewAudit */
/** @var bool $canManageCore */

$kpiLabels = [
    'community_members' => 'Community Members',
    'pending_registrations' => 'Pending Registrations',
    'active_clubs' => 'Active Clubs',
    'inactive_clubs' => 'Inactive Clubs',
    'total_clubs' => 'Total Clubs',
    'committee_positions' => 'Committee Positions',
    'verified_alumni' => 'Verified Alumni',
];
?>
<div class="alumni-page-header">
    <div>
        <h1>Alumni Admin Portal</h1>
        <p class="alumni-muted mb-0">Operational overview for the Alumni Network &amp; Student Engagement platform.</p>
    </div>
    <?= Html::a('Alumni Hub', ['/alumni/dashboard'], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
</div>

<?php if ($canManagePlatform): ?>
    <div class="alumni-kpi-grid">
        <?php foreach ($kpiLabels as $key => $label): ?>
            <div class="alumni-kpi">
                <div class="alumni-kpi-value"><?= (int) ($stats[$key] ?? 0) ?></div>
                <div class="alumni-kpi-label"><?= Html::encode($label) ?></div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if (!$canManageClubs && !$canManagePlatform && !$canViewAudit): ?>
    <div class="alert alert-info" role="status">
        Your Alumni administration permissions are active, but Phase 1 management tools require
        Manage Clubs, Manage Alumni Platform or View Audit Log access. Use the navigation to return
        to the Alumni Hub or Club Directory.
    </div>
<?php endif; ?>

<div class="alumni-card-grid">
    <?php if ($canManageClubs || $canManagePlatform): ?>
        <div class="alumni-card">
            <h3 class="h5">Clubs &amp; Committees</h3>
            <p class="alumni-muted">Review all clubs, linked HumHub Spaces, club leaders and committee assignments.</p>
            <?= Html::a('Open Clubs &amp; Committees', ['/alumni/admin/clubs'], ['class' => 'btn btn-primary btn-sm']) ?>
        </div>
    <?php endif; ?>

    <?php if ($canManagePlatform): ?>
        <div class="alumni-card">
            <h3 class="h5">Reference Data</h3>
            <p class="alumni-muted">
                <?= (int) ($stats['departments'] ?? 0) ?> active departments,
                <?= (int) ($stats['courses'] ?? 0) ?> active courses and
                <?= (int) ($stats['graduation_years'] ?? 0) ?> active graduation years.
            </p>
            <?= Html::a('Manage Reference Data', ['/alumni/admin/reference'], ['class' => 'btn btn-primary btn-sm']) ?>
        </div>
    <?php endif; ?>

    <?php if ($canViewAudit): ?>
        <div class="alumni-card">
            <h3 class="h5">Audit Log</h3>
            <p class="alumni-muted"><?= (int) ($stats['audit_entries'] ?? 0) ?> recorded platform actions.</p>
            <?= Html::a('View Audit Log', ['/alumni/admin/audit'], ['class' => 'btn btn-primary btn-sm']) ?>
        </div>
    <?php endif; ?>
</div>

<?php if ($canManagePlatform && $canManageCore): ?>
    <div class="alumni-panel mt-4">
        <h3 class="alumni-panel-title">Core HumHub Administration</h3>
        <div class="d-flex flex-wrap gap-2">
            <?= Html::a('Pending Approvals', ['/admin/approval'], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
            <?= Html::a('Users', ['/admin/user/list'], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
            <?= Html::a('Groups', ['/admin/group'], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
            <?= Html::a('Spaces', ['/admin/space'], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
        </div>
    </div>
<?php endif; ?>
