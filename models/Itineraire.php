<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;

class Itineraire extends ActiveRecord
{
    public static function tableName(): string
    {
        return Yii::$app->language; // 'fr', 'en' ou 'es'
    }

    public static function findFr(string $id): ?self
    {
        $saved = Yii::$app->language;
        Yii::$app->language = 'fr';
        $model = self::findOne(['id' => $id]);
        Yii::$app->language = $saved;
        return $model;
    }

    public function rules(): array
    {
        return [
            [['id'], 'required'],
            [['id', 'auteur', 'code_insee', 'syndic_object_id'], 'string', 'max' => 255],
            [['titre_2', 'raison_sociale', 'commune_depart', 'commune_arrivee'], 'string', 'max' => 255],
            [['parking', 'balisage_couleur'], 'string', 'max' => 255],
            [['duree_txt'], 'string', 'max' => 50],
            [['distance_km', 'denivele', 'denivele_negatif_cumule'], 'number'],
            [['latitude', 'longitude'], 'number'],
            [['descriptif', 'descriptif_mobile', 'alerte_info', 'video'], 'string'],
            [['doc_gpx', 'doc_kml', 'doc_kmz',
              'doc_pdf_fr', 'doc_pdf_en', 'doc_pdf_es', 'doc_pdf_eu',
              'balisage_fichier'], 'string'],
            [['photo', 'etapes', 'difficulte', 'type', 'typologie', 'locomotion', 'duree',
              'equipement', 'point_d_interet', 'point_d_attention',
              'label', 'thematique', 'type_cible', 'type_public',
              'zonemontagne', 'qualification', 'paysage_dominant'], 'safe'],
            [['homologue_ffr', 'alerte', 'is_active'], 'boolean'],
            [['created_at', 'updated_at', 'source_updated_at', 'deleted_at', 'date_maj'], 'safe'],
        ];
    }

    public function getProducteur(): \yii\db\ActiveQuery
    {
        return $this->hasOne(Producteur::class, ['syndic_object_id' => 'auteur']);
    }

    public function getVille(): \yii\db\ActiveQuery
    {
        return $this->hasOne(Ville::class, ['ville_code' => 'code_insee']);
    }

    // --- Helpers lecture ---

    public function getTitle(): string
    {
        return $this->raison_sociale ?: ($this->titre_2 ?: '');
    }

    public function getProducteurId(): string
    {
        return substr($this->auteur ?? '', 0, 16) ?: 'ORGAQU064FS00001';
    }

    public function getDept(): string
    {
        return substr($this->id ?? '', 7, 2);
    }

    // Normalise une valeur de colonne json_valid : Yii2 la décode automatiquement
    // en lecture (array ou scalar PHP), mais les anciennes données peuvent encore
    // arriver comme chaîne JSON brute. Les deux cas sont gérés ici.
    private function toArray(mixed $val): array
    {
        if (is_array($val)) return $val;
        if ($val === null || $val === '' || $val === '[]') return [];
        $decoded = json_decode((string)$val, true);
        return is_array($decoded) ? $decoded : [];
    }

    private function toScalar(mixed $val): string
    {
        if (is_array($val)) return '';
        if ($val === null) return '';
        $decoded = json_decode((string)$val, true);
        // Si c'est une chaîne JSON encodée (ex: "\"facile\""), on la décode
        return is_string($decoded) ? $decoded : trim((string)$val);
    }

    // Retourne les libellés d'un champ tableau (locomotion, type, duree…)
    private function labelsFrom(mixed $val): array
    {
        $arr = $this->toArray($val);
        return array_values(array_unique(array_filter(array_map('trim', $arr))));
    }

    public function getDifficulteVal(): string  { return $this->toScalar($this->difficulte); }

    public function getTypeVal(): string
    {
        return implode('#', $this->labelsFrom($this->type));
    }

    public function getDureeVal(): string
    {
        return implode(' / ', $this->labelsFrom($this->duree));
    }

    public function getBoucleVal(): string
    {
        $val = $this->toScalar($this->typologie);
        return stripos($val, 'Boucle') !== false ? 'Boucle' : '';
    }

    public function getLocomotionVal(): string
    {
        return implode(' / ', $this->labelsFrom($this->locomotion));
    }

    public function getPhotos(): array { return $this->toArray($this->photo); }

    public function getEtapes(): array      { return $this->toArray($this->etapes); }
    public function getPoi(): array         { return $this->toArray($this->point_d_interet); }
    public function getEquipements(): array { return $this->toArray($this->equipement); }
    public function getAttentions(): array  { return $this->toArray($this->point_d_attention); }

    public function hasCarteCache(): bool
    {
        return file_exists(Yii::getAlias(Yii::$app->params['pathCacheGmap']) . '/' . $this->id . '.jpg');
    }

    public function getCarteCacheDate(): ?string
    {
        $path = Yii::$app->params['pathCacheGmap'] . '/' . $this->id . '.jpg';
        return file_exists($path) ? date('Y-m-d H:i:s', filemtime($path)) : null;
    }
}
