<?php
namespace app\components\AuthToken;

use yii\base\Component;
use app\components\AuthToken\ResponseType\AccessTokenInterface;
use app\components\AuthToken\Storage\TokenStoreInterface;

class AuthToken extends Component implements AccessTokenInterface
{

    const TYPE_REFRESH = 1;
    const TYPE_ACCESS = 2;
    
    public $accessStorage;
    public $refreshStorage;

    public $lastError;

    /**
     * @var TokenStoreInterface
     */
    protected $accessToken;
    /**
     * @var TokenStoreInterface
     */
    protected $refreshToken;

    protected $config;
    

    public function __construct($config = [])
    {
        $this->config = array_merge(array(
            'token_type' => 'bearer',
        ), $config);

        $this->config['refresh_store']['type'] =  $this->config['refresh_store']['type'] ?? self::TYPE_REFRESH;
        $this->refreshStorage = new $this->config['refresh_store']['class']($this->config['refresh_store']);

        $this->config['access_store']['type'] =  $this->config['access_store']['type'] ?? self::TYPE_ACCESS;
        $this->accessStorage = new $this->config['access_store']['class']($this->config['access_store']);
    }

    /**
     * @param int $userId
     * @param string $scope
     * @return string[]|number[]|mixed[]|NULL
     */
    protected function getRefreshTokenByUser($userId, $scope)
    {
        $this->refreshToken = $this->refreshStorage->getTokenByUser($userId, $scope);
        return $this->refreshToken;
    }

    protected function getAccesTokenByUser($userId, $scope)
    {
        $this->accessToken = $this->accessStorage->getTokenByUser($userId, $scope);
        return $this->accessToken;
    }

    public function getRefreshToken($refresh_token, $scope = null)
    {
        $this->refreshToken = $this->refreshStorage->getToken($refresh_token, $scope);
        return $this->refreshToken;
    }

    
    public function getAccesToken($access_token, $scope = null)
    {
        $this->accessToken = $this->accessStorage->getToken($access_token, $scope);
        return $this->accessToken;
    }
    
    /*public function createTokenByCredentials($login, $code, $fresh = false, $scope = null)
    {
        //
    }*/


    public function createTokenByUserId($userId, $fresh_access = true, $fresh_refresh = false, $scope = null)
    {
        //** refresh token
        $refreshToken = $this->getRefreshTokenByUser($userId, $scope);
        if (!$refreshToken) {
            $refreshToken = $this->createRefreshToken($userId, $scope);

        } else if ($this->expiredToken($refreshToken) || $fresh_refresh) {
            // TODO update?
            $this->refreshStorage->unsetToken($refreshToken['token']);
            $refreshToken = $this->createRefreshToken($userId, $scope);
        }

        //** access token
        $accessToken = $this->getAccesTokenByUser($userId, $scope);
        if (!$accessToken) {
            $accessToken = $this->createAccessToken($userId, $scope);
            
        } else if ($this->expiredToken($accessToken) || $fresh_access) {
            $this->accessStorage->unsetToken($accessToken['token']);
            $accessToken = $this->createAccessToken($userId, $scope);
        }

        return $this->getPairResponse($accessToken, $refreshToken);
    }
    
    protected function getPairResponse($accessToken, $refreshToken = [])
    {
        $pair = [
            'access_token'=> $accessToken['token'],
            'expires'     => $accessToken['expires'],
            'token_type'  => $accessToken['token_type'] ?? null,
            'scope'       => $accessToken['scope'],
        ];
        if ($refreshToken) {
            $pair['refresh_token'] = $refreshToken['token'];
            $pair['refresh_token_expires'] = $refreshToken['expires'];
        }
        return $pair;
    }


    public function createTokenByRefresh(string $refresh_token, $fresh_access = true, $fresh_refresh = false, $scope = null)
    {
        if (!$refreshToken = $this->getRefreshToken($refresh_token)) {
            $this->lastError = 'Not found RefreshToken';
            return false;
            
        } else if ($this->expiredToken($refreshToken)) {
            $this->lastError = 'Refresh token has expired';
            return false;
        }
        $userId = $refreshToken['user_id'];
        if ($fresh_refresh) {
            // TODO update?
            $this->refreshStorage->unsetToken($refreshToken['token']);
            $refreshToken = $this->createRefreshToken($userId, $scope);
        }

        $accessToken = $this->getAccesTokenByUser($userId, $scope);
        if (!$accessToken) {
            $accessToken = $this->createAccessToken($userId, $scope);

        } else if ($this->expiredToken($accessToken) || $fresh_access) {
            $this->accessStorage->unsetToken($accessToken['token']);
            $accessToken = $this->createAccessToken($userId, $scope);
        }

        return $this->getPairResponse($accessToken, $fresh_refresh ? $refreshToken : []);
    }


