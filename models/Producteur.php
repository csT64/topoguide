<?php

namespace app\models;

use yii\db\ActiveRecord;

class Producteur extends ActiveRecord
{
    public const LOGO_EXTENSIONS = ['png', 'jpg', 'jpeg', 'gif', 'webp', 'svg'];

    public ?string $logoFile = null;

    public static function tableName(): string
    {
        return 'producteur';
    }

    public static function primaryKey(): array
    {
        return ['syndic_object_id'];
    }

    public function rules(): array
    {
        return [
            [['syndic_object_id'], 'required'],
            [['syndic_object_id', 'raison_sociale', 'adresse_1', 'adresse_2', 'adresse_3', 'url'], 'string', 'max' => 255],
            [['code_postal'], 'string', 'max' => 10],
            [['commune'], 'string', 'max' => 64],
            [['telephone'], 'string', 'max' => 255],
            [['source_group_id'], 'integer'],
            [['is_active'], 'boolean'],
            [['deleted_at', 'created_at', 'updated_at', 'source_updated_at'], 'safe'],
            [['logoFile'], 'file', 'skipOnEmpty' => true, 'extensions' => implode(',', self::LOGO_EXTENSIONS)],
        ];
    }

    public function getLogoFilename(?string $ext = null): string
    {
        if ($ext !== null) {
            return $this->syndic_object_id . '.' . strtolower($ext);
        }
        $dir = \Yii::getAlias('@webroot/producteur/') . '/';
        foreach (self::LOGO_EXTENSIONS as $e) {
            if (file_exists($dir . $this->syndic_object_id . '.' . $e)) {
                return $this->syndic_object_id . '.' . $e;
            }
        }
        return $this->syndic_object_id . '.png';
    }

    public function hasLogo(): bool
    {
        $dir = \Yii::getAlias('@webroot/producteur/') . '/';
        foreach (self::LOGO_EXTENSIONS as $ext) {
            if (file_exists($dir . $this->syndic_object_id . '.' . $ext)) {
                return true;
            }
        }
        return false;
    }

    public function getLogoPath(): ?string
    {
        $dir = \Yii::getAlias('@webroot/producteur/') . '/';
        foreach (self::LOGO_EXTENSIONS as $ext) {
            $path = $dir . $this->syndic_object_id . '.' . $ext;
            if (file_exists($path)) {
                return $path;
            }
        }
        return null;
    }

    public function getLogoUrl(): string
    {
        $path = $this->getLogoPath();
        if ($path === null) {
            return '';
        }
        $filename = basename($path);
        $v = @filemtime($path) ?: 0;
        return \Yii::$app->request->baseUrl . '/producteur/' . $filename . '?v=' . $v;
    }
}
