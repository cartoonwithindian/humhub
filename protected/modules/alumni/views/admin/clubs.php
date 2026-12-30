<?php

use humhub\components\View;
use humhub\helpers\Html;

/** @var View $this */
/** @var \humhub\modules\alumni\models\Club[] $clubs */
/** @var bool $canManageClubs */
?>
<div class="alumni-page-header">
    <div>
        <h1>Clubs &amp; Committees</h1>
        <p class="alumni-muted mb-0">All clubs, including inactive ones, with their leaders and committee assignments.</p>
    </div>
    <div class="d-flex gap-2">
        <?php if ($canManageClubs): ?>
            <?= Html::a('Create Club', ['/alumni/admin/create-club'], ['class' => 'btn btn-primary btn-sm']) ?>
        <?php endif; ?>
        <?= Html::a('Alumni Hub', ['/alumni/dashboard'], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
    </div>
</div>

<?php if (empty($clubs)): ?>
    <div class="alumni-panel">
        <p class="alumni-empty mb-0">No clubs exist yet.</p>
    </div>
<?php else: ?>
    <div class="alumni-panel">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Club</th>
                        <th scope="col">Focus Area</th>
                        <th scope="col">Club Leader</th>
                        <th scope="col">Committee Positions</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($clubs as $club): ?>
                        <tr>
                            <td>
                                <?= Html::a(Html::encode($club->name), ['/alumni/admin/club', 'id' => (int) $club->id]) ?>
                            </td>
                            <td><?= Html::encode($club->focus ?: '—') ?></td>
                            <td>
                                <?php if ($club->leader !== null): ?>
                                    <?= Html::encode($club->leader->username) ?>
                                <?php else: ?>
                                    <span class="alumni-muted">Not assigned</span>
                                <?php endif; ?>
                            </td>
                            <td><?= count($club->positions) ?></td>
                            <td>
                                <span class="alumni-badge <?= $club->isActive() ? 'alumni-badge-active' : 'alumni-badge-inactive' ?>">
                                    <?= Html::encode($club->getStatusLabel()) ?>
                                </span>
                            </td>
                            <td class="text-end alumni-table-actions">
                                <?= Html::a(
                                    'Manage',
                                    ['/alumni/admin/club', 'id' => (int) $club->id],
                                    ['class' => 'btn btn-sm btn-outline-primary']
                                ) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