    public function getIdentityByAccessToken($access_token, $scope = null)
    {
        $accesToken = $this->getAccesToken($access_token, $scope);
        if (!$accesToken) {
            $this->lastError = 'Not found access token';
            return false;
        }

        if ($this->expiredToken($accesToken)) {
            $this->lastError = 'Access token has expired';
            return false;
        }

        return $accesToken;
    }


    protected function expiredToken(array $token)
    {
        return $token['expires'] > 0 && $token['expires'] < time();
    }

    /**
     * {@inheritDoc}
     * @see \app\components\AuthToken\ResponseType\AccessTokenInterface::createAccessToken()
     */
    public function createAccessToken($userId, $scope = null)
    {
        $expires = time() + $this->config['access_lifetime'];
        $this->accessToken = array(
            "token" => $this->generateAccessToken(),
            "expires" => $expires,
            "token_type" => $this->config['token_type'],
            "scope" => $scope
        );
        //TODO in here const
        $this->accessStorage->setToken($this->accessToken["token"], $userId, ['expires' => $expires, 'scope' => $scope]);

        return $this->accessToken;
    }

    /**
     * {@inheritDoc}
     * @see \app\components\AuthToken\ResponseType\AccessTokenInterface::createRefreshToken()
     */
    public function createRefreshToken($userId, $scope = null)
    {
        $expires = time() + $this->config['refresh_token_lifetime'];
        $this->refreshToken = array(
            "token" => $this->generateRefreshToken(),
            "expires" => $expires,
            "token_type" => $this->config['token_type'],
            "scope" => $scope
        );
        //$this->refreshStorage->setToken($this->refreshToken['refresh_token'], $userId, $expires, $scope);
        $this->refreshStorage->setToken($this->refreshToken['token'], $userId, ['expires' => $expires, 'scope' => $scope]);

        return $this->refreshToken;
    }


    public function revokeToken(string $token, $withRefresh = true)
    {
        if ($withRefresh) {
            $accesToken = $this->getAccesToken($token);
            if ($refreshToken = $this->getRefreshTokenByUser($accesToken['user_id'], $accesToken['scope'])) {
                $this->refreshStorage->unsetToken($refreshToken['token']);
            }
        }
        return $this->accessStorage->unsetToken($token);
    }


    public function revokeAllByIdentity($userId, $scope = null)
    {
        $this->accessToken = null;
        $this->refreshToken = null;
        return $this->accessStorage->unsetAllToken($userId, $scope)
            && $this->refreshStorage->unsetAllToken($userId, $scope);
    }

    /**
     * Generates an unique access token.
     *
     * Implementing classes may want to override this function to implement
     * other access token generation schemes.
     *
     * @return string - A unique access token.
     *        
     * @ingroup oauth2_section_4
     */
    protected function generateAccessToken()
    {
        if (function_exists('random_bytes')) {
            $randomData = random_bytes(20);
            if ($randomData !== false && strlen($randomData) === 20) {
                return bin2hex($randomData);
            }
        }
        if (function_exists('openssl_random_pseudo_bytes')) {
            $randomData = openssl_random_pseudo_bytes(20);
            if ($randomData !== false && strlen($randomData) === 20) {
                return bin2hex($randomData);
            }
        }
        if (function_exists('mcrypt_create_iv')) {
            $randomData = mcrypt_create_iv(20, MCRYPT_DEV_URANDOM);
            if ($randomData !== false && strlen($randomData) === 20) {
                return bin2hex($randomData);
            }
        }
        if (@file_exists('/dev/urandom')) { // Get 100 bytes of random data
            $randomData = file_get_contents('/dev/urandom', false, null, 0, 20);
            if ($randomData !== false && strlen($randomData) === 20) {
                return bin2hex($randomData);
            }
        }
        // Last resort which you probably should just get rid of:
        $randomData = mt_rand() . mt_rand() . mt_rand() . mt_rand() . microtime(true) . uniqid(mt_rand(), true);

        return substr(hash('sha512', $randomData), 0, 40);
    }

    protected function generateRefreshToken()
    {
        return $this->generateAccessToken(); // let's reuse the same scheme for token generation
    }
}