<?php

namespace humhub\modules\alumni\controllers;

use humhub\components\access\ControllerAccess;
use humhub\modules\alumni\components\AlumniController;
use humhub\modules\alumni\models\Message;
use humhub\modules\alumni\services\BlocklistService;
use humhub\modules\user\models\User;
use Yii;
use yii\web\NotFoundHttpException;

class MessagesController extends AlumniController
{
    protected function getAccessRules()
    {
        return [[ControllerAccess::RULE_LOGGED_IN_ONLY]];
    }

    public function actionIndex()
    {
        $userId = $this->currentUserId();
        $conversations = Message::conversationSummaries($userId);
        $this->view->setPageTitle('Messages');
        return $this->render('index', [
            'conversations' => $conversations,
        ]);
    }

    public function actionCompose($to = null)
    {
        $userId = $this->currentUserId();
        $currentUser = Yii::$app->user->identity;
        $recipient = null;
        $messages = [];
        $excluded = BlocklistService::excludedUserIds($currentUser);

        if ($to !== null) {
            $recipient = User::find()
                ->where(['id' => (int) $to, 'status' => User::STATUS_ENABLED])
                ->one();
            if (!$recipient instanceof User || (int) $recipient->id === $userId
                || BlocklistService::isBlockedBetween($currentUser, $recipient)) {
                throw new NotFoundHttpException('Alumni member not found.');
            }
            Message::markConversationRead($userId, (int) $recipient->id);
            $messages = Message::conversationQuery($userId, (int) $recipient->id)->all();
        }

        $suggestions = [];
        if ($recipient === null) {
            $query = User::find()
                ->where(['status' => User::STATUS_ENABLED])
                ->andWhere(['!=', 'id', $userId]);
            if ($excluded !== []) {
                $query->andWhere(['not in', 'id', $excluded]);
            }
            $suggestions = $query
                ->orderBy(['last_login' => SORT_DESC, 'id' => SORT_DESC])
                ->limit(12)
                ->all();
        }

        $this->view->setPageTitle($recipient ? ('Message ' . ($recipient->displayName ?: $recipient->username)) : 'New Message');
        return $this->render('compose', [
            'recipient' => $recipient,
            'messages' => $messages,
            'suggestions' => $suggestions,
        ]);
    }

    public function actionSend()
    {
        $this->forcePostRequest();
        $userId = $this->currentUserId();
        $recipientId = (int) Yii::$app->request->post('recipient_id', 0);
        $body = trim((string) Yii::$app->request->post('body', ''));

        $recipient = User::find()
            ->where(['id' => $recipientId, 'status' => User::STATUS_ENABLED])
            ->one();
        $currentUser = Yii::$app->user->identity;
        if (!$recipient instanceof User || $recipientId === $userId
            || BlocklistService::isBlockedBetween($currentUser, $recipient)) {
            $this->flashError('Please choose a valid alumni recipient.');
            return $this->redirect(['/alumni/messages/index']);
        }

        $message = new Message();
        $message->sender_id = $userId;
        $message->recipient_id = $recipientId;
        $message->body = $body;
        $message->created_at = date('Y-m-d H:i:s');
        if (!$message->save()) {
            $this->flashError('Message could not be sent. Please enter a message and try again.');
            return $this->redirect(['/alumni/messages/compose', 'to' => $recipientId]);
        }

        return $this->redirect(['/alumni/messages/compose', 'to' => $recipientId]);
    }
}
