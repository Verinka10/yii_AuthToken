<?php

namespace app\components\AuthToken\Yii\controllers\api;


use yii\web\Controller;
use yii\helpers\Json;
use yii\web\UnauthorizedHttpException;
use app\models\User;
use yii\filters\auth\CompositeAuth;
use yii\filters\auth\QueryParamAuth;

class TestResourceController extends \yii\rest\Controller
{
    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        $behaviors = parent::behaviors();

        $behaviors['contentNegotiator'] = [
            'class' => 'yii\filters\ContentNegotiator',
            'formats' => [
                'application/json' => \yii\web\Response::FORMAT_JSON,
            ]
        ];

        $behaviors['authenticator'] = [
            'class' => CompositeAuth::class,
            'authMethods' => [
                \yii\filters\auth\HttpBearerAuth::class,
                // for query param auth {"access-token": X}
                //[
                //    'class' =>  QueryBodyParamAuth::class,
                //    'tokenParam' => 'accessToken',
                //],
                // or ?access-token=
                //QueryParamAuth::class
            ],
        ];
        
        return $behaviors;
    }
    
    public function actionIndex()
    {
        return $this->asJson([
           'succes' => 'ok',
        ]);
    }
}
