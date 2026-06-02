

## For Yii add to main configs:

```
        'authToken' => [
            'class' => app\components\AuthToken\AuthToken::class,
            'access_lifetime' => $params['accessToken.access_lifetime'],
            'refresh_token_lifetime' => $params['accessToken.refresh_token_lifetime'],
            'refresh_store' => [
                'class' => app\components\AuthToken\Yii\Storage\ModelStore::class,
                'model' => app\components\AuthToken\Yii\Models\UserToken::class,
            ],
            'access_store' => [
                //'class' => app\components\AuthToken\Yii\Storage\CacheDefault::class,
                'class' => app\components\AuthToken\Yii\Storage\ModelStore::class,
                'model' => app\components\AuthToken\Yii\Models\UserToken::class,
            ],
            //'access_store' => [
            //    'class' => app\components\AuthToken\Yii\Storage\CacheDefault::class,
            //],
        ],
```

 web config for token:
 ```
   'controllerMap' => [
        'token' => [
            'class' => app\components\AuthToken\Yii\controllers\api\TokenController::class,
        ],
        'test-resource' => [
            'class' => app\components\AuthToken\Yii\controllers\api\TestResourceController::class,
        ],
    ]
```
params config:
```
    'accessToken.access_lifetime' => 3600,
    'accessToken.refresh_token_lifetime' => 3600 * 24 * 6,
```

console: (or move m250622_162120_table_token to app\migrations)
```
    'controllerMap' => [
        'migrate' => [
            'migrationNamespaces' => [
	        	 //...
                'app\migrations',
                'app\components\AuthToken\Yii\Storage\migrations',
            ],
            'migrationPath' => null,
        ],
    ],
```

### Add in code:

\models\User:
```
    public static function findIdentityByAccessToken($token, $type = null)
    {
        if (!$identity = \Yii::$app->authToken->getIdentityByAccessToken($token)) {
            return null;
        }

        return static::findOne([
            'id' => $identity['user_id'],
            'status' => self::STATUS_ACTIVE,
         ]);
    }
```

web\User
```
 /**
     * {@inheritDoc}
     * @see \yii\web\User::afterLogout()
     */
    protected function afterLogout($identity)
    {
        \Yii::$app->authToken->revokeAllByIdentity($identity->id);
        parent::afterLogout($identity);
    }
```


Controller: (example AuthToken/Yii/controllers/api/TestResourceController)
```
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
                [
                    'class' =>  QueryBodyParamAuth::class,
                    'tokenParam' => 'accessToken',
                ],
            ],
        ];
        
        return $behaviors;
    }
```

In view: (layouts/main)
```
	<?= Yii::$app->controller->renderPartial('@app/components/AuthToken/Yii/views/auth-token/_js'); ?>
```


In app js use:
```
	getFetchDefaultHeader().then().then((headers) => {

						fetch(url, {
								method: 'POST',
								headers: headers,
								body: JSON.stringify({foo: 1}),
							}).then(response => {
								if (response.headers.get('Content-Type').includes('application/json')) {
								return response.json();
							}
							return response;
						}).then(response => {

							if (response.status === true) {
									//response.data
							}
						})
})


```





Get access token and refresh by user credential:
POST /token/grant-by-credential {"username": "user", "password": "x"}
Response:
```
	{
	    "access_token": "ad417cf102e9d2a1a063cc5c5eadec138e15a993",
	    "expires": 1753043300,
	    "token_type": null,
	    "scope": null,
	    "refresh_token": "b7b20094b66b32ea1eb9e177ccc0ce3ea7bfb438",
	    "refresh_token_expires": 1753560963
	}
```

Get resource
GET /test-resource HEADER Authorization: Bearer b7b20094b66b32ea1eb9e177ccc0ce3ea7bfb438
# or QueryParamAuth
GET /test-resource?access-token=b7b20094b66b32ea1eb9e177ccc0ce3ea7bfb438

# or QueryBodyParamAuth
POST {"access-token": X}
Response:
```
{
    "succes": "ok"
}
```


POST access token via refresh:
	http://localhost:8082/token/grant-by-refresh 
	{"token": "349012130858be002c6bc4c0baf5421ed5b4bfef", "fresh_refresh": false}
Response:
```
{
    "access_token": "65da4ca1e1c09b1f91f7e32f17796a337a74540f",
    "expires": 1753096716,
    "scope": null
}
```

POST access token via refresh and fresh
	http://localhost:8082/token/grant-by-refresh 
	{"token": "349012130858be002c6bc4c0baf5421ed5b4bfef", "fresh_refresh": true}
Response:
```
{
    "access_token": "a8e6b3c18d14c6e5b595d7e0136d66e601c161b9",
    "expires": 1753097575,
    "token_type": "bearer",
    "scope": null,
    "refresh_token": "bb48c86463658aa4f7124583fc1d41597cf7603d",
    "refresh_token_expires": 1753612375
}
```

POST /token/revoke
	{"token": "349012130858be002c6bc4c0baf5421ed5b4bfef"} //access token need








