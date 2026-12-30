<?php

use humhub\components\View;
use humhub\helpers\Html;
use humhub\modules\alumni\models\Club;

/** @var View $this */
/** @var Club[] $clubs */
/** @var bool $isManager */
?>
<div class="alumni-page-header">
    <div>
        <h1>Official Clubs</h1>
        <p class="alumni-muted mb-0">
            Explore the official and recognised clubs of the college community.
            <?php if ($isManager): ?>
                As a club manager you can also see inactive clubs.
            <?php endif; ?>
        </p>
    </div>
    <?php if ($isManager): ?>
        <?= Html::a('Manage Clubs', ['/alumni/admin/clubs'], ['class' => 'btn btn-outline-primary btn-sm']) ?>
    <?php endif; ?>
</div>

<?php if (empty($clubs)): ?>
    <div class="alumni-panel">
        <p class="alumni-empty mb-0">No clubs are available right now.</p>
    </div>
<?php else: ?>
    <div class="alumni-card-grid">
        <?php foreach ($clubs as $club): ?>
            <div class="alumni-card">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <h3 class="h5 mb-0"><?= Html::encode($club->name) ?></h3>
                    <span class="alumni-badge <?= $club->isActive() ? 'alumni-badge-active' : 'alumni-badge-inactive' ?>">
                        <?= Html::encode($club->getStatusLabel()) ?>
                    </span>
                </div>

                <?php if (!empty($club->focus)): ?>
                    <p class="alumni-muted mb-2">Focus: <?= Html::encode($club->focus) ?></p>
                <?php endif; ?>

                <?php if (!empty($club->description)): ?>
                    <p class="alumni-club-description"><?= Html::encode($club->description) ?></p>
                <?php endif; ?>

                <ul class="alumni-meta-list mb-3">
                    <li>
                        <span class="alumni-meta-label">Club Leader</span><br>
                        <?php if ($club->leader !== null): ?>
                            <?= Html::encode($club->leader->username) ?>
                        <?php else: ?>
                            <span class="alumni-muted">Not assigned</span>
                        <?php endif; ?>
                    </li>
                    <li>
                        <span class="alumni-meta-label">Committee Positions</span><br>
                        <?= count($club->positions) ?>
                    </li>
                </ul>

                <?php if ($club->isActive()): ?>
                    <?= Html::a(
                        'View Committee',
                        ['/alumni/club/committee', 'id' => (int) $club->id],
                        ['class' => 'btn btn-primary btn-sm']
                    ) ?>
                <?php elseif ($isManager): ?>
                    <?= Html::a(
                        'View Committee (Read-only)',
                        ['/alumni/club/committee', 'id' => (int) $club->id],
                        ['class' => 'btn btn-outline-secondary btn-sm']
                    ) ?>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
