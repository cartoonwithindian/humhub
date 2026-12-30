<?php

namespace humhub\modules\alumni\services;

use humhub\modules\alumni\models\AuditLog;
use RuntimeException;
use Throwable;
use Yii;

class AuditService
{
    /**
     * Writes an audit log record. Never swallows write failures: callers run
     * this inside their mutation transaction so a failed audit rolls back.
     */
    public static function log(
        string $action,
        string $summary,
        ?string $targetType = null,
        ?int $targetId = null,
        array $metadata = [],
        ?int $actorUserId = null
    ): AuditLog {
        if ($actorUserId === null && isset(Yii::$app->user) && !Yii::$app->user->isGuest) {
            $actorUserId = (int) Yii::$app->user->id;
        }

        $ipAddress = null;
        $request = Yii::$app->request ?? null;
        if ($request instanceof \yii\web\Request) {
            try {
                $ipAddress = $request->getUserIP() ?: null;
            } catch (Throwable $e) {
                $ipAddress = null;
            }
        }

        $metadataJson = null;
        if ($metadata !== []) {
            $encoded = json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($encoded === false) {
                throw new RuntimeException('Could not encode audit metadata.');
            }
            $metadataJson = $encoded;
        }

        $log = new AuditLog();
        $log->actor_user_id = $actorUserId ?: null;
        $log->action = mb_substr($action, 0, 100);
        $log->target_type = $targetType !== null ? mb_substr($targetType, 0, 100) : null;
        $log->target_id = $targetId;
        $log->summary = mb_substr($summary, 0, 500);
        $log->metadata = $metadataJson;
        $log->ip_address = $ipAddress !== null ? mb_substr($ipAddress, 0, 45) : null;
        $log->created_at = date('Y-m-d H:i:s');

        if (!$log->save()) {
            $errors = $log->getFirstErrors();
            throw new RuntimeException('Audit log write failed: ' . ($errors ? reset($errors) : 'unknown error'));
        }

        return $log;
    }
}
