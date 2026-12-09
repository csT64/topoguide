<?php

use app\helpers\Bouton;
use app\helpers\Icon;
use yii\helpers\Html;
use yii\helpers\Url;

/** @var app\models\Itineraire $model */
/** @var string|null $carteUrl */

$etapes = $model->getEtapes();

$etapesCoords = [];
foreach ($etapes as $e) {
    $lat = preg_replace('/[^\d.\-]/', '', $e['latitudedecimalegooglemap'] ?? $e['lat'] ?? '');
    $lon = preg_replace('/[^\d.\-]/', '', $e['longitudedecimalegooglemap'] ?? $e['lon'] ?? '');
    $etapesCoords[] = ['nom' => $e['nom_etape'] ?? $e['nom'] ?? '—', 'lat' => $lat, 'lon' => $lon];
}

$latDepart  = (string)($model->latitude  ?? '');
$lonDepart  = (string)($model->longitude ?? '');
$gpxUrl     = $model->doc_gpx ? Yii::$app->urlManager->createUrl(['/gmap/proxy', 'url' => $model->doc_gpx]) : null;
$kmlUrl     = $model->doc_kml ? Yii::$app->urlManager->createUrl(['/gmap/proxy', 'url' => $model->doc_kml]) : null;
$traceDisponible = $gpxUrl || $kmlUrl;

