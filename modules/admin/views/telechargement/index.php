<?php

use app\helpers\Icon;
use app\widgets\GridView;
use yii\bootstrap5\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var app\models\TelechargementSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var array $stats */

$this->title = 'Téléchargements';
$this->params['breadcrumbs'][] = $this->title;

$langOptions   = ['' => 'Toutes les langues', 'fr' => 'FR', 'en' => 'EN', 'es' => 'ES'];
$formatOptions = ['' => 'Tous les formats', 'pdf' => 'PDF', 'html' => 'HTML'];
?>

<div class="telechargement-index">

    <div class="page-header">
        <div>
            <h1><?= Html::encode($this->title) ?></h1>
            <p class="page-header-sub">Historique des accès aux fichiers PDF et HTML des fiches</p>
        </div>
    </div>

    <!-- Statistiques -->
    <h2 class="visually-hidden">Chiffres clés</h2>
    <div class="stat-cards mb-4">
        <div class="stat-card">
            <div class="stat-card-icon"><?= Icon::svg('download', ['class' => 'ic-lg']) ?></div>
            <h3>Total</h3>
            <p class="kpi"><?= number_format($stats['total'], 0, ',', '\u{202F}') ?></p>
            <p class="stat-card-sub mb-0">téléchargement<?= $stats['total'] > 1 ? 's' : '' ?></p>
        </div>
        <div class="stat-card">
            <div class="stat-card-icon"><?= Icon::svg('files', ['class' => 'ic-lg']) ?></div>
            <h3>PDF</h3>
            <p class="kpi"><?= number_format($stats['pdf'], 0, ',', '\u{202F}') ?></p>
            <p class="stat-card-sub mb-0">
                <?php if ($stats['total'] > 0): ?>
                    <?= round($stats['pdf'] / $stats['total'] * 100) ?> %
                <?php else: ?>—<?php endif ?>
            </p>
        </div>
        <div class="stat-card">
            <div class="stat-card-icon"><?= Icon::svg('world', ['class' => 'ic-lg']) ?></div>
            <h3>HTML</h3>
            <p class="kpi"><?= number_format($stats['html'], 0, ',', '\u{202F}') ?></p>
            <p class="stat-card-sub mb-0">
                <?php if ($stats['total'] > 0): ?>
                    <?= round($stats['html'] / $stats['total'] * 100) ?> %
                <?php else: ?>—<?php endif ?>
            </p>
        </div>
        <div class="stat-card">
            <div class="stat-card-icon"><?= Icon::svg('list-search', ['class' => 'ic-lg']) ?></div>
            <h3>Langues</h3>
            <p class="kpi" style="font-size:1.2rem">
                <?= $stats['fr'] ?> FR · <?= $stats['en'] ?> EN · <?= $stats['es'] ?> ES
            </p>
            <p class="stat-card-sub mb-0">répartition par langue</p>
        </div>
    </div>

    <!-- Filtres -->
    <section class="filters mb-4">
        <h2 class="visually-hidden">Filtres</h2>
        <?php $form = \yii\widgets\ActiveForm::begin([
            'method' => 'get',
            'action' => Url::current([]),
            'options' => ['class' => 'row g-2 align-items-end'],
        ]); ?>

            <div class="col-md-2">
                <label class="form-label" for="date-debut">Du</label>
                <?= Html::input('date', 'TelechargementSearch[date_debut]', $searchModel->date_debut, [
                    'id'    => 'date-debut',
                    'class' => 'form-control form-control-sm',
                ]) ?>
            </div>

            <div class="col-md-2">
                <label class="form-label" for="date-fin">Au</label>
                <?= Html::input('date', 'TelechargementSearch[date_fin]', $searchModel->date_fin, [
                    'id'    => 'date-fin',
                    'class' => 'form-control form-control-sm',
                ]) ?>
            </div>

            <div class="col-md-2">
                <label class="form-label" for="filtre-lang">Langue</label>
                <?= Html::dropDownList('TelechargementSearch[lang]', $searchModel->lang, $langOptions, [
                    'id'    => 'filtre-lang',
                    'class' => 'form-select form-select-sm',
                ]) ?>
            </div>

            <div class="col-md-2">
                <label class="form-label" for="filtre-format">Format</label>
                <?= Html::dropDownList('TelechargementSearch[format]', $searchModel->format, $formatOptions, [
                    'id'    => 'filtre-format',
                    'class' => 'form-select form-select-sm',
                ]) ?>
            </div>

            <div class="col-md-2">
                <label class="form-label" for="filtre-id">Identifiant fiche</label>
                <?= Html::input('search', 'TelechargementSearch[syndic_object_id]', $searchModel->syndic_object_id, [
                    'id'          => 'filtre-id',
                    'class'       => 'form-control form-control-sm',
                    'placeholder' => 'ITIAQU064…',
                ]) ?>
            </div>

            <div class="col-auto d-flex gap-2">
                <?= Html::submitButton(Icon::svg('list-search') . ' Filtrer', ['class' => 'btn btn-outline-secondary btn-sm']) ?>
                <?= Html::a(Icon::svg('circle-x') . ' Effacer', ['index'], ['class' => 'btn btn-link btn-sm']) ?>
            </div>

        <?php \yii\widgets\ActiveForm::end(); ?>
    </section>

    <!-- Tableau -->
    <section class="panel">
        <h2 class="section-title"><?= Icon::svg('history') ?> Historique des accès</h2>

        <?= GridView::widget([
            'dataProvider' => $dataProvider,
            'caption'      => 'Téléchargements filtrés',
            'summary'      => '{totalCount} accès — page {page}/{pageCount}',
            'emptyText'    => 'Aucun téléchargement pour ces critères.',
            'layout'       => "{summary}\n<div class=\"table-responsive\">{items}</div>\n{pager}",
            'columns' => [
                [
                    'attribute' => 'syndic_object_id',
                    'label'     => 'Fiche',
                    'format'    => 'raw',
                    'value'     => fn ($m) => Html::tag('span', Html::encode($m->syndic_object_id), ['class' => 'code-id']),
                ],
                [
                    'attribute' => 'lang',
                    'label'     => 'Langue',
                    'format'    => 'raw',
                    'value'     => fn ($m) => Html::tag('span',
                        '<span class="pill-dot"></span>' . strtoupper(Html::encode($m->lang)),
                        ['class' => 'pill pill-neutral']
                    ),
                ],
                [
                    'attribute' => 'format',
                    'label'     => 'Format',
                    'format'    => 'raw',
                    'value'     => fn ($m) => Html::tag('span',
                        '<span class="pill-dot"></span>' . strtoupper(Html::encode($m->format)),
                        ['class' => 'pill ' . ($m->format === 'pdf' ? 'pill-ok' : 'pill-neutral')]
                    ),
                ],
                [
                    'attribute' => 'downloaded_at',
                    'label'     => 'Date et heure',
                    'value'     => fn ($m) => \Yii::$app->formatter->asDatetime($m->downloaded_at, 'dd/MM/yyyy HH:mm:ss'),
                ],
            ],
        ]) ?>
    </section>

</div>
