<?php

/** @var yii\web\View $this */

use yii\web\View;
use yii\helpers\Json;

if (\Yii::$app->response->isOk) {
    
    //TODO move to config freshes
    $scope = dirname(rtrim(\Yii::$app->request->pathInfo, '\\/'));
    $token = \Yii::$app->authToken->createTokenByUserId(\Yii::$app->user->id, false, false, $scope);

    echo $this->registerJs("
        window.tokenAuth = {};
        window.tokenAuth.refreshToken = ". Json::encode($token['refresh_token']).";
        window.tokenAuth.accessToken = ". Json::encode([
            'access_token' => $token['access_token'],
            'expires' => $token['expires'],
        ]).";

/**
*
*@use:
* getFetchDefaultHeader().then().then((headers) => {
    fetch(UrlHelper.url('/api/profile/users/' + this.User.id), {headers: headers})
        .then(response => {
            if (response.headers.get('Content-Type').includes('application/json')) {
			 return response.json();
		    }
            return response;
		  }).then(data => {
                //
		  })
  });
*
*/
async function getFetchDefaultHeader(headers = {})
{
	if (!window.tokenAuth || !window.tokenAuth.accessToken) {
		console.warn('tokenAuth nod defined in window');
		return;
	}
	if (window.tokenAuth.accessToken.expires * 1000 < Date.now() ) {
			await fetch(UrlHelper.url('/token/grant-by-refresh'), {
							method: 'POST',
							body: JSON.stringify({'token': tokenAuth.refreshToken, 'fresh_refresh': false}),
						}).then(response => {
							if (response.headers.get('Content-Type').includes('application/json')) {
							return response.json();
						}
						return response;
					}).then(response => {
						//if (response.status == 401) {}
						if (response.access_token) {
							window.tokenAuth.accessToken = response;
						}
					});
	}
	headers['Authorization'] = 'Bearer ' + window.tokenAuth.accessToken.access_token;
	return headers;
}

    ", View::POS_BEGIN, "js1");
}