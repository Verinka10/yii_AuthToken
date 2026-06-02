<?php
namespace  app\components\AuthToken\filters;

use yii\filters\auth\AuthMethod;
use yii\helpers\Json;

/**
 * QueryBodyParamAuth is an action filter that supports the authentication based 
 * on the access token passed through body json.
 *
 */
class QueryBodyParamAuth extends AuthMethod
{
    public $tokenParam = 'access-token';


    /**
     * {@inheritdoc}
     */
    public function authenticate($user, $request, $response)
    {
        $accessToken = null;
        if ($raw = \Yii::$app->request->getRawBody()) {
            $value = Json::decode($raw);
            $accessToken = isset($value[$this->tokenParam]) ? $value[$this->tokenParam] : null;
        }

        if (is_string($accessToken)) {
            $identity = $user->loginByAccessToken($accessToken, get_class($this));
            if ($identity !== null) {
                return $identity;
            }
        }
        if ($accessToken !== null) {
            $this->handleFailure($response);
        }

        return null;
    }
}
