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
/** @var bool $canManageActive */
/** @var bool $canManageClubs */
/** @var bool $isLeader */
/** @var string[] $managedPositions */
/** @var User[] $users */

$leader = $club->leader;
?>
<div class="alumni-page-header">
    <div>
        <div class="mb-1">
            <?= Html::a('&larr; All Clubs', ['/alumni/club/index'], ['class' => 'small']) ?>
        </div>
        <h1><?= Html::encode($club->name) ?></h1>
        <p class="alumni-muted mb-0">
            <?php if (!empty($club->focus)): ?>
                Focus: <?= Html::encode($club->focus) ?> &middot;
            <?php endif; ?>
            Club Leader: <?= $leader !== null ? Html::encode($leader->username) : 'Not assigned' ?>
        </p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <span class="alumni-badge <?= $club->isActive() ? 'alumni-badge-active' : 'alumni-badge-inactive' ?>">
            <?= Html::encode($club->getStatusLabel()) ?>
        </span>
        <?php if ($isLeader): ?>
            <span class="alumni-badge alumni-badge-role">Club Leader</span>
        <?php elseif ($canManageClubs): ?>
            <span class="alumni-badge alumni-badge-role">Club Administrator</span>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($club->description)): ?>
    <div class="alumni-panel">
        <div class="alumni-club-description"><?= Html::encode($club->description) ?></div>
    </div>
<?php endif; ?>

<?php if (!$club->isActive()): ?>
    <div class="alert alert-warning" role="status">
        This club is inactive and read-only. Committee assignments cannot be changed.
    </div>
<?php endif; ?>

<div class="alumni-panel">
    <h2 class="alumni-panel-title">Club Committee</h2>

    <?php if (empty($positions)): ?>
        <p class="alumni-empty mb-0">No committee positions have been assigned yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Position</th>
                        <th scope="col">Member</th>
                        <th scope="col">Since</th>
                        <?php if ($canManageActive): ?>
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
                                <?php if ($position->position === ClubPosition::POSITION_PRESIDENT): ?>
                                    <span class="alumni-badge alumni-badge-role ms-1">President</span>
                                <?php endif; ?>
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
                            <?php if ($canManageActive): ?>
                                <td class="text-end alumni-table-actions">
                                    <?php if ($position->position !== ClubPosition::POSITION_PRESIDENT): ?>
                                        <?= Html::beginForm(['/alumni/club/remove-position'], 'post') ?>
                                            <?= Html::hiddenInput('club_id', (int) $club->id) ?>
                                            <?= Html::hiddenInput('user_id', (int) $position->user_id) ?>
                                            <?= Html::submitButton('Remove', ['class' => 'btn btn-outline-danger btn-sm']) ?>
                                        <?= Html::endForm() ?>
                                    <?php else: ?>
                                        <span class="alumni-muted small">Assigned by admin</span>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php if ($canManageActive): ?>
    <div class="alumni-panel">
        <h2 class="alumni-panel-title">Assign Committee Position</h2>
        <?= Html::beginForm(['/alumni/club/assign-position'], 'post', ['class' => 'alumni-inline-form']) ?>
            <?= Html::hiddenInput('club_id', (int) $club->id) ?>
            <div class="form-group">
                <label for="alumni-committee-user">Member</label>
                <select name="user_id" id="alumni-committee-user" class="form-select form-select-sm" required>
                    <option value="">Select member...</option>
                    <?php foreach ($users as $user): ?>
                        <?php if ($club->leader_user_id !== null && (int) $club->leader_user_id === (int) $user->id) {
                            continue;
                        } ?>
                        <option value="<?= (int) $user->id ?>">
                            <?= Html::encode($user->username) ?><?php if (!empty($user->displayName) && $user->displayName !== $user->username): ?> &mdash; <?= Html::encode($user->displayName) ?><?php endif; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="alumni-committee-position">Position</label>
                <select name="position" id="alumni-committee-position" class="form-select form-select-sm" required>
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
            Only this club's leader and club administrators can change committee assignments.
            The President / Club Leader is assigned by a platform administrator.
        </p>
    </div>
<?php elseif ($club->isActive()): ?>
    <p class="alumni-muted">
        Only this club's leader or a club administrator can change committee assignments.
    </p>
<?php endif; ?>
