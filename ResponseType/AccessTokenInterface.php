<?php

namespace app\components\AuthToken\ResponseType;

interface AccessTokenInterface
{
    /**
     * Handle the creation of access token, also issue refresh token if supported / desirable.
     *
     * @param mixed  $user_id  - user ID associated with the access token
     * @param string $scope    - OPTONAL scopes to be stored in space-separated string.
     *
     * @ingroup oauth2_section_5
     */
    public function createAccessToken($user_id, $scope);

    public function createRefreshToken($user_id, $scope);

    public function revokeToken(string $access_token, $withRefresh);

    public function createTokenByRefresh(string $refresh_token, $fresh_access, $fresh_refresh, $scope);

    public function createTokenByUserId($userId, $fresh_access, $fresh_refresh, $scope);
}