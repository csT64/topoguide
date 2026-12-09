<?php
use app\components\cache\PhotoCacheService;
use app\models\Producteur;
use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var app\models\Itineraire $model */
/** @var app\models\Itineraire|null $modelFr */
/** @var string $lang */
/** @var bool $forPdf */

$forPdf     = $forPdf     ?? false;
$withPdfCss = $withPdfCss ?? $forPdf;
$modelFr    = $modelFr    ?? null;

// Map de fallback fr indexée par id d'item (pour étapes, poi, etc.)
$frEtapes = [];
if ($modelFr) {
    foreach ($modelFr->getEtapes() as $e) {
        if (isset($e['id'])) $frEtapes[$e['id']] = $e;
    }
}
$frPoi = [];
if ($modelFr) {
    foreach ($modelFr->getPoi() as $p) {
        if (isset($p['id'])) $frPoi[$p['id']] = $p;
    }
}

// ── Données ──────────────────────────────────────────────────────────────────
$titre       = $model->getTitle();
$commune     = (string)($model->commune_depart  ?? '');
$communeArr  = (string)($model->commune_arrivee ?? '');
$type        = $model->getTypeVal();
$difficulte  = $model->getDifficulteVal();
$duree       = $model->getDureeVal();
$distance    = $model->distance_km;
$denivele    = $model->denivele;
$deniveleNeg = $model->denivele_negatif_cumule;
$boucle      = $model->getBoucleVal();
$descriptif  = (string)($model->descriptif      ?? '');
$parking     = (string)($model->parking         ?? '');
$balisage    = (string)($model->balisage_fichier ?? '');
$homologue   = !empty($model->homologue_ffr);
$photos      = $model->getPhotos();
$etapes      = $model->getEtapes();
$poi         = array_values(array_filter(
    $model->getPoi(),
    function($p) use ($frPoi) {
        if (!is_array($p)) return !empty(trim((string)$p));
        $pFr = $frPoi[$p['id'] ?? ''] ?? [];
        return !empty($p['nom']) || !empty($p['Nom']) || !empty($pFr['nom'])
            || !empty($p['descriptif']) || !empty($p['Descriptif']) || !empty($pFr['descriptif']);
    }
));
$equipements = $model->getEquipements();
$attentions  = $model->getAttentions();

// ── Producteur ───────────────────────────────────────────────────────────────
$producteurId = $model->getProducteurId();
$producteur   = Producteur::findOne($producteurId);
$dept         = $model->getDept();

// ── Chemins & sources d'images ───────────────────────────────────────────────
$webroot = Yii::getAlias('@webroot');
$pix     = $webroot . '/pix/pdf';
$cdn     = Yii::$app->params['mediaCdnUrl'];

// Convertit un chemin local en attribut src selon le contexte
$src = function (string $path) use ($forPdf, $webroot): string {
    if (!file_exists($path)) return '';
    if ($forPdf) return 'file://' . $path;
    $url = str_replace($webroot, '', $path);
    return $url . '?v=' . (@filemtime($path) ?: 0);
};

// Logo producteur (par ID, fallback département) — tous formats supportés
$logoPath   = $producteur ? $producteur->getLogoPath() : null;
$logoFallbk = $pix . '/departement/logo' . $dept . '.png';
$logoSrc    = $logoPath              ? $src($logoPath) :
             (file_exists($logoFallbk) ? $src($logoFallbk) : null);

// Logo département (coin droit)
$deptLogoPath = $pix . '/departement/logo' . $dept . '.png';
$deptLogoSrc  = file_exists($deptLogoPath) ? $src($deptLogoPath) : null;

// Picto niveau de difficulté
$diffMap  = ['Très facile' => 1, 'Very easy' => 1, 'Muy fácil' => 1,
             'Facile' => 2, 'Easy' => 2, 'Fácil' => 2,
             'Moyenne' => 3, 'Average' => 3, 'Medio' => 3];
$diffNiv  = $diffMap[$difficulte] ?? 4;
$diffPicto = $src($pix . '/picto-niv-' . $diffNiv . '.png');

// Carte statique JPG
$mapPath = Yii::getAlias(Yii::$app->params['pathCacheGmap']) . '/' . $model->id . '.jpg';
$mapSrc  = null;
if (file_exists($mapPath)) {
    $mapSrc = $forPdf
        ? 'file://' . $mapPath
        : Url::to(['/topoguide/carte', 'id' => $model->id], true);
}

