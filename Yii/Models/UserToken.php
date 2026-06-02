<?php
namespace app\components\AuthToken\Yii\Models;

use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\Expression;

/**
 * This is the model class for table "user_token".
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $token
 * @property string|null $client_id
 * @property int $expires
 * @property string|null $scope
 * @property int $created_at
 * @property int $updated_at
 *
 * @property User $user
 */
class UserToken extends \yii\db\ActiveRecord
{

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'sys_user_token';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['user_id', 'client_id', 'scope'], 'default', 'value' => null],
            [['user_id', 'expires', 'created_at', 'updated_at'], 'default', 'value' => null],
            [['user_id', 'expires'], 'integer'],
            [['token', 'expires'], 'required'],
            [['token'], 'string', 'max' => 40],
            //[['client_id'], 'string', 'max' => 80],
            [['scope'], 'string', 'max' => 255],
            //[['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
            [['type'], 'integer'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'user_id' => 'User ID',
            'token' => 'Token',
            'client_id' => 'Client ID',
            'expires' => 'Expires',
            'scope' => 'Scope',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
        ];
    }

    /**
     * Gets query for [[User]].
     *
     * @return \yii\db\ActiveQuery|UserQuery
     */
    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /**
     * {@inheritdoc}
     * @return UserTokenQuery the active query used by this AR class.
     */
    public static function find()
    {
        return new UserTokenQuery(get_called_class());
    }

    /**
     * @inheritdoc
     */
    public function behaviors()
    {
        return [
           [
               'class' => TimestampBehavior::class,
               'value' => new Expression('NOW()'),
           ]
        ];
    }

}
