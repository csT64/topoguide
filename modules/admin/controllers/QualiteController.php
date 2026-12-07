<?php

namespace app\modules\admin\controllers;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use app\models\QualiteService;
use app\components\cache\TopoguideCacheService;

class QualiteController extends Controller
{

    public function actionIndex(): string
    {
        $service = new QualiteService();
        $results = $service->run();

        return $this->render('index', [
            'overview'    => $results['overview'],
            'sections'    => $results['sections'],
            'cycleVie'    => $results['cycleVie'],
            'generatedAt' => date('d/m/Y à H:i:s'),
        ]);
    }

    /**
     * Purge les entrées de cache obsolètes :
     * - orphelines (fiche absente de la BDD)
     * - inactives / supprimées (is_active=0 ou deleted_at défini)
     */
    public function actionPurgeObsoletes(): Response
    {
        $cache = new TopoguideCacheService();

        // Index BDD fr
        $frRows = Yii::$app->db->createCommand(
            'SELECT id, syndic_object_id, is_active, deleted_at FROM fr'
        )->queryAll();

        $frBySyndic = [];
        $frById     = [];
        foreach ($frRows as $row) {
            if ($row['syndic_object_id']) {
                $frBySyndic[$row['syndic_object_id']] = $row;
            }
            $frById[$row['id']] = $row;
        }

        $count = 0;
        $dir   = $cache->getDir('fr');

        foreach (glob($dir . '/*.meta') ?: [] as $metaFile) {
            $syndicId = basename($metaFile, '.meta');
            $row      = $frBySyndic[$syndicId] ?? $frById[$syndicId] ?? null;

            if ($row === null || !$row['is_active'] || $row['deleted_at'] !== null) {
                $cache->purgeAllLangs($syndicId);
                $count++;
            }
        }

        Yii::$app->session->setFlash('success',
            "$count entrée(s) de cache purgée(s) (orphelines ou fiches inactives/supprimées)."
        );
        return $this->redirect(['index']);
    }
}
