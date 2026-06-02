<?php

namespace app\components\AuthToken\Yii\Storage;


use yii\base\Model;
use app\components\AuthToken\Storage\TokenStoreInterface;

class ModelStore implements TokenStoreInterface
{
    public $defaultScope;
    
    public $type;

    /**
     * @var Model
     */
    protected $class;

    public function __construct($config = array())
    {
        $config = array_merge([], $config);
        $this->type = $config['type'];
        $this->class = $config['model'];
    }

    /**
     * @param string $access_token
     * @return array|bool|mixed|null
     */
    public function getToken($token, $scope = null)
    {
        //TODO
        $model = $this->class::findOne(['token' => $token]);
        return $model->attributes ?? null;
    }

    public function setToken(string $token, $userId, $attributes = [])
    {
        if (!$model = $this->class::findOne(['token' => $token])) {
            $model = new $this->class;
        }
        $attributes['token'] = $token;
        $attributes['user_id'] = $userId;
        $attributes['type'] = $this->type;
        $model->setAttributes($attributes);
        if (!$model->validate()) {
            //TODO place
            throw new \Exception('Validate error: ' . (current($model->errors)[0] ?? ''));
        }
        return $model->save(false);
    }

    public function unsetToken($token)
    {
        if ($model = $this->class::findOne(['token' => $token])) {
            return $model->delete();
        }
        return false;
    }

    public function getTokenByUser($userId, string $scope = null)
    {
        $model = $this->class::find()->where([
            'user_id' => $userId, 
            'scope' => $scope,
            'type' => $this->type,
        ])->one();

        return $model->attributes ?? null;
    }
    
    public function getAllTokenByUser($userId, string $scope = null)
    {
        $models = $this->class::find()->where([
            'user_id' => $userId,
            'scope' => $scope,
            'type' => $this->type,
        ])->asArray()->all();
        
        return $models;
    }

    public function unsetAllToken($userId, string $scope = null)
    {
        $cond = ['user_id' => $userId, 'type' => $this->type];
        if (is_string($scope)) {
            $cond['scope'] = $scope;
        }
        return $this->class::deleteAll($cond);
    }
}