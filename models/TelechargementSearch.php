<?php

namespace app\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;

class TelechargementSearch extends Model
{
    public ?string $date_debut      = null;
    public ?string $date_fin        = null;
    public ?string $lang            = null;
    public ?string $format          = null;
    public ?string $syndic_object_id = null;

    public function rules(): array
    {
        return [
            [['date_debut', 'date_fin', 'lang', 'format', 'syndic_object_id'], 'safe'],
            [['date_debut', 'date_fin'], 'date', 'format' => 'php:Y-m-d', 'skipOnEmpty' => true],
        ];
    }

    public function search(array $params): ActiveDataProvider
    {
        $query = DownloadLog::find()->orderBy(['downloaded_at' => SORT_DESC]);

        $provider = new ActiveDataProvider([
            'query'      => $query,
            'pagination' => ['pageSize' => 50],
            'sort' => [
                'defaultOrder' => ['downloaded_at' => SORT_DESC],
                'attributes'   => ['syndic_object_id', 'lang', 'format', 'downloaded_at'],
            ],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            return $provider;
        }

        $this->applyFilters($query);

        return $provider;
    }

    public function applyFilters(\yii\db\ActiveQuery $query): void
    {
        if ($this->date_debut) {
            $query->andWhere(['>=', 'downloaded_at', $this->date_debut . ' 00:00:00']);
        }
        if ($this->date_fin) {
            $query->andWhere(['<=', 'downloaded_at', $this->date_fin . ' 23:59:59']);
        }
        if ($this->lang) {
            $query->andWhere(['lang' => $this->lang]);
        }
        if ($this->format) {
            $query->andWhere(['format' => $this->format]);
        }
        if ($this->syndic_object_id) {
            $query->andWhere(['like', 'syndic_object_id', $this->syndic_object_id]);
        }
    }

    public function getStats(): array
    {
        $query = DownloadLog::find();
        $this->applyFilters($query);

        $total = (clone $query)->count();
        $pdf   = (clone $query)->andWhere(['format' => 'pdf'])->count();
        $html  = (clone $query)->andWhere(['format' => 'html'])->count();
        $fr    = (clone $query)->andWhere(['lang' => 'fr'])->count();
        $en    = (clone $query)->andWhere(['lang' => 'en'])->count();
        $es    = (clone $query)->andWhere(['lang' => 'es'])->count();

        return compact('total', 'pdf', 'html', 'fr', 'en', 'es');
    }
}