// Deux premières photos
$photo1 = $photo2 = null;
foreach ([0 => 'photo1', 1 => 'photo2'] as $i => $var) {
    if (!empty($photos[$i])) {
        $p   = $photos[$i];
        $url = is_array($p) ? ($p['url'] ?? '') : (string)$p;
        if ($url) {
            $$var = ['url' => $url, 'titre' => is_array($p) ? ($p['titre'] ?? '') : ''];
        }
    }
}
if (!$photo1) {
    $defPath = $pix . '/default-1000-625.png';
    if (file_exists($defPath)) $photo1 = ['url' => $src($defPath), 'titre' => ''];
}

// Pour le PDF : remplacer les URLs CDN par des images locales redimensionnées
if ($forPdf) {
    $photoCache = new PhotoCacheService();
    foreach (['photo1', 'photo2'] as $var) {
        if (!empty($$var['url']) && str_starts_with($$var['url'], 'http')) {
            $local = $photoCache->getLocalPath($$var['url']);
            if ($local) {
                $$var['url'] = 'file://' . $local;
            }
        }
    }
}

// Image de balisage
$balisageSrc = null;
if (!empty($balisage)) {
    $ext = strtolower(pathinfo($balisage, PATHINFO_EXTENSION));
    if (in_array($ext, ['png', 'gif', 'jpg', 'jpeg'], true)) {
        $balisageSrc = str_starts_with($balisage, 'http') ? $balisage : $cdn . '/' . $balisage;
    }
}

$pi = [
    'where'    => $src($pix . '/picto-where.png'),
    'distance' => $src($pix . '/picto-distance.png'),
    'denivele' => $src($pix . '/picto-denivele.png'),
    'duree'    => $src($pix . '/picto-duree.png'),
    'parking'  => $src($pix . '/picto-parking.png'),
    'loop'     => $src($pix . '/picto-loop.png'),
    '112'      => $src($pix . '/picto-112.svg'),   // TODO : remplacer par .png
    'alerte'   => $src($pix . '/picto-attention.svg'),
    'haut'     => $src($pix . '/haut_page.png'),
    'pied'     => $src($pix . '/pied_page_noir.png'),
    'typeiti'  => $src($pix . '/typeIti.png'),
    'poi'  => $src($pix . '/picto-poi.png'),
];

// ── Labels multilingues ──────────────────────────────────────────────────────
[$lDepart, $lArrivee, $lDistance, $lDenivele, $lDuree,
 $lHomologue, $lItineraire, $lBoucle, $lAppel, $lBalisage, $alerteTexte]
    = match ($lang) {
        'en' => [
            'Departure:', 'Arrival:', 'Distance:', 'Elevation Gain:', 'Duration:',
            'FFRandonnée Certified', 'Itinerary:', 'Loop', 'Emergency call:', 'Signage',
            'The Basque and Béarnaise mountains are pastoral areas. Avoid going with your dog. In all cases, keep it on a leash. Thank you!',
        ],
        'es' => [
            'Salida:', 'Llegada:', 'Distancia:', 'Desnivel:', 'Duración:',
            'Homologado FFRandonnée', 'Itinerario:', 'Bucle', 'Llamada de emergencia:', 'Señalización',
            'Las montañas vascas y bearnaesas son espacios pastorales. Evite salir con su perro. En todos los casos, manténgalo con correa. ¡Gracias!',
        ],
        default => [
            'Départ :', 'Arrivée :', 'Distance :', 'Dénivelé :', 'Durée :',
            'Homologué FFRandonnée', 'Itinéraire :', 'Boucle', "Appel d'urgence :", 'Balisage',
            'Les montagnes basques et béarnaises sont des espaces pastoraux. Évitez de partir avec votre chien. Dans tous les cas, tenez-le en laisse. Merci !',
        ],
    };

$sl = match ($lang) {
    'en'    => ['poi' => "Don't miss out", 'etapes' => 'Stages', 'equip' => 'Equipment', 'warn' => 'Warning'],
    'es'    => ['poi' => 'No te lo pierdas', 'etapes' => 'Etapas', 'equip' => 'Equipamiento', 'warn' => 'Advertencias'],
    default => ['poi' => 'À ne pas manquer', 'etapes' => 'Étapes', 'equip' => 'Équipements', 'warn' => 'Attention'],
};

$randoText = match ($lang) {
    'en'    => 'To properly prepare for your hike and adopt the right behavior in the mountains, visit',
    'es'    => 'Para preparar bien tu excursión y adoptar los buenos hábitos en la montaña, visita',
    default => 'Pour bien préparer sa rando et adopter les bons gestes en montagne, rendez-vous sur',
};

