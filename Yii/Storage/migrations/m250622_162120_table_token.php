<?php
namespace app\components\AuthToken\Yii\Storage\migrations;

use yii\db\Migration;

class m250622_162120_table_token extends Migration
{
    const tableUser = '{{%user}}';

    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable(
            'sys_user_token', [
                'id'                   => $this->primaryKey(),
                'user_id'              => $this->integer(),
                'client_id'            => $this->integer(),
                'type'                 => $this->smallInteger(),
                'token'                => $this->string(40)->notNull(),
                'client_id'            => $this->string(80),
                'expires'              => $this->integer()->notNull(),
                'scope'                => $this->string(),
                'created_at' => $this->timestamp(),
                'updated_at' => $this->timestamp(),
        ]);
        $this->createIndex('idx-user_token-token', 'sys_user_token', 'token');
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('sys_user_token');
    }
}