$this->title = 'Carte — ' . ($model->getTitle() ?: $model->id);
$this->params['breadcrumbs'][] = ['label' => 'Itinéraires', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->getTitle() ?: $model->id, 'url' => ['view', 'id' => $model->id, 'lang' => 'fr']];
$this->params['breadcrumbs'][] = 'Carte';
?>
<div class="itineraire-carte">
    <div class="page-header mb-3">
        <div>
            <h1>Éditeur de carte <span class="texte-meta"><?= Html::encode($model->id) ?></span></h1>
            <p class="page-header-sub"><?= Html::encode($model->getTitle()) ?></p>
        </div>
        <div class="page-header-actions">
            <?= Html::a('← Retour liste', ['index'], ['class' => 'btn btn-link']) ?>
            <?= Html::a('Voir fiche', ['view', 'id' => $model->id, 'lang' => 'fr'], ['class' => 'btn btn-outline-secondary']) ?>
        </div>
    </div>

    <!-- Carte statique + infos tracé (compact) -->
    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <section class="panel py-2 px-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="flex-shrink-0">
                        <?php if ($carteUrl): ?>
                            <img src="<?= Html::encode($carteUrl) ?>" style="height:80px;width:auto;border:1px solid var(--color-border);border-radius:4px" alt="Aperçu carte">
                        <?php else: ?>
                            <div style="height:80px;width:120px;background:var(--color-surface);border:1px dashed var(--color-border);border-radius:4px;display:flex;align-items:center;justify-content:center">
                                <span class="texte-meta" style="font-size:.75em">Aucune carte</span>
                            </div>
                        <?php endif ?>
                    </div>
                    <div>
                        <div class="fw-semibold mb-1" style="font-size:.9em">Carte statique</div>
                        <div class="d-flex gap-2 flex-wrap">
                            <?php if ($carteUrl): ?>
                                <?= Bouton::post(Icon::svg('trash') . ' Supprimer', ['supprimer-carte', 'id' => $model->id], ['class' => 'btn btn-sm btn-outline-danger', 'data-confirm' => 'Supprimer cette carte ?']) ?>
                                <?= Bouton::post(Icon::svg('refresh') . ' Régénérer', ['generer-carte', 'id' => $model->id], ['class' => 'btn btn-sm btn-outline-warning']) ?>
                            <?php else: ?>
                                <?= Bouton::post(Icon::svg('refresh') . ' Générer', ['generer-carte', 'id' => $model->id], ['class' => 'btn btn-sm btn-warning']) ?>
                            <?php endif ?>
                        </div>
                    </div>
                </div>
            </section>
        </div>
        <div class="col-md-6">
            <section class="panel py-2 px-3">
                <div class="fw-semibold mb-1" style="font-size:.9em"><?= Icon::svg('map-pin') ?> Tracé</div>
                <div class="small">
                    <?php if ($model->doc_gpx): ?>
                        <span class="pill pill-ok me-2"><span class="pill-dot"></span>GPX affiché sur la carte</span>
                        <a href="<?= Html::encode($model->doc_gpx) ?>" target="_blank" class="text-body-secondary"><?= Html::encode(basename($model->doc_gpx)) ?></a>
                    <?php elseif ($model->doc_kml): ?>
                        <span class="pill pill-ok me-2"><span class="pill-dot"></span>KML affiché sur la carte</span>
                        <a href="<?= Html::encode($model->doc_kml) ?>" target="_blank" class="text-body-secondary"><?= Html::encode(basename($model->doc_kml)) ?></a>
                    <?php else: ?>
                        <span class="pill pill-danger"><span class="pill-dot"></span>Pas de tracé — carte centrée sur le départ</span>
                    <?php endif ?>
                    <?php if ($model->doc_gpx || $model->doc_kml): ?>
                        <div class="hint-block mt-1">Fichiers fournis par Tourinsoft, non modifiables ici.</div>
                    <?php endif ?>
                </div>
            </section>
        </div>
    </div>

    <!-- Zone principale : carte + formulaire côte à côte -->
    <?= Html::beginForm(['sauvegarder-positions', 'id' => $model->id], 'post') ?>
    <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->getCsrfToken()) ?>

    <div class="row g-3 align-items-start">

        <!-- Colonne gauche : carte interactive -->
        <div class="col-lg-6">
            <section class="panel">
                <h2 class="section-title"><?= Icon::svg('map-pin') ?> Positionnement des marqueurs <span class="text-body-secondary fw-normal small">— glissez pour repositionner</span></h2>
                <div id="leaflet-map" style="height:520px;border-radius:4px"></div>
                <p class="texte-meta mt-2 mb-0">Glissez un marqueur pour modifier sa position. Les coordonnées se mettent à jour dans le formulaire à droite.</p>
            </section>
        </div>

        <!-- Colonne droite : positions -->
        <div class="col-lg-6">
            <section class="panel">
                <h2 class="section-title">Positions des marqueurs</h2>
                <p class="texte-meta mb-3" style="font-size:.82em">Les valeurs <span class="coords-orig-example">en gris</span> sont les coordonnées actuelles (origine flux). Elles s'affichent modifiées dès que vous bougez un marqueur.</p>

                <h3 class="mb-2">Départ</h3>
                <div class="row g-2 mb-4">
                    <div class="col-6">
                        <label class="form-label small mb-1" for="lat_depart">Latitude</label>
                        <div class="coords-orig" id="orig-lat-depart"><?= Html::encode($latDepart) ?></div>
                        <input type="text" id="lat_depart" name="lat_depart" class="form-control form-control-sm coord-input"
                               data-orig="<?= Html::encode($latDepart) ?>"
                               value="<?= Html::encode($latDepart) ?>" placeholder="ex: 43.1481746">
                    </div>
                    <div class="col-6">
                        <label class="form-label small mb-1" for="lon_depart">Longitude</label>
                        <div class="coords-orig" id="orig-lon-depart"><?= Html::encode($lonDepart) ?></div>
                        <input type="text" id="lon_depart" name="lon_depart" class="form-control form-control-sm coord-input"
                               data-orig="<?= Html::encode($lonDepart) ?>"
                               value="<?= Html::encode($lonDepart) ?>" placeholder="ex: -0.4557289">
                    </div>
                </div>

                <?php if ($etapesCoords): ?>
                    <h3 class="mb-2">Étapes</h3>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-3" style="font-size:.82em">
                            <caption class="visually-hidden">Coordonnées des étapes</caption>
                            <thead>
                                <tr>
                                    <th scope="col" style="width:28px">#</th>
                                    <th scope="col">Nom</th>
                                    <th scope="col" style="width:130px">Lat</th>
                                    <th scope="col" style="width:130px">Lon</th>
                                    <th scope="col" style="width:28px"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($etapesCoords as $i => $e): ?>
                                    <tr>
                                        <td class="text-center"><span class="badge text-bg-danger"><?= $i + 1 ?></span></td>
                                        <td><?= Html::encode($e['nom']) ?></td>
                                        <td>
                                            <div class="coords-orig" id="orig-etape-lat-<?= $i ?>"><?= Html::encode($e['lat']) ?></div>
                                            <input type="text" id="etape_lat_<?= $i ?>" name="etape_lat[<?= $i ?>]"
                                                   class="form-control form-control-sm etape-lat coord-input" data-index="<?= $i ?>"
                                                   data-orig="<?= Html::encode($e['lat']) ?>"
                                                   value="<?= Html::encode($e['lat']) ?>">
                                        </td>
                                        <td>
                                            <div class="coords-orig" id="orig-etape-lon-<?= $i ?>"><?= Html::encode($e['lon']) ?></div>
                                            <input type="text" id="etape_lon_<?= $i ?>" name="etape_lon[<?= $i ?>]"
                                                   class="form-control form-control-sm etape-lon coord-input" data-index="<?= $i ?>"
                                                   data-orig="<?= Html::encode($e['lon']) ?>"
                                                   value="<?= Html::encode($e['lon']) ?>">
                                        </td>
                                        <td class="text-center">
                                            <?= ($e['lat'] && $e['lon'])
                                                ? '<span class="pill pill-ok"><span class="pill-dot"></span></span>'
                                                : '<span class="pill pill-danger"><span class="pill-dot"></span></span>' ?>
                                        </td>
                                    </tr>
                                <?php endforeach ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-body-secondary mb-3"><em>Aucune étape avec coordonnées dans ce JSON.</em></p>
                <?php endif ?>

                <div class="d-flex align-items-center gap-3">
                    <?= Html::submitButton(Icon::svg('device-floppy') . ' Sauvegarder et régénérer', ['class' => 'btn btn-primary']) ?>
                    <span class="texte-meta" style="font-size:.82em">La carte statique sera régénérée après sauvegarde.</span>
                </div>
            </section>
        </div>
    </div>

    <?= Html::endForm() ?>
