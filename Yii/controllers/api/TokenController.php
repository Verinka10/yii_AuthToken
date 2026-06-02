<?php

namespace app\components\AuthToken\Yii\controllers\api;


use yii\web\Controller;
use yii\helpers\Json;
use yii\web\UnauthorizedHttpException;
use app\models\User;
use yii\web\BadRequestHttpException;

class TokenController extends \yii\rest\Controller
{

    public $userClass = User::class;


    public function actionGrantByRefresh()
    {
        if ($raw = \Yii::$app->request->getRawBody()) {
            $refresh_token = Json::decode($raw)['token'] ?? null;
            $fresh_refresh = Json::decode($raw)['fresh_refresh'] ?? null;
            $scope = Json::decode($raw)['scope'] ?? null;
        }
        if (!$refresh_token) {
            throw new UnauthorizedHttpException('Missing parameter: "refresh_token" is required');
        }
        //TODO move to config refreshes 
        if (!$token = \Yii::$app->authToken->createTokenByRefresh($refresh_token, true, $fresh_refresh, $scope)) {
            throw new UnauthorizedHttpException(\Yii::$app->authToken->lastError);
        }

        return $this->asJson($token);
    }


    public function actionGrantByCredential()
    {
        if ($raw = \Yii::$app->request->getRawBody()) {
            $username = Json::decode($raw)['username'] ?? null;
            $password = Json::decode($raw)['password'] ?? null;
            $fresh_refresh = Json::decode($raw)['fresh_refresh'] ?? null;
            $scope = Json::decode($raw)['scope'] ?? null;
        }
        if (!$raw || !$username || !$password) {
            throw new UnauthorizedHttpException('Missing parameter: "username" or "password" is required');
        }

        $user = $this->userClass::find()->where(['username' => $username])->one();
        if (!$user || !$user->validatePassword($password)) {
            throw new UnauthorizedHttpException('Not found user');
        }
        if (!$token = \Yii::$app->authToken->createTokenByUserId($user->id, null, $fresh_refresh, $scope)) {
            throw new UnauthorizedHttpException();
        }

        return $this->asJson($token);
    }


    public function actionRevoke()
    {
        if ($raw = \Yii::$app->request->getRawBody()) {
            $token = Json::decode($raw)['token'] ?? null;
        }
        if (!$token) {
            throw new BadRequestHttpException('Missing param token');
        }
        if (\Yii::$app->authToken->revokeToken($token)) {
            return $this->asJson(['success' => 'ok']);
        }
    }
}
