<?php

use humhub\components\View;
use humhub\helpers\Html;
use humhub\modules\alumni\models\AuditLog;
use humhub\widgets\bootstrap\LinkPager;

/** @var View $this */
/** @var AuditLog[] $entries */
/** @var \yii\data\Pagination $pagination */
?>
<div class="alumni-page-header">
    <div>
        <h1>Audit Log</h1>
        <p class="alumni-muted mb-0">
            <?= (int) $pagination->totalCount ?> recorded platform actions, most recent first.
        </p>
    </div>
    <?= Html::a('Alumni Hub', ['/alumni/dashboard'], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
</div>

<div class="alumni-panel">
    <?php if (empty($entries)): ?>
        <p class="alumni-empty mb-0">No audit entries have been recorded yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-sm align-top mb-0">
                <thead>
                    <tr>
                        <th scope="col">Time</th>
                        <th scope="col">Actor</th>
                        <th scope="col">Action</th>
                        <th scope="col">Summary</th>
                        <th scope="col">Target</th>
                        <th scope="col">IP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($entries as $entry): ?>
                        <?php
                        $metadataDisplay = null;
                        if (!empty($entry->metadata)) {
                            $decoded = json_decode((string) $entry->metadata, true);
                            $metadataDisplay = $decoded !== null
                                ? json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                                : (string) $entry->metadata;
                        }
                        ?>
                        <tr>
                            <td class="text-nowrap"><?= Html::encode((string) $entry->created_at) ?></td>
                            <td><?= Html::encode($entry->getActorName()) ?></td>
                            <td><code><?= Html::encode($entry->action) ?></code></td>
                            <td class="alumni-audit-summary">
                                <?= Html::encode($entry->summary) ?>
                                <?php if ($metadataDisplay !== null): ?>
                                    <details class="mt-1">
                                        <summary class="small alumni-muted">Metadata</summary>
                                        <div class="alumni-audit-meta"><pre class="mb-0"><?= Html::encode($metadataDisplay) ?></pre></div>
                                    </details>
                                <?php endif; ?>
                            </td>
                            <td class="text-nowrap">
                                <?php if ($entry->target_type !== null): ?>
                                    <?= Html::encode($entry->target_type) ?><?php if ($entry->target_id !== null): ?> #<?= (int) $entry->target_id ?><?php endif; ?>
                                <?php else: ?>
                                    &mdash;
                                <?php endif; ?>
                            </td>
                            <td class="text-nowrap"><?= Html::encode($entry->ip_address ?: '—') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            <?= LinkPager::widget(['pagination' => $pagination]) ?>
        </div>
    <?php endif; ?>
</div>
