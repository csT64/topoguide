<?php

namespace app\commands;

use Yii;
use yii\console\Controller;
use yii\console\ExitCode;
use app\components\cache\TopoguideCacheService;
use app\models\Itineraire;

class TopoguideController extends Controller
{
    public $defaultAction = 'cache-stats';

    public function actionCacheStats(): int
    {
        $cache = new TopoguideCacheService();
        $stats = $cache->countCachedFiles();
        foreach ($stats as $lang => $counts) {
            $this->stdout(sprintf("%-4s  PDF: %4d  HTML: %4d\n", $lang, $counts['pdf'], $counts['html']));
        }
        return ExitCode::OK;
    }

    /**
     * Purge le cache d'une fiche ou de toutes les fiches inactives/supprimées.
     *
     * @param string|null $syndicId  syndic_object_id à purger (null = toutes les inactives)
     * @param string      $lang      langue cible ou 'all' (défaut)
     */
    public function actionInvalidateCache(?string $syndicId = null, string $lang = 'all'): int
    {
        $cache = new TopoguideCacheService();

        if ($syndicId !== null) {
            if ($lang === 'all') {
                $cache->purgeAllLangs($syndicId);
                $this->stdout("Cache purgé : $syndicId (toutes langues)\n");
            } else {
                $cache->purge($lang, $syndicId);
                $this->stdout("Cache purgé : $syndicId / $lang\n");
            }
            return ExitCode::OK;
        }

        // Sans argument : purge les fiches inactives ou supprimées dans toutes les langues
        $count = 0;
        foreach (['fr', 'en', 'es'] as $l) {
            Yii::$app->language = $l;
            $ids = Itineraire::find()
                ->where(['or', ['is_active' => 0], ['not', ['deleted_at' => null]]])
                ->select('syndic_object_id')
                ->column();
            foreach ($ids as $sid) {
                if ($sid) {
                    $cache->purge($l, $sid);
                    $count++;
                }
            }
        }
        $this->stdout("Cache purgé pour $count entrées inactives/supprimées.\n");
        return ExitCode::OK;
    }

    /**
     * Diagnostique les champs JSON d'une fiche : type PHP après décodage Yii2,
     * valeur brute, et résultat de chaque accesseur.
     *
     * @param string $id  syndic_object_id ou id de la fiche (ex: ITIAQU064V5C5L64)
     */
    public function actionDiagJson(string $id): int
    {
        Yii::$app->language = 'fr';
        $model = Itineraire::findOne(['id' => $id]) ?? Itineraire::findOne(['syndic_object_id' => $id]);

        if (!$model) {
            $this->stderr("Fiche introuvable : $id\n");
            return ExitCode::UNSPECIFIED_ERROR;
        }

        $jsonFields = [
            'photo', 'etapes', 'difficulte', 'type', 'typologie',
            'locomotion', 'duree', 'equipement', 'point_d_interet',
            'point_d_attention', 'label', 'thematique', 'type_cible',
            'type_public', 'zonemontagne', 'qualification', 'paysage_dominant',
        ];

        $this->stdout("\n=== Champs JSON — $id ===\n\n");
        foreach ($jsonFields as $field) {
            $val     = $model->$field;
            $phpType = gettype($val);
            $preview = is_array($val)
                ? json_encode($val, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR)
                : (string)($val ?? 'NULL');
            if (mb_strlen($preview) > 120) {
                $preview = mb_substr($preview, 0, 120) . '…';
            }
            $this->stdout(sprintf("%-26s %-8s %s\n", $field, $phpType, $preview));
        }

        $accessors = [
            'getTitle', 'getDifficulteVal', 'getTypeVal', 'getDureeVal',
            'getBoucleVal', 'getLocomotionVal',
        ];

        $this->stdout("\n=== Accesseurs ===\n\n");
        foreach ($accessors as $method) {
            try {
                $result = $model->$method();
                $this->stdout(sprintf("%-26s OK   %s\n", $method . '()', $result));
            } catch (\Throwable $e) {
                $this->stdout(sprintf("%-26s FAIL %s\n", $method . '()', $e->getMessage()));
            }
        }

        $this->stdout("\n");
        return ExitCode::OK;
    }
}