$isVelo   = str_contains($type, 'élo');
$langAttr = match ($lang) { 'en' => 'en', 'es' => 'es', default => 'fr' };
?>
<!DOCTYPE html>
<html lang="<?= $langAttr ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= Html::encode($titre) ?></title>
<?php
    $metaDesc = implode(' — ', array_filter([
        $titre,
        $commune      ? $model->commune_depart                 : null,
        $type         ? $model->getTypeVal()                   : null,
        $difficulte   ? $model->getDifficulteVal()             : null,
        $producteur   ? ($producteur->raison_sociale ?? null)  : null,
    ]));
?>
<meta name="description" content="<?= Html::encode($metaDesc) ?>">
<?php if ($producteur && $producteur->raison_sociale): ?>
<meta name="author" content="<?= Html::encode($producteur->raison_sociale) ?>">
<?php endif; ?>
<meta name="dcterms.title" content="<?= Html::encode($titre) ?>">
<?php $fontsDir = Yii::getAlias('@app') . '/fonts'; ?>
<style>
<?php if ($forPdf): ?>
@font-face { font-family:'Atkinson'; font-weight:400; font-style:normal;  src:url('file://<?= $fontsDir ?>/AtkinsonHyperlegible-Regular.ttf') format('truetype'); }
@font-face { font-family:'Atkinson'; font-weight:700; font-style:normal;  src:url('file://<?= $fontsDir ?>/AtkinsonHyperlegible-Bold.ttf') format('truetype'); }
@font-face { font-family:'Atkinson'; font-weight:400; font-style:italic;  src:url('file://<?= $fontsDir ?>/AtkinsonHyperlegible-Italic.ttf') format('truetype'); }
@font-face { font-family:'Atkinson'; font-weight:700; font-style:italic;  src:url('file://<?= $fontsDir ?>/AtkinsonHyperlegible-BoldItalic.ttf') format('truetype'); }
<?php endif; ?>
</style>
<style>
/* ── Reset & base ─────────────────────────────────── */
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: 'Atkinson', Arial, Helvetica, sans-serif; font-size: 12pt; line-height: 1.5; color: #222; background: #fff; }
img  { border: 0; }
a    { color: #1f5468; }

/* ── Skip link (RGAA) ─────────────────────────────── */
.skip-link {
    position: absolute; top: -100px; left: 0;
    background: #1f5468; color: #fff;
    padding: 8px 16px; z-index: 999;
    font-size: 10pt; text-decoration: none;
}
.skip-link:focus { top: 0; }

/* ── Navigation screen ────────────────────────────── */
.fiche-nav { background: #1f5468; padding: 8px 20px; }
.fiche-nav a { color: #fff; text-decoration: none; font-size: 10pt; margin-right: 16px; }
.fiche-nav a:hover { text-decoration: underline; }

/* ── Conteneur page ───────────────────────────────── */
.page { padding: 0 9mm; }
#contenu-principal{margin-top:0;padding-top: 0;}
/* ── Header / Footer bord perdu ───────────────────── */
/* Dépassent du padding de .page via marges négatives */
header {
    position: relative;
    margin: 0 -9mm;
    /*min-height: 10mm;*/
    background-repeat: repeat-x;
    background-repeat-y:no-repeat;
    background-size: 210mm 75%;
    
}

main{padding:20px;}
footer {
    font-size: 9pt;
    color: #fff;
    text-align: center;
    
}
footer address { font-style: normal; padding-top:2mm;}
footer a { color: #fff; }

/* ── Titre + logo producteur ──────────────────────── */
.titre-logo-row { overflow: hidden; width: 100%; margin-top:0; padding-top:0;padding-bottom:0;padding-left:20px;padding-right:20px;}
.titre-logo-row::after { content: ''; display: block; clear: both; }
.titre-block { float: left; max-width: 75%; }
.logo-block  { float: right; max-width: 25%; text-align: right; padding-top: 2mm; }
.logo-block img { max-height: 30mm; max-width: 100%; }

/* ── Logos header (ancien, conservé) ─────────────── */
.logos-row { width: 100%; margin-bottom: 6mm; }
.logos-row td { vertical-align: middle; }
.logos-row .td-right { text-align: right; }

/* ── Titres & badges ──────────────────────────────── */
.fiche-title    { font-size: 24pt; font-weight: bold; color: #000; line-height: 1.1; }
.fiche-commune  { font-size: 20pt; color: #000; padding-bottom: 0; margin-bottom: 0; }
.fiche-type     { display: inline-block; background: #1f5468; color: #fff; padding: 0 10px; font-size: 11pt; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 4mm; font-weight: 900; }
.fiche-homologue { display: inline-block; color: #E21D3B; font-weight: bold; font-size: 10pt; margin-bottom: 3mm; }
/*.diff-picto { position: absolute; top: 0; left: 100%; z-index: 100; height: 100%; width: auto; }*/

/* ── Descriptif + photos ──────────────────────────── */
.desc-photo-table { width: 100%; margin-bottom: 4mm; }
.desc-photo-table td { vertical-align: top; }
.desc-cell  { width: 50%; padding-right: 4mm; }
.photo-cell { width: 50%; }
.photo-full { width: 100%; }
.photos-two-row { width: 100%; }
.photos-two-row td { width: 50%; vertical-align: top; }
.photos-two-row td:first-child { padding-right: 2mm; }
.desc-full { width: 100%; clear: both; margin-bottom: 4mm;margin-top:-20px; }
img.photo { max-width: 100%; display: block; }
figcaption { font-size: 8pt; color: #666; margin-top: 1mm; }

/* ── Séparateur ───────────────────────────────────── */
.sep { border: none; border-top: 1px solid #1f5468; margin: 4mm 0; }

/* ── Tableau infos ────────────────────────────────── */
.info-row { max-width: 100%; margin-bottom: 2mm; margin-top:3mm;clear:both;}
.info-row td { vertical-align: middle; padding: 2px 4px; }
.td-picto { width: 10mm; text-align: center; }
.td-label { font-size: 11pt; color: #1f5468; font-weight: bold; white-space: nowrap; padding-right: 4px; }
.td-value { font-size: 10pt;font-weight:900; white-space: nowrap;padding-left: 4px; padding-right: 4px;  border-right: 1px solid #1f5468;}
.td-value-last { font-size: 10pt; padding-left: 4px; }

/* ── Alerte pastorale ─────────────────────────────── */
.alerte-row { width: 100%; margin: 3mm 0; }
.alerte-row td { vertical-align: middle; font-size: 11pt;font-weight:900; }
.alerte-icon { width: 10mm; text-align: center; }
.alerte-text { padding-left: 4px; }
.puce-etoile{ padding-left: 4px;position:relative; display:inline-block;top: 7px;}
/* ── Sections ─────────────────────────────────────── */
section { margin-top: 5mm; }
h2 { font-size: 14pt; color: #1f5468; font-weight: bold; padding-bottom: 2mm; margin-bottom: 3mm; }
#sec-poi, #sec-etapes, #sec-equip { font-size: 24pt; color: #222; }

/* ── POI ──────────────────────────────────────────── */
.poi-list { list-style: none; padding: 0; margin: 0; }
.poi-list li { margin-bottom: 2mm; padding-left: 4mm; position: relative; }
.poi-list li::before { content: "•"; position: absolute; left: 0; color: #555; font-size: 14pt; line-height: 1.2; }
.poi-nom { color: #1f5468; font-weight: bold; }

/* ── Étapes ───────────────────────────────────────── */
.etape-num { color: #1f5468; font-weight: bold; }
.etape-nom { color: #1f5468; font-weight: bold; }

/* ── Équipements / Attention ──────────────────────── */
.bullet-list { list-style: disc; padding-left: 5mm; margin: 0; }
.bullet-list li { margin-bottom: 1mm; }

/* ── Réussirmarando ───────────────────────────────── */
.rando-link { font-size: 11pt; margin-top: 4mm; }

/* ── Utilitaires ──────────────────────────────────── */
.sr-only { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0,0,0,0); white-space: nowrap; }
.no-print { }

/* ── Écran ────────────────────────────────────────── */
@media screen {
    body  { background: #f0f0f0; }
    .page { max-width: 210mm; margin: 0 auto; background: #fff; padding: 20px 9mm; box-shadow: 0 0 10px rgba(0,0,0,.15); }
    /*header { margin-top: -20px;margin-left:-20px;border:1px solid red; }   annule le padding-top de .page à l'écran */
    footer {
        display: block;
        width: 100%;
        margin: 0 -9mm;
        min-height: 18mm;
        padding: 4mm 6mm;
        background-repeat: repeat-x;
        background-size: auto 100%;
    }
}

/* ── Type itinéraire picto ────────────────────────── */
.fiche-type-wrap { display: block; width:100%;line-height:32px;padding:0;margin:0;}
.fiche-type-wrap span{ display: inline-block; line-height:32px;padding:0;margin:0; float:left;padding-left:10px;padding-right:10px;}

.fiche-type-wrap img {display: inline-block; line-height:32px;padding:0;margin:0;float:left;}

/* ── Commune (picto-where) ────────────────────────── */
.picto-where { vertical-align: middle; margin-left: -15px; margin-right: 0; }

/* ── Impression / PDF ─────────────────────────────── */
@media print {
    .no-print { display: none !important; }
    .page { padding: 0 9mm; }
    section { page-break-inside: avoid; }
    h2 { page-break-after: avoid; }
    .picto-where { height: 32px !important; margin-left: 0; }
}
</style>
<?php if ($withPdfCss): ?>
<style>
/* ── WeasyPrint : en-têtes/pieds répétés via CSS Paged Media ── */
@page {
    size: A4 portrait;
    margin: 35mm 0mm 20mm 0mm;
    @top-center    { content: element(page-header); }
    @bottom-center { content: element(page-footer); }
}
.page { padding: 0px 0 0 0; }
header[role="banner"] {
    position: running(page-header);
    width: 210mm;
    height: 35mm;
    margin: 0;
    overflow: hidden;
    padding: 0;
    background-color: #ffffff;
    border: 0 none;
}
footer[role="contentinfo"] {
    position: running(page-footer);
    width: 210mm;
    height: 20mm;
    margin: 0;
    padding-top: 2mm;
    background-size: 210mm 20mm;
    background-repeat: no-repeat;
}
.diff-picto {
    display: block !important;
    position: absolute;
    top: 20px; right: 10px; left: auto;
    height: 100px; width: auto;
    z-index: 200000;
}
.fiche-type-wrap { display: inline-block; padding: 0; margin: 0; }

/* ── Pictos : forcer les dimensions (WeasyPrint ignore les attributs HTML) */
.td-picto img    { height: 42px; width: auto; }
.td-picto img[height="32"] { height: 32px; }
.alerte-icon img { height: 32px; width: auto; }
.balisage-img    { height: 42px; width: auto; }
.picto-where     { height: 42px !important; width: auto;padding:10px;margin-left:-8px; }
img[aria-hidden="true"] { height: 32px; width: 16px; }
</style>
<?php endif; ?>
</head>
<body>
<a href="#contenu-principal" class="skip-link">Aller au contenu principal</a>

<!-- Navigation (écran uniquement) -->
<nav class="fiche-nav no-print" aria-label="Navigation">
  <a href="/">Accueil</a>
  <a href="<?= Html::encode(Url::to(['/topoguide/pdf', 'lang' => $lang, 'id' => $model->id])) ?>">Télécharger le PDF</a>
  <a href="#" onclick="window.print();return false;">Imprimer</a>
</nav>

<div class="page">

  <header role="banner"<?php if ($pi['haut']): ?> style="background-image:url('<?= $pi['haut'] ?>')"<?php endif; ?>>
    <?php if ($diffPicto): ?>
    <img src="<?= $diffPicto ?>" alt="<?= $difficulte ?>" class="diff-picto">
    <?php endif; ?>
  </header>

<?php
// Closure réutilisée : footer identique en deux positions selon le moteur
$renderFooter = function() use ($producteur, $pi): void {
    if (!$producteur) return; ?>
  <footer role="contentinfo"<?php if ($pi['pied']): ?> style="background-image:url('<?= $pi['pied'] ?>')"<?php endif; ?>>
    <address>
      <strong><?= Html::encode($producteur->raison_sociale ?? '') ?></strong><br>
      <?php foreach (['adresse_1', 'adresse_2', 'adresse_3'] as $field): ?>
        <?php if (!empty($producteur->$field)): ?>
          <?= Html::encode($producteur->$field) ?> - 
        <?php endif; ?>
      <?php endforeach; ?>
      <?php if ($producteur->code_postal || $producteur->commune): ?>
        <?= Html::encode(trim($producteur->code_postal . ' ' . $producteur->commune)) ?> - 
      <?php endif; ?>
      <?php if ($producteur->telephone): ?>
        <a href="tel:<?= Html::encode($producteur->telephone) ?>"><?= Html::encode($producteur->telephone) ?></a><?php if ($producteur->url): ?> — <?php endif; ?>
      <?php endif; ?>
      <?php if ($producteur->url): ?>
        <a href="<?= Html::encode($producteur->url) ?>"><?= Html::encode($producteur->url) ?></a>
      <?php endif; ?>
    </address>
  </footer>
<?php }; ?>

<?php // Footer en début de document : position:running() actif dès la page 1 ?>
<?php if ($forPdf): $renderFooter(); endif; ?>

  <!-- Titre + logo producteur -->
  <div class="titre-logo-row">
    <div class="titre-block">
      <h1 class="fiche-title"><?= Html::encode($titre) ?></h1>

      <?php if ($homologue): ?>
      <p class="fiche-homologue"><?= Html::encode($lHomologue) ?></p>
      <?php endif; ?>

      <?php if ($commune): ?>
      <h2 class="fiche-commune">
        <?php if ($pi['where']): ?>
        <img src="<?= $pi['where'] ?>" alt="Commune de départ" class="picto-where" style:"margin-left:60px;height:32px;">
        <?php endif; ?>
        <?= Html::encode($commune) ?>
      </h2>
      <?php endif; ?>

      <?php if ($type): ?>
      <h3 class="fiche-type-wrap">
        <?php if ($pi['typeiti']): ?>
        <img src="<?= $pi['typeiti'] ?>" alt="" aria-hidden="true" width="16" height="32">
        <?php endif; ?>
        <span class="fiche-type" aria-label="Type d'itinéraire : <?= Html::encode($type) ?>"><?= Html::encode(mb_strtoupper($type)) ?></span>
      </h3>
      <?php endif; ?>
    </div><!-- .titre-block -->

    <?php if ($logoSrc): ?>
    <div class="logo-block">
      <img src="<?= $logoSrc ?>" alt="<?= Html::encode($producteur->raison_sociale ?? '') ?>">
    </div>
    <?php endif; ?>
  </div><!-- .titre-logo-row -->



  <!-- ══════════════════════════════════════════════════
       CONTENU PRINCIPAL
  ═══════════════════════════════════════════════════ -->
  <main id="contenu-principal">

    <!-- Descriptif + photos ─────────────────────────── -->
    <?php if ($descriptif || $photo1): ?>
    <section aria-label="Description">
      <?php if ($photo2): ?>
        <!-- description pleine largeur, 2 photos en dessous -->
        <p class="desc-full"><?= nl2br(Html::encode($descriptif)) ?></p>
        <table class="photos-two-row" role="presentation">
          <tr>
            <td>
              <figure>
                <img src="<?= Html::encode($photo1['url']) ?>" alt="<?= Html::encode($photo1['titre'] ?: $titre) ?>" class="photo">
                <?php if ($photo1['titre']): ?><figcaption><?= Html::encode($photo1['titre']) ?></figcaption><?php endif; ?>
              </figure>
            </td>
            <td>
              <figure>
                <img src="<?= Html::encode($photo2['url']) ?>" alt="<?= Html::encode($photo2['titre'] ?: $titre) ?>" class="photo">
                <?php if ($photo2['titre']): ?><figcaption><?= Html::encode($photo2['titre']) ?></figcaption><?php endif; ?>
              </figure>
            </td>
          </tr>
        </table>
      <?php else: ?>
        <!-- descriptif gauche, 1 photo droite -->
        <table class="desc-photo-table" role="presentation">
          <tr>
            <?php if ($descriptif): ?>
            <td class="desc-cell">
              <p><?= nl2br(Html::encode($descriptif)) ?></p>
            </td>
            <?php endif; ?>
            <?php if ($photo1): ?>
            <td class="photo-cell">
              <figure>
                <img src="<?= Html::encode($photo1['url']) ?>" alt="<?= Html::encode($photo1['titre'] ?: $titre) ?>" class="photo">
                <?php if ($photo1['titre']): ?><figcaption><?= Html::encode($photo1['titre']) ?></figcaption><?php endif; ?>
              </figure>
            </td>
            <?php endif; ?>
          </tr>
        </table>
      <?php endif; ?>
    </section>
    <?php endif; ?>

    <hr class="sep" aria-hidden="true">

    <!-- Tableau d'informations ──────────────────────── -->
    <section aria-labelledby="sec-infos">
      <h2 id="sec-infos" class="sr-only">Informations pratiques</h2>

      <!-- Ligne départ / arrivée / distance / dénivelé / durée -->
      <table class="info-row" role="presentation">
        <tr>
          <?php if ($pi['where']): ?>
          <td class="td-picto"><img src="<?= $pi['where'] ?>" alt="" height="32"></td>
          <?php endif; ?>
          <th class="td-label" scope="row"><?= $lDepart ?></th>
          <td class="td-value"><?= Html::encode($commune) ?></td>

          <?php if ($pi['distance']): ?>
          <td class="td-picto"><img src="<?= $pi['distance'] ?>" alt="" height="42"></td>
          <?php endif; ?>
          <th class="td-label" scope="row"><?= $lDistance ?></th>
          <?php if ($denivele !== null && $denivele !== ''): ?>
            <td class="td-value"><?= Html::encode((string)$distance) ?> km</td>
            <?php if ($pi['denivele']): ?>
            <td class="td-picto"><img src="<?= $pi['denivele'] ?>" alt="" height="42"></td>
            <?php endif; ?>
            <th class="td-label" scope="row"><?= $lDenivele ?></th>
            <td class="td-value"><?= Html::encode((string)$denivele) ?> m</td>
          <?php else: ?>
            <td class="td-value"><?= Html::encode((string)$distance) ?> km</td>
          <?php endif; ?>

          <?php if ($duree !== ''): ?>
          <?php if ($pi['duree']): ?>
          <td class="td-picto"><img src="<?= $pi['duree'] ?>" alt="" height="42"></td>
          <?php endif; ?>
          <th class="td-label" scope="row"><?= $lDuree ?></th>
          <td class="td-value-last"><?= Html::encode($duree) ?></td>
          <?php endif; ?>
        </tr>
        <tr>
          <td class="td-picto" aria-hidden="true"></td>
          <th class="td-label" scope="row"><?= $lArrivee ?></th>
          <td class="td-value"><?= Html::encode($communeArr) ?></td>
          <td colspan="<?= ($denivele !== null && $denivele !== '') ? 5 : 3 ?>" aria-hidden="true"></td>
        </tr>
      </table>

      <!-- Ligne boucle / parking / urgence / balisage -->
      <?php $hasBoucleRow = $boucle || $parking || $balisageSrc; ?>
      <?php if ($hasBoucleRow): ?>
      <table class="info-row" role="presentation">
        <tr>
          <?php if ($boucle): ?>
          <?php if ($pi['loop']): ?>
          <td class="td-picto"><img src="<?= $pi['loop'] ?>" alt="" height="32"></td>
          <?php endif; ?>
          <th class="td-label" scope="row"><?= $lItineraire ?></th>
          <td class="td-value"><strong><?= Html::encode($lBoucle) ?></strong></td>
          <?php endif; ?>

          <?php if ($parking): ?>
          <?php if ($pi['parking']): ?>
          <td class="td-picto"><img src="<?= $pi['parking'] ?>" alt="" height="42"></td>
          <?php endif; ?>
          <td class="td-value"><?= Html::encode($parking) ?></td>
          <?php endif; ?>

          <?php if ($pi['112']): ?>
          <td class="td-picto"><img src="<?= $pi['112'] ?>" alt="" height="42"></td>
          <?php endif; ?>
          <th class="td-label" scope="row"><?= $lAppel ?></th>
          <td class="td-value"><strong>112</strong></td>

          <?php if ($balisageSrc): ?>
          <td class="td-label"><?= Html::encode($lBalisage) ?></td>
          <td class="td-value-last"><img src="<?= Html::encode($balisageSrc) ?>" alt="Balisage" height="42" class="balisage-img"></td>
          <?php endif; ?>
        </tr>
      </table>
      <?php endif; ?>
    <hr class="sep" aria-hidden="true">
      <!-- Alerte pastorale -->
      <table class="alerte-row" role="presentation">
        <tr>
          <?php if ($pi['alerte']): ?>
          <td class="alerte-icon"><img src="<?= $pi['alerte'] ?>" alt="" height="32"></td>
          <?php endif; ?>
          <td class="alerte-text"><strong><?= Html::encode($alerteTexte) ?></strong></td>
        </tr>
      </table>
    </section>

    <hr class="sep" aria-hidden="true">

    <!-- À ne pas manquer (POI) ──────────────────────── -->
    <?php if (!empty($poi)): ?>
    <section aria-labelledby="sec-poi">

      <h2 id="sec-poi">
      <?php if ($pi['alerte']): ?>
          <span class="puce-etoile"><img src="<?= $pi['poi'] ?>" alt="" height="32"></span>
      <?php endif; ?>
        <?= Html::encode($sl['poi']) ?></h2>
      <ul class="poi-list">
        <?php foreach ($poi as $p): ?>
          <?php
          $pFr  = is_array($p) ? ($frPoi[$p['id'] ?? ''] ?? []) : [];
          $nom  = is_array($p) ? trim($p['nom'] ?? $p['Nom'] ?? $pFr['nom'] ?? '')               : trim((string)$p);
          $desc = is_array($p) ? trim($p['descriptif'] ?? $p['Descriptif'] ?? $pFr['descriptif'] ?? '') : '';
          if (!$nom && !$desc) continue;
          ?>
          <li>
            <?php if ($nom): ?><span class="poi-nom"><?= Html::encode(rtrim($nom, '.')) ?>.</span> <?php endif; ?>
            <?= Html::encode($desc) ?>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
    <?php endif; ?>

    <!-- Carte statique ──────────────────────────────── -->
    <?php if ($mapSrc): ?>
    <section aria-labelledby="sec-carte">
      <figure>
        <img src="<?= Html::encode($mapSrc) ?>"
             alt="Carte de l'itinéraire <?= Html::encode($titre) ?>"
             style="max-width:100%;display:block;">
      </figure>
    </section>
    <?php endif; ?>

    <!-- Étapes ──────────────────────────────────────── -->
    <?php if (!empty($etapes)): ?>
    <section aria-labelledby="sec-etapes">
      <h2 id="sec-etapes">
              <?php if ($pi['alerte']): ?>
          <span class="puce-etoile"><img src="<?= $pi['poi'] ?>" alt="" height="32"></span>
      <?php endif; ?>
        
        <?= Html::encode($sl['etapes']) ?></h2>
      <ol style="padding-left:5mm;margin:0;">
        <?php foreach ($etapes as $i => $e): ?>
          <?php
          if (is_array($e)) {
              $eFr   = $frEtapes[$e['id'] ?? ''] ?? [];
              $step  = (int)($e['ordre'] ?? $e['Ordre'] ?? $i + 1);
              $eNom  = (string)($e['nom_etape']  ?? $e['NomEtape']  ?? $e['etapes']['thes_libelle'] ?? $eFr['nom_etape'] ?? '');
              $eDesc = (string)($e['descriptif'] ?? $e['Descriptif'] ?? $eFr['descriptif'] ?? '');
          } else {
              $step = $i + 1; $eNom = (string)$e; $eDesc = '';
          }
          ?>
          <li value="<?= $step ?>" style="margin-bottom:2mm;">
            <?php if ($eNom): ?>
            <span class="etape-nom"><?= Html::encode(trim($eNom, '.')) ?>.</span>
            <?php endif; ?>
            <?= Html::encode($eDesc) ?>
          </li>
        <?php endforeach; ?>
      </ol>
    </section>
    <?php endif; ?>

    <!-- Équipements ─────────────────────────────────── -->
    <?php if (!empty($equipements)): ?>
    <section aria-labelledby="sec-equip">
      <h2 id="sec-equip">
        <?php if ($pi['alerte']): ?>
          <span class="puce-etoile"><img src="<?= $pi['poi'] ?>" alt="" height="32"></span>
        <?php endif; ?>
        <?= Html::encode($sl['equip']) ?></h2>
      <ul class="bullet-list">
        <?php foreach ($equipements as $eq): ?>
          <?php
          if (!is_array($eq)) { $nom = trim((string)$eq); }
          else {
              $nom = trim($eq['nom'] ?? $eq['Nom'] ?? '');
              if (!$nom) {
                  foreach ($eq as $val) {
                      if (is_array($val) && !empty($val['thes_libelle'])) { $nom = trim($val['thes_libelle']); break; }
                  }
              }
          }
          if (!$nom) continue; ?>
          <li><?= Html::encode($nom) ?></li>
        <?php endforeach; ?>
      </ul>
    </section>
    <?php endif; ?>

    <!-- Points d'attention ──────────────────────────── -->
    <?php if (!empty($attentions)): ?>
    <section aria-labelledby="sec-attention">
      <h2 id="sec-attention">
        <?php if ($pi['alerte']): ?>
          <span class="puce-etoile"><img src="<?= $pi['poi'] ?>" alt="" height="32"></span>
        <?php endif; ?>
        <?= Html::encode($sl['warn']) ?></h2>
      <ul class="bullet-list">
        <?php foreach ($attentions as $a): ?>
          <?php
          if (!is_array($a)) { $desc = trim((string)$a); }
          else {
              $desc = trim($a['descriptif'] ?? $a['Descriptif'] ?? $a['nom'] ?? $a['Nom'] ?? '');
              if (!$desc) {
                  foreach ($a as $val) {
                      if (is_array($val) && !empty($val['thes_libelle'])) { $desc = trim($val['thes_libelle']); break; }
                  }
              }
          }
          if (!$desc) continue; ?>
          <li><?= Html::encode($desc) ?></li>
        <?php endforeach; ?>
      </ul>
    </section>
    <?php endif; ?>

    <!-- Lien réussirmarando (hors vélo) ─────────────── -->
    <?php if (!$isVelo): ?>
    <p class="rando-link">
      <?= Html::encode($randoText) ?>
      <a href="https://reussirmarando.com?utm_source=pdf_iti&utm_medium=pdf&utm_campaign=pdf-iti">
        https://reussirmarando.com
      </a>
    </p>
    <?php endif; ?>

  </main>

  <!-- ══════════════════════════════════════════════════
       PIED DE PAGE : producteur (écran uniquement — WeasyPrint est en début de document)
  ═══════════════════════════════════════════════════ -->
  <?php if (!$forPdf): $renderFooter(); endif; ?>

</div><!-- .page -->
</body>
</html>