</div>

<style>
.coords-orig {
    font-size: .78em;
    color: var(--color-ink-secondary, #888);
    font-family: monospace;
    min-height: 1.2em;
    margin-bottom: 2px;
    transition: color .2s;
}
.coords-orig.changed {
    color: var(--bs-warning-text-emphasis, #856404);
    font-weight: 600;
}
.coord-input.changed {
    border-color: var(--bs-warning, #ffc107);
    background: color-mix(in srgb, var(--bs-warning, #ffc107) 8%, transparent);
}
.coords-orig-example {
    font-family: monospace;
    font-size: .88em;
    color: var(--color-ink-secondary, #888);
}
</style>

<link rel="stylesheet" href="/gmap/leaflet_min.css">
<script src="/gmap/leaflet.js"></script>
<script src="/gmap/leaflet.gpx.js"></script>
<script src="/gmap/leaflet.kml.js"></script>
<script>
(function() {
    var latD   = parseFloat(document.getElementById('lat_depart').value) || 43.3;
    var lonD   = parseFloat(document.getElementById('lon_depart').value) || -0.37;
    var etapes = <?= json_encode(array_values($etapesCoords)) ?>;
    var gpxUrl = <?= json_encode($gpxUrl) ?>;
    var kmlUrl = <?= json_encode($kmlUrl) ?>;

    var map = L.map('leaflet-map').setView([latD, lonD], 12);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap', maxZoom: 18
    }).addTo(map);
    // Force recalcul des tuiles après rendu flex Bootstrap
    setTimeout(function() { map.invalidateSize(); }, 200);

    if (gpxUrl) {
        new L.GPX(gpxUrl, {
            async: true,
            polyline_options: { color: '#0f3296', weight: 3, opacity: 0.9 },
            marker_options: { startIconUrl: null, endIconUrl: null, shadowUrl: null, wptIconUrls: { '': null } }
        }).on('loaded', function(e) { map.fitBounds(e.target.getBounds(), { padding: [40, 40] }); })
          .on('error', function() { console.warn('GPX non chargé'); }).addTo(map);
    }
    if (!gpxUrl && kmlUrl) {
        fetch(kmlUrl).then(function(r) { return r.text(); }).then(function(kml) {
            var layer = new L.KML(kml);
            map.addLayer(layer);
            map.fitBounds(layer.getBounds(), { padding: [40, 40] });
        }).catch(function() { console.warn('KML non chargé'); });
    }

    function pinIcon(color, label) {
        var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="28" height="38" viewBox="0 0 28 38">'
            + '<path d="M14 0C6.3 0 0 6.3 0 14c0 10 14 24 14 24s14-14 14-24C28 6.3 21.7 0 14 0z" fill="' + color + '"/>'
            + '<circle cx="14" cy="14" r="8" fill="white" opacity="0.9"/>'
            + '<text x="14" y="19" text-anchor="middle" font-family="Arial,sans-serif" font-weight="bold" font-size="11" fill="' + color + '">' + label + '</text></svg>';
        return L.divIcon({ html: svg, iconSize: [28, 38], iconAnchor: [14, 38], popupAnchor: [0, -38], className: '' });
    }

    // --- Mise à jour "original" / "changed" ---
    function markChanged(inputEl) {
        var orig = inputEl.dataset.orig;
        var cur  = inputEl.value;
        var origEl = document.getElementById('orig-' + inputEl.id.replace('_', '-').replace('[', '-').replace(']', ''));
        // Find the sibling .coords-orig
        var origDiv = inputEl.previousElementSibling;
        if (origDiv && origDiv.classList.contains('coords-orig')) {
            if (cur !== orig && orig) {
                origDiv.classList.add('changed');
                origDiv.title = 'Valeur d\'origine : ' + orig;
            } else {
                origDiv.classList.remove('changed');
            }
        }
        if (cur !== orig && orig) {
            inputEl.classList.add('changed');
        } else {
            inputEl.classList.remove('changed');
        }
    }

    document.querySelectorAll('.coord-input').forEach(function(inp) {
        inp.addEventListener('change', function() { markChanged(this); });
        inp.addEventListener('input', function() { markChanged(this); });
    });

    // --- Marqueur départ ---
    var markerD = L.marker([latD, lonD], { draggable: true, icon: pinIcon('#2d882d', 'D') }).addTo(map).bindPopup('<strong>Départ</strong>');
    markerD.on('dragend', function(e) {
        var ll = e.target.getLatLng();
        document.getElementById('lat_depart').value = ll.lat.toFixed(7);
        document.getElementById('lon_depart').value = ll.lng.toFixed(7);
        markChanged(document.getElementById('lat_depart'));
        markChanged(document.getElementById('lon_depart'));
    });
    document.getElementById('lat_depart').addEventListener('change', function() {
        var la = parseFloat(document.getElementById('lat_depart').value);
        var lo = parseFloat(document.getElementById('lon_depart').value);
        if (!isNaN(la) && !isNaN(lo)) markerD.setLatLng([la, lo]);
    });

    // --- Marqueurs étapes ---
    var etapeMarkers = [];
    etapes.forEach(function(e, i) {
        var la = parseFloat(e.lat), lo = parseFloat(e.lon);
        if (isNaN(la) || isNaN(lo)) return;
        var m = L.marker([la, lo], { draggable: true, icon: pinIcon('#d22323', String(i + 1)) }).addTo(map).bindPopup('<strong>Étape ' + (i + 1) + '</strong><br>' + e.nom);
        m.on('dragend', function(ev) {
            var ll = ev.target.getLatLng();
            var latInp = document.getElementById('etape_lat_' + i);
            var lonInp = document.getElementById('etape_lon_' + i);
            latInp.value = ll.lat.toFixed(7);
            lonInp.value = ll.lng.toFixed(7);
            markChanged(latInp);
            markChanged(lonInp);
        });
        etapeMarkers.push(m);
    });

    document.querySelectorAll('.etape-lat, .etape-lon').forEach(function(inp) {
        inp.addEventListener('change', function() {
            var idx = parseInt(this.dataset.index);
            var la = parseFloat(document.getElementById('etape_lat_' + idx).value);
            var lo = parseFloat(document.getElementById('etape_lon_' + idx).value);
            if (!isNaN(la) && !isNaN(lo) && etapeMarkers[idx]) etapeMarkers[idx].setLatLng([la, lo]);
        });
    });

    // Fit bounds sur les marqueurs si pas de tracé
    var allLatLng = [[latD, lonD]];
    etapes.forEach(function(e) {
        var la = parseFloat(e.lat), lo = parseFloat(e.lon);
        if (!isNaN(la) && !isNaN(lo)) allLatLng.push([la, lo]);
    });
    if (!gpxUrl && !kmlUrl && allLatLng.length > 1) {
        map.fitBounds(allLatLng, { padding: [30, 30] });
    } else if (!gpxUrl && !kmlUrl) {
        map.setView([latD, lonD], 13);
    }
})();
</script>
