<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;

class DownloadLog extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%topoguide_download_log}}';
    }

    public function rules(): array
    {
        return [
            [['syndic_object_id', 'lang', 'format', 'downloaded_at'], 'required'],
            [['syndic_object_id'], 'string', 'max' => 255],
            [['lang'], 'string', 'max' => 2],
            [['format'], 'string', 'max' => 4],
            [['downloaded_at'], 'safe'],
        ];
    }

    // Enregistre un téléchargement sans lever d'exception (ne doit pas bloquer le download).
    public static function record(string $syndicId, string $lang, string $format): void
    {
        try {
            $log = new self();
            $log->syndic_object_id = $syndicId;
            $log->lang             = $lang;
            $log->format           = $format;
            $log->downloaded_at    = date('Y-m-d H:i:s');
            $log->save(false);
        } catch (\Throwable $e) {
            Yii::warning('DownloadLog::record failed: ' . $e->getMessage(), 'topoguide');
        }
    }
}
