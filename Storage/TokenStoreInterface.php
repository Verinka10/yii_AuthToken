<?php

namespace app\components\AuthToken\Storage;

interface TokenStoreInterface
{
    public function getToken(string $token, $scope = null);
    public function setToken(string $token, $userId, $attributes = []);
    public function unsetToken(string $token);
    public function unsetAllToken($userId, string $scope);
    public function getTokenByUser($userId, string $scope);
    public function getAllTokenByUser($userId,  string $scope);
}
