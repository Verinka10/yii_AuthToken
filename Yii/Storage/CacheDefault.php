<?php

namespace app\components\AuthToken\Yii\Storage;


use app\components\AuthToken\Storage\TokenStoreInterface;

class CacheDefault implements TokenStoreInterface
{
    public $defaultScope;

    public $type;

    protected $refreshTokens;
    protected $accessTokens;
    protected $cache = [];

    public function __construct($config = [])
    {
        $this->config = array_merge([
            'pref_key' => '',
        ], $config);
        $this->type = $this->config['type'];
    }


    protected function getKey($key = '')
    {
        return "{$this->config['pref_key']}_auth_token_{$this->type}_{$key}";
    }

    
    protected function getPreKeyTokens($userId, $scope)
    {
        return $userId . "_" .  $scope;
    }


    protected function getValue(string $key)
    {
        $key = $this->getKey($key);
        if ( isset($this->cache[$key]) ) {
            return $this->cache[$key];
        }
        return \Yii::$app->cache->get($key);
        
    }


    protected function setValue(string $key, $value, $expire=0)
    {
        $key = $this->getKey($key);
        $this->cache[$key] = $value;
        $seconds = 0;
        if ($expire > 0) {
            $seconds = $expire - time();
        }
        return \Yii::$app->cache->set($key, $value, $seconds);
    }


    protected function expireValue(string $key)
    {
        $key = $this->getKey($key);
        //assert(is_string($key));

        unset($this->cache[$key]);
        return \Yii::$app->cache->delete($key);
    }


    public function getToken($token, $scope = null)
    {
        //TODO for get token with $scope
        //$keyTokens =  $this->getPreKeyTokens($userId, $scope);

        return $this->getValue($token);
    }


    public function setToken(string $token, $userId, $attributes = [])
    {
        $attributes['token'] = $token;
        $attributes['user_id'] = $userId;
        $attributes['type'] = $this->type;
        $expires = $attributes['expires'] ?? 0;
        
        $keyTokens =  $this->getPreKeyTokens($userId, $attributes['scope'] ?? '');
        $tokens = $this->getValue($keyTokens) ?: [];
        $tokens[$token] = $expires;

        return $this->setValue($keyTokens, $tokens)  // TODO is most expires of tokens ?
                && $this->setValue($token, $attributes, $expires);
    }


    public function unsetToken($token)
    {
        if (!$tokenObj = $this->getToken($token)) {
            return false;
        }
        // refresh userToTokens
        $keyTokens = $this->getPreKeyTokens($tokenObj['user_id'], $tokenObj['scope'] ?? '');
        $userTokens = $this->getValue($keyTokens) ?: [];
        unset($userTokens[ $token ]);
        if (empty($userTokens)) {
            $this->expireValue($keyTokens);
        } else {
            $this->setValue($keyTokens, $userTokens);
        }
        return $this->expireValue($token);
    }


    public function getTokenByUser($userId, $scope = null)
    {
        return current($this->getAllTokenByUser($userId, $scope));
    }


    public function getAllTokenByUser($userId, $scope = null)
    {
        $userTokens = $this->getValue($this->getPreKeyTokens($userId, $scope)) ?: [];
        return array_map(fn($token) => $this->getToken($token), array_keys($userTokens));
    }

	
    public function unsetAllToken($userId, $scope = null)
    {
        $tokens = $this->getAllTokenByUser($userId, $scope);
        foreach ($tokens as $token) {
            $this->expireValue($token['token']);
        }
        $this->expireValue($this->getPreKeyTokens($userId, $scope));
    }
}