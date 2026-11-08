<?php

namespace app\modules\admin\controllers;

use yii\web\Controller;
use app\models\TelechargementSearch;

class TelechargementController extends Controller
{
    public function actionIndex(): string
    {
        $searchModel  = new TelechargementSearch();
        $dataProvider = $searchModel->search(\Yii::$app->request->queryParams);
        $stats        = $searchModel->getStats();

        return $this->render('index', [
            'searchModel'  => $searchModel,
            'dataProvider' => $dataProvider,
            'stats'        => $stats,
        ]);
    }
}
