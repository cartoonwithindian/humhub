<?php

use humhub\components\View;
use humhub\helpers\Html;

/** @var View $this */
/** @var string $name */
/** @var string $focus */
/** @var string $description */
?>
<div class="alumni-page-header">
    <div>
        <div class="mb-1">
            <?= Html::a('&larr; All Clubs', ['/alumni/admin/clubs'], ['class' => 'small']) ?>
        </div>
        <h1>Create Club</h1>
        <p class="alumni-muted mb-0">Create a new club and its linked HumHub Space.</p>
    </div>
</div>

<div class="alumni-panel">
    <?= Html::beginForm(['/alumni/admin/create-club'], 'post') ?>
        <div class="mb-3">
            <label for="alumni-club-name" class="form-label">Club Name</label>
            <input type="text" name="name" id="alumni-club-name" class="form-control" maxlength="100"
                   value="<?= Html::encode($name) ?>" required>
            <div class="form-text">
                Maximum 100 characters. If no HumHub Space with the same name already exists, the name must be
                45 characters or fewer because a new Space will be created with it.
            </div>
        </div>

        <div class="mb-3">
            <label for="alumni-club-focus" class="form-label">Focus Area <span class="alumni-muted">(optional)</span></label>
            <input type="text" name="focus" id="alumni-club-focus" class="form-control" maxlength="120"
                   value="<?= Html::encode($focus) ?>">
        </div>

        <div class="mb-3">
            <label for="alumni-club-description" class="form-label">Description <span class="alumni-muted">(optional)</span></label>
            <textarea name="description" id="alumni-club-description" class="form-control" rows="4"><?= Html::encode($description) ?></textarea>
        </div>

        <div class="d-flex gap-2">
            <?= Html::submitButton('Create Club', ['class' => 'btn btn-primary']) ?>
            <?= Html::a('Cancel', ['/alumni/admin/clubs'], ['class' => 'btn btn-outline-secondary']) ?>
        </div>
    <?= Html::endForm() ?>
</div>
