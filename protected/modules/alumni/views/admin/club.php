<?php

use humhub\components\View;
use humhub\helpers\Html;
use humhub\modules\alumni\models\Club;
use humhub\modules\alumni\models\ClubPosition;
use humhub\modules\user\models\User;

/** @var View $this */
/** @var Club $club */
/** @var ClubPosition[] $positions */
/** @var array<string, ClubPosition> $singleHolders */
/** @var User[] $users */
/** @var bool $canManageClubs */
/** @var string[] $managedPositions */

$isActive = $club->isActive();
$canMutate = $canManageClubs && $isActive;
$leader = $club->leader;
?>
<div class="alumni-page-header">
    <div>
        <div class="mb-1">
            <?= Html::a('&larr; All Clubs', ['/alumni/admin/clubs'], ['class' => 'small']) ?>
        </div>
        <h1><?= Html::encode($club->name) ?></h1>
        <p class="alumni-muted mb-0">
            <?php if (!empty($club->focus)): ?>
                Focus: <?= Html::encode($club->focus) ?> &middot;
            <?php endif; ?>
            Leader: <?= $leader !== null ? Html::encode($leader->username) : 'Not assigned' ?>
        </p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <span class="alumni-badge <?= $isActive ? 'alumni-badge-active' : 'alumni-badge-inactive' ?>">
            <?= Html::encode($club->getStatusLabel()) ?>
        </span>
        <?= Html::a('Club Directory', ['/alumni/club/index'], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
    </div>
</div>

<?php if (!empty($club->description)): ?>
    <div class="alumni-panel">
        <div class="alumni-club-description"><?= Html::encode($club->description) ?></div>
    </div>
<?php endif; ?>

<?php if (!$isActive): ?>
    <div class="alert alert-warning" role="status">
        This club is inactive. Leadership and committee changes are disabled until the club is activated.
    </div>
<?php endif; ?>

<?php if (!$canManageClubs): ?>
    <div class="alert alert-info" role="status">
        You have read-only access. Club leadership and committee changes require the Manage Clubs permission.
    </div>
<?php endif; ?>

<?php if ($canManageClubs): ?>
    <div class="alumni-panel">
        <h2 class="alumni-panel-title">Club Status</h2>
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="alumni-muted">
                <?= $isActive
                    ? 'Active clubs are visible in the club directory and accept committee changes.'
                    : 'Inactive clubs are hidden from non-managers and are read-only.' ?>
            </div>
            <?= Html::beginForm(['/alumni/admin/toggle-club'], 'post', ['class' => 'm-0']) ?>
                <?= Html::hiddenInput('club_id', (int) $club->id) ?>
                <?= Html::submitButton(
                    $isActive ? 'Deactivate Club' : 'Activate Club',
                    ['class' => 'btn btn-sm ' . ($isActive ? 'btn-outline-danger' : 'btn-outline-success')]
                ) ?>
            <?= Html::endForm() ?>
        </div>
    </div>
<?php endif; ?>

<div class="alumni-panel">
    <h2 class="alumni-panel-title">Club Leadership (President)</h2>

    <?php if ($leader !== null): ?>
        <p class="mb-3">
            Current leader: <strong><?= Html::encode($leader->username) ?></strong>
            <?php if (!empty($leader->displayName) && $leader->displayName !== $leader->username): ?>
                <span class="alumni-muted">(<?= Html::encode($leader->displayName) ?>)</span>
            <?php endif; ?>
        </p>
    <?php else: ?>
        <p class="alumni-muted mb-3">No club leader has been assigned yet.</p>
    <?php endif; ?>

    <?php if ($canMutate): ?>
        <?= Html::beginForm(['/alumni/admin/assign-leader'], 'post', ['class' => 'alumni-inline-form mb-3']) ?>
            <?= Html::hiddenInput('club_id', (int) $club->id) ?>
            <div class="form-group">
                <label for="alumni-assign-leader-user">Assign leader</label>
                <select name="user_id" id="alumni-assign-leader-user" class="form-select form-select-sm" required>
                    <option value="">Select user...</option>
                    <?php foreach ($users as $user): ?>
                        <option value="<?= (int) $user->id ?>">
                            <?= Html::encode($user->username) ?><?php if (!empty($user->displayName) && $user->displayName !== $user->username): ?> &mdash; <?= Html::encode($user->displayName) ?><?php endif; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?= Html::submitButton('Assign Leader', ['class' => 'btn btn-primary btn-sm']) ?>
        <?= Html::endForm() ?>
        <p class="alumni-muted small mb-3">
            Assigning a leader also makes them President in the committee, grants them Space administrator access
            in the linked HumHub Space and adds them to the Club Leaders group. Any previous leader is replaced.
        </p>

        <?php if ($leader !== null): ?>
            <?= Html::beginForm(['/alumni/admin/remove-leader'], 'post', ['class' => 'm-0']) ?>
                <?= Html::hiddenInput('club_id', (int) $club->id) ?>
                <?= Html::submitButton('Remove Leader', ['class' => 'btn btn-outline-danger btn-sm']) ?>
            <?= Html::endForm() ?>
        <?php endif; ?>
    <?php elseif ($canManageClubs && !$isActive): ?>
        <p class="alumni-muted mb-0">Activate the club to assign or remove its leader.</p>
    <?php endif; ?>
</div>

<div class="alumni-panel">
    <h2 class="alumni-panel-title">Committee Positions</h2>

    <?php if (empty($positions)): ?>
        <p class="alumni-empty mb-0">No committee positions have been assigned yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Position</th>
                        <th scope="col">Member</th>
                        <th scope="col">Appointed</th>
                        <?php if ($canMutate): ?>
                            <th scope="col" class="text-end">Actions</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($positions as $position): ?>
                        <?php $member = $position->user; ?>
                        <tr>
                            <td class="<?= $position->position === ClubPosition::POSITION_PRESIDENT ? 'alumni-position-president' : '' ?>">
                                <?= Html::encode($position->getPositionLabel()) ?>
                            </td>
                            <td>
                                <?php if ($member !== null): ?>
                                    <?= Html::encode($member->username) ?>
                                    <?php if (!empty($member->displayName) && $member->displayName !== $member->username): ?>
                                        <span class="alumni-muted">(<?= Html::encode($member->displayName) ?>)</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="alumni-muted">User #<?= (int) $position->user_id ?></span>
                                <?php endif; ?>
                            </td>
                            <td><?= Html::encode(substr((string) $position->created_at, 0, 10)) ?></td>
                            <?php if ($canMutate): ?>
                                <td class="text-end alumni-table-actions">
                                    <?php if ($position->position !== ClubPosition::POSITION_PRESIDENT): ?>
                                        <?= Html::beginForm(['/alumni/admin/remove-position'], 'post') ?>
                                            <?= Html::hiddenInput('club_id', (int) $club->id) ?>
                                            <?= Html::hiddenInput('user_id', (int) $position->user_id) ?>
                                            <?= Html::submitButton('Remove', ['class' => 'btn btn-outline-danger btn-sm']) ?>
                                        <?= Html::endForm() ?>
                                    <?php else: ?>
                                        <span class="alumni-muted small">Managed above</span>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <?php if ($canMutate): ?>
        <hr>
        <h3 class="h6">Assign Committee Position</h3>
        <?= Html::beginForm(['/alumni/admin/assign-position'], 'post', ['class' => 'alumni-inline-form']) ?>
            <?= Html::hiddenInput('club_id', (int) $club->id) ?>
            <div class="form-group">
                <label for="alumni-position-user">Member</label>
                <select name="user_id" id="alumni-position-user" class="form-select form-select-sm" required>
                    <option value="">Select user...</option>
                    <?php foreach ($users as $user): ?>
                        <option value="<?= (int) $user->id ?>">
                            <?= Html::encode($user->username) ?><?php if (!empty($user->displayName) && $user->displayName !== $user->username): ?> &mdash; <?= Html::encode($user->displayName) ?><?php endif; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="alumni-position-role">Position</label>
                <select name="position" id="alumni-position-role" class="form-select form-select-sm" required>
                    <option value="">Select position...</option>
                    <?php foreach ($managedPositions as $managedPosition): ?>
                        <?php
                        $holder = $singleHolders[$managedPosition] ?? null;
                        $holderName = $holder !== null
                            ? ($holder->user !== null ? $holder->user->username : 'user #' . $holder->user_id)
                            : null;
                        $optionLabel = ClubPosition::labelFor($managedPosition)
                            . ($holderName !== null ? ' — held by ' . $holderName : '');
                        ?>
                        <option value="<?= Html::encode($managedPosition) ?>"<?= $holder !== null ? ' disabled' : '' ?>>
                            <?= Html::encode($optionLabel) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?= Html::submitButton('Assign Position', ['class' => 'btn btn-primary btn-sm']) ?>
        <?= Html::endForm() ?>
        <p class="alumni-muted small mb-0 mt-2">
            Single-holder positions (Vice President, Secretary, Treasurer) must be vacated before another member
            can be assigned. Assigning a new position to an existing committee member updates their role.
        </p>
    <?php elseif ($canManageClubs && !$isActive): ?>
        <p class="alumni-muted mb-0 mt-3">Activate the club to change committee assignments.</p>
    <?php endif; ?>
</div>
