<?php

use humhub\components\View;
use humhub\helpers\Html;
use humhub\modules\alumni\models\GraduationYear;
use humhub\modules\alumni\services\ReferenceDataService;

/** @var View $this */
/** @var string $type */
/** @var string $label */
/** @var \yii\db\ActiveRecord[] $entries */

$tabs = [
    ReferenceDataService::TYPE_DEPARTMENT => 'Departments',
    ReferenceDataService::TYPE_COURSE => 'Courses',
    ReferenceDataService::TYPE_YEAR => 'Graduation Years',
];
$isYear = $type === ReferenceDataService::TYPE_YEAR;
?>
<div class="alumni-page-header">
    <div>
        <h1>Reference Data</h1>
        <p class="alumni-muted mb-0">Editable departments, courses and graduation years used across the platform.</p>
    </div>
    <?= Html::a('Alumni Hub', ['/alumni/dashboard'], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
</div>

<ul class="nav nav-pills mb-3">
    <?php foreach ($tabs as $tabType => $tabLabel): ?>
        <li class="nav-item">
            <?= Html::a(
                Html::encode($tabLabel),
                ['/alumni/admin/reference', 'type' => $tabType],
                ['class' => 'nav-link' . ($type === $tabType ? ' active' : '')]
            ) ?>
        </li>
    <?php endforeach; ?>
</ul>

<div class="alumni-panel">
    <h2 class="alumni-panel-title">Add <?= Html::encode($label) ?></h2>
    <?= Html::beginForm(['/alumni/admin/add-reference'], 'post', ['class' => 'alumni-inline-form']) ?>
        <?= Html::hiddenInput('type', $type) ?>
        <div class="form-group">
            <label for="alumni-reference-add">New <?= Html::encode($label) ?></label>
            <?php if ($isYear): ?>
                <input type="number" name="value" id="alumni-reference-add" class="form-control form-control-sm"
                       min="<?= GraduationYear::MIN_YEAR ?>" max="<?= GraduationYear::MAX_YEAR ?>" step="1" required>
            <?php else: ?>
                <input type="text" name="value" id="alumni-reference-add" class="form-control form-control-sm"
                       maxlength="150" required>
            <?php endif; ?>
        </div>
        <?= Html::submitButton('Add', ['class' => 'btn btn-primary btn-sm']) ?>
    <?= Html::endForm() ?>
</div>

<div class="alumni-panel">
    <h2 class="alumni-panel-title"><?= Html::encode($label) ?> (<?= count($entries) ?>)</h2>

    <?php if (empty($entries)): ?>
        <p class="alumni-empty mb-0">No entries exist yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Value</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($entries as $entry): ?>
                        <?php $display = ReferenceDataService::displayValue($entry); ?>
                        <tr>
                            <td>
                                <?= Html::beginForm(['/alumni/admin/rename-reference'], 'post', ['class' => 'alumni-inline-form']) ?>
                                    <?= Html::hiddenInput('type', $type) ?>
                                    <?= Html::hiddenInput('id', (int) $entry->id) ?>
                                    <?php if ($isYear): ?>
                                        <input type="number" name="value" class="form-control form-control-sm"
                                               aria-label="Graduation year <?= Html::encode($display) ?>"
                                               value="<?= Html::encode($display) ?>"
                                               min="<?= GraduationYear::MIN_YEAR ?>" max="<?= GraduationYear::MAX_YEAR ?>"
                                               step="1" required>
                                    <?php else: ?>
                                        <input type="text" name="value" class="form-control form-control-sm"
                                               aria-label="Name for <?= Html::encode($display) ?>"
                                               value="<?= Html::encode($display) ?>" maxlength="150" required>
                                    <?php endif; ?>
                                    <?= Html::submitButton('Rename', ['class' => 'btn btn-outline-primary btn-sm']) ?>
                                <?= Html::endForm() ?>
                            </td>
                            <td>
                                <span class="alumni-badge <?= (int) $entry->is_active === 1 ? 'alumni-badge-active' : 'alumni-badge-inactive' ?>">
                                    <?= (int) $entry->is_active === 1 ? 'Active' : 'Inactive' ?>
                                </span>
                            </td>
                            <td class="text-end alumni-table-actions">
                                <?= Html::beginForm(['/alumni/admin/toggle-reference'], 'post') ?>
                                    <?= Html::hiddenInput('type', $type) ?>
                                    <?= Html::hiddenInput('id', (int) $entry->id) ?>
                                    <?= Html::submitButton(
                                        (int) $entry->is_active === 1 ? 'Deactivate' : 'Activate',
                                        ['class' => 'btn btn-sm ' . ((int) $entry->is_active === 1 ? 'btn-outline-danger' : 'btn-outline-success')]
                                    ) ?>
                                <?= Html::endForm() ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
