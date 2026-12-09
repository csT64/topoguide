<?php

namespace app\modules\admin\controllers;

use Yii;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;
use yii\web\UploadedFile;
use app\models\Producteur;
use app\models\ProducteurSearch;

class ProducteurController extends Controller
{

    public function actionIndex(): string
    {
        $searchModel  = new ProducteurSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
        return $this->render('index', compact('searchModel', 'dataProvider'));
    }

    public function actionView(string $id): string
    {
        return $this->render('view', ['model' => $this->findModel($id)]);
    }

    public function actionCreate(): Response|string
    {
        $model = new Producteur();

        if ($model->load(Yii::$app->request->post())) {
            $this->handleLogoUpload($model);
            if ($model->save()) {
                Yii::$app->session->addFlash('success', 'Producteur créé.');
                return $this->redirect(['view', 'id' => $model->syndic_object_id]);
            }
        }

        return $this->render('create', compact('model'));
    }

    public function actionUpdate(string $id): Response|string
    {
        $model = $this->findModel($id);

        if ($model->load(Yii::$app->request->post())) {
            $this->handleLogoUpload($model);
            if ($model->save()) {
                Yii::$app->session->addFlash('success', 'Producteur mis à jour.');
                return $this->redirect(['view', 'id' => $model->syndic_object_id]);
            }
        }

        return $this->render('update', compact('model'));
    }

    public function actionDelete(string $id): Response
    {
        $this->findModel($id)->delete();
        Yii::$app->session->addFlash('success', 'Producteur supprimé.');
        return $this->redirect(['index']);
    }

    private function handleLogoUpload(Producteur $model): void
    {
        // Variable locale : ne pas assigner à $model->logoFile (?string)
        // car PHP 8 convertirait UploadedFile en string via __toString()
        $file = UploadedFile::getInstance($model, 'logoFile');
        $model->logoFile = null;

        if ($file === null) {
            return;
        }

        try {
            $dir = Yii::getAlias('@webroot/producteur/') . '/';
            if (!is_dir($dir)) {
                mkdir($dir, 0775, true);
            }

            if (!is_writable($dir)) {
                Yii::$app->session->addFlash('danger', 'Impossible d\'enregistrer le logo : web/producteur/ n\'est pas accessible en écriture (sudo chown www-data:projetweb + chmod 775).');
                return;
            }

            $ext  = strtolower($file->extension ?: 'png');
            $dest = $dir . $model->syndic_object_id . '.' . $ext;

            // Supprimer les anciens logos avec d'autres extensions
            foreach (Producteur::LOGO_EXTENSIONS as $oldExt) {
                $old = $dir . $model->syndic_object_id . '.' . $oldExt;
                if ($oldExt !== $ext && file_exists($old)) {
                    @unlink($old);
                }
            }

            if (!$file->saveAs($dest)) {
                Yii::$app->session->addFlash('danger', 'L\'enregistrement du fichier logo a échoué.');
            }
        } catch (\Throwable $e) {
            Yii::$app->session->addFlash('danger', 'Erreur lors de l\'enregistrement du logo : ' . $e->getMessage());
        }
    }

    private function findModel(string $id): Producteur
    {
        $model = Producteur::findOne(['syndic_object_id' => $id]);
        if ($model === null) {
            throw new NotFoundHttpException("Producteur $id introuvable.");
        }
        return $model;
    }
}
