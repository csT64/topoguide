<?php

use yii\db\Migration;

class m261108_000001_create_topoguide_download_log extends Migration
{
    public function safeUp(): void
    {
        $this->createTable('{{%topoguide_download_log}}', [
            'id'               => $this->primaryKey(),
            'syndic_object_id' => $this->string(255)->notNull(),
            'lang'             => $this->char(2)->notNull(),
            'format'           => $this->string(4)->notNull(),
            'downloaded_at'    => $this->dateTime()->notNull(),
        ]);

        $this->createIndex('idx_download_log_at',      '{{%topoguide_download_log}}', 'downloaded_at');
        $this->createIndex('idx_download_log_syndic',  '{{%topoguide_download_log}}', 'syndic_object_id');
        $this->createIndex('idx_download_log_lang',    '{{%topoguide_download_log}}', 'lang');
        $this->createIndex('idx_download_log_format',  '{{%topoguide_download_log}}', 'format');
    }

    public function safeDown(): void
    {
        $this->dropTable('{{%topoguide_download_log}}');
    }
}
