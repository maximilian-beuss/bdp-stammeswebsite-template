<?php
defined('C5_EXECUTE') or die('Access Denied.');

use Concrete\Core\Support\Facade\Application;
use Concrete\Core\Support\Facade\Url;

$app = Application::getFacadeApplication();
$form = $app->make('helper/form');
$token = $app->make('token');

/**
 * @var array      $termine
 * @var array      $stufen
 * @var array      $frei
 * @var array|null $bearbeiten
 * @var int        $jahr
 */

$wert = function ($feld, $ersatz = '') use ($bearbeiten) {
    if (!is_array($bearbeiten)) {
        return $ersatz;
    }

    return isset($bearbeiten[$feld]) ? (string) $bearbeiten[$feld] : $ersatz;
};

// Beim Bearbeiten kommen beginn/ende als DATETIME; die Maske will sie
// getrennt als Datum und Uhrzeit.
$tagVon = $wert('beginnTag', substr($wert('beginn'), 0, 10));
$tagBis = $wert('endeTag', substr($wert('ende'), 0, 10));
$zeitVon = $wert('beginnZeit', substr($wert('beginn'), 11, 5));
$zeitBis = $wert('endeZeit', substr($wert('ende'), 11, 5));
$istGanz = is_array($bearbeiten) ? !empty($bearbeiten['ganztaegig']) : true;
$istEntwurf = is_array($bearbeiten) ? !empty($bearbeiten['entwurf']) : false;
$terminID = (int) $wert('terminID', '0');

$monate = ['', 'Jan', 'Feb', 'Mär', 'Apr', 'Mai', 'Jun', 'Jul', 'Aug', 'Sep', 'Okt', 'Nov', 'Dez'];
$kurz = function ($datetime) use ($monate) {
    $t = strtotime($datetime);

    return (int) date('j', $t) . '. ' . $monate[(int) date('n', $t)] . ' ' . date('Y', $t);
};
?>

<div class="ccm-dashboard-content-full">
    <?php \Concrete\Core\View\View::element('dashboard_navigation', ['aktiv' => 'termine'], 'einfach_bdp'); ?>
    <div class="row">

        <?php /* ---------- Formular ---------- */ ?>
        <div class="col-lg-5">
            <form method="post" action="<?= (string) Url::to('/dashboard/einfach_bdp/termine', 'sichern') ?>">
                <?= $token->output('bdp_termin_sichern') ?>
                <input type="hidden" name="terminID" value="<?= $terminID ?>">

                <h4><?= $terminID > 0 ? t('Termin ändern') : t('Neuer Termin') ?></h4>

                <div class="form-group">
                    <label class="form-label"><?= t('Titel') ?></label>
                    <input type="text" class="form-control" name="titel" maxlength="255"
                           value="<?= h($wert('titel')) ?>" required>
                </div>

                <div class="form-group">
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="ganztaegig" name="ganztaegig" value="1"
                               <?= $istGanz ? 'checked' : '' ?> data-ganztaegig>
                        <label class="form-check-label" for="ganztaegig"><?= t('Ganztägig') ?></label>
                    </div>
                </div>

                <div class="row">
                    <div class="col-6 form-group">
                        <label class="form-label"><?= t('Beginn') ?></label>
                        <input type="date" class="form-control" name="beginnTag" value="<?= h($tagVon) ?>" required>
                    </div>
                    <div class="col-6 form-group" data-zeitfeld<?= $istGanz ? ' hidden' : '' ?>>
                        <label class="form-label"><?= t('Uhrzeit') ?></label>
                        <input type="time" class="form-control" name="beginnZeit" value="<?= h($zeitVon) ?>">
                    </div>
                </div>

                <div class="row">
                    <div class="col-6 form-group">
                        <label class="form-label"><?= t('Ende') ?></label>
                        <input type="date" class="form-control" name="endeTag" value="<?= h($tagBis) ?>">
                        <p class="text-muted small mb-0"><?= t('Leer lassen für eintägige Termine.') ?></p>
                    </div>
                    <div class="col-6 form-group" data-zeitfeld<?= $istGanz ? ' hidden' : '' ?>>
                        <label class="form-label"><?= t('Uhrzeit') ?></label>
                        <input type="time" class="form-control" name="endeZeit" value="<?= h($zeitBis) ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label"><?= t('Kategorie') ?></label>
                    <select class="form-select" name="stufe">
                        <?php foreach ($stufen as $handle => $s) { ?>
                            <option value="<?= h($handle) ?>"<?= $wert('stufe', 'alle') === $handle ? ' selected' : '' ?>>
                                <?= h($s['name']) ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label"><?= t('Ort') ?></label>
                    <input type="text" class="form-control" name="ort" maxlength="255" value="<?= h($wert('ort')) ?>">
                </div>

                <div class="form-group">
                    <label class="form-label"><?= t('Beschreibung') ?></label>
                    <textarea class="form-control" rows="3" name="beschreibung"><?= h($wert('beschreibung')) ?></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label"><?= t('Link') ?></label>
                    <input type="url" class="form-control" name="link" maxlength="512" value="<?= h($wert('link')) ?>">
                </div>

                <div class="form-group">
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="entwurf" name="entwurf" value="1"
                               <?= $istEntwurf ? 'checked' : '' ?>>
                        <label class="form-check-label" for="entwurf">
                            <?= t('Als Entwurf speichern (nicht öffentlich / nicht im Standard-Abo)') ?>
                        </label>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">
                    <?= $terminID > 0 ? t('Änderung speichern') : t('Termin anlegen') ?>
                </button>
                <?php if ($terminID > 0) { ?>
                    <a class="btn btn-secondary" href="<?= (string) Url::to('/dashboard/einfach_bdp/termine') ?>">
                        <?= t('Abbrechen') ?>
                    </a>
                <?php } ?>
            </form>

            <hr>

            <?php /* ---------- Ferien und Feiertage automatisch ---------- */ ?>
            <form method="post" action="<?= (string) Url::to('/dashboard/einfach_bdp/termine', 'abrufen') ?>">
                <?= $token->output('bdp_ferien_abrufen') ?>
                <h5><?= t('Ferien und Feiertage holen') ?></h5>
                <p class="text-muted small">
                    <?= t('Von mehr-schulferien.de, für das Vorjahr und die drei folgenden Jahre. Weiter voraus legen die Ministerien nichts fest.') ?>
                </p>

                <div class="form-group">
                    <label class="form-label" for="land"><?= t('Bundesland') ?></label>
                    <select class="form-select" name="land" id="land">
                        <?php foreach ($laender as $kuerzel => $name) { ?>
                            <option value="<?= h($kuerzel) ?>"<?= $land === $kuerzel ? ' selected' : '' ?>>
                                <?= h($name) ?>
                            </option>
                        <?php } ?>
                    </select>
                    <p class="text-muted small mb-0">
                        <?= t('Beim Wechsel werden die bisher geholten Zeiträume ersetzt. Von Hand eingetragene bleiben.') ?>
                    </p>
                </div>

                <div class="form-check mb-2">
                    <input type="checkbox" class="form-check-input" id="erzwingen" name="erzwingen" value="1">
                    <label class="form-check-label" for="erzwingen">
                        <?= t('Auch Jahre neu holen, die schon aktuell sind') ?>
                    </label>
                </div>

                <button type="submit" class="btn btn-primary"><?= t('Jetzt holen') ?></button>

                <?php if (count($protokoll) > 0) { ?>
                    <details class="mt-3">
                        <summary class="small"><?= t('Letzte Abrufe') ?></summary>
                        <table class="table table-sm mt-2 small">
                            <tbody>
                            <?php foreach ($protokoll as $p) { ?>
                                <tr>
                                    <td><?= h($p['land']) ?></td>
                                    <td><?= (int) $p['jahr'] ?></td>
                                    <td><?= h(date('d.m.Y H:i', strtotime($p['geholt']))) ?></td>
                                    <td>
                                        <?php if ($p['fehler'] !== '') { ?>
                                            <span class="text-danger"><?= h($p['fehler']) ?></span>
                                        <?php } else { ?>
                                            <?= (int) $p['anzahl'] ?> <?= t('Zeiträume') ?>
                                        <?php } ?>
                                    </td>
                                </tr>
                            <?php } ?>
                            </tbody>
                        </table>
                    </details>
                <?php } ?>
            </form>

            <hr>

            <?php /* ---------- Ferien von Hand ---------- */ ?>
            <form method="post" action="<?= (string) Url::to('/dashboard/einfach_bdp/termine', 'ferien') ?>">
                <?= $token->output('bdp_ferien') ?>
                <h5><?= t('Ferien von Hand eintragen') ?></h5>
                <p class="text-muted small">
                    <?= t('Für Zeiträume, die die Schnittstelle nicht kennt, etwa bewegliche Ferientage der einzelnen Schule.') ?>
                </p>
                <div class="form-group">
                    <input type="text" class="form-control" name="ferienTitel"
                           placeholder="<?= t('z. B. beweglicher Ferientag') ?>" maxlength="255">
                </div>
                <div class="row">
                    <div class="col-6 form-group">
                        <input type="date" class="form-control" name="ferienVon">
                    </div>
                    <div class="col-6 form-group">
                        <input type="date" class="form-control" name="ferienBis">
                    </div>
                </div>
                <button type="submit" class="btn btn-secondary"><?= t('Eintragen') ?></button>
            </form>

            <hr>

            <?php /* ---------- Feiertage rechnen (Rückfallebene) ---------- */ ?>
            <form method="post" action="<?= (string) Url::to('/dashboard/einfach_bdp/termine', 'feiertage') ?>">
                <?= $token->output('bdp_feiertage') ?>
                <h5><?= t('Feiertage berechnen') ?></h5>
                <p class="text-muted small">
                    <?= t('Rückfallebene, falls die Schnittstelle ausfällt: Die gesetzlichen Feiertage in Hessen ergeben sich aus dem Osterdatum, inklusive Fronleichnam. Sobald die Schnittstelle dasselbe Jahr liefert, ersetzt sie die gerechneten Einträge.') ?>
                </p>
                <div class="input-group" style="max-width:260px">
                    <input type="number" class="form-control" name="jahr" value="<?= (int) $jahr ?>" min="2000" max="2100">
                    <button class="btn btn-outline-secondary" type="submit"><?= t('Berechnen') ?></button>
                </div>
            </form>
        </div>

        <?php /* ---------- Liste ---------- */ ?>
        <div class="col-lg-7">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                <h4 class="mb-0">
                    <?= t('Termine') ?>
                    <span class="badge bg-secondary" data-termin-zaehler><?= count($termine) ?></span>
                </h4>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-termin-reset hidden>
                    <?= t('Filter zurücksetzen') ?>
                </button>
            </div>

            <?php if (count($termine) === 0) { ?>
                <p class="text-muted"><?= t('Noch keine Termine.') ?></p>
            <?php } else { ?>
                <div class="card card-body p-2 mb-3" data-termin-werkzeuge>
                    <div class="row g-2 align-items-end">
                        <div class="col-sm-6 col-md-4">
                            <label class="form-label small mb-1" for="terminSuche"><?= t('Suche') ?></label>
                            <input type="search" class="form-control form-control-sm" id="terminSuche"
                                   placeholder="<?= t('Titel, Ort …') ?>" data-filter-suche>
                        </div>
                        <div class="col-sm-6 col-md-4">
                            <label class="form-label small mb-1" for="terminKategorie"><?= t('Kategorie') ?></label>
                            <select class="form-select form-select-sm" id="terminKategorie" data-filter-kategorie>
                                <option value=""><?= t('Alle Kategorien') ?></option>
                                <?php foreach ($stufen as $handle => $s) { ?>
                                    <option value="<?= h($handle) ?>"><?= h($s['name']) ?></option>
                                <?php } ?>
                            </select>
                        </div>
                        <div class="col-sm-4 col-md-4">
                            <label class="form-label small mb-1" for="terminJahr"><?= t('Jahr') ?></label>
                            <select class="form-select form-select-sm" id="terminJahr" data-filter-jahr>
                                <option value=""><?= t('Alle Jahre') ?></option>
                                <?php foreach (($jahre ?? []) as $j) { ?>
                                    <option value="<?= (int) $j ?>"><?= (int) $j ?></option>
                                <?php } ?>
                            </select>
                        </div>
                        <div class="col-sm-4 col-md-4">
                            <label class="form-label small mb-1" for="terminZeitraum"><?= t('Zeitraum') ?></label>
                            <select class="form-select form-select-sm" id="terminZeitraum" data-filter-zeitraum>
                                <option value=""><?= t('Alle') ?></option>
                                <option value="kommend"><?= t('Kommende (ab heute)') ?></option>
                                <option value="vergangen"><?= t('Vergangene') ?></option>
                            </select>
                        </div>
                        <div class="col-sm-4 col-md-4">
                            <label class="form-label small mb-1" for="terminStatus"><?= t('Status') ?></label>
                            <select class="form-select form-select-sm" id="terminStatus" data-filter-status>
                                <option value=""><?= t('Alle') ?></option>
                                <option value="live"><?= t('Veröffentlicht') ?></option>
                                <option value="entwurf"><?= t('Nur Entwürfe') ?></option>
                            </select>
                        </div>
                        <div class="col-sm-12 col-md-4">
                            <label class="form-label small mb-1" for="terminSort"><?= t('Sortierung') ?></label>
                            <select class="form-select form-select-sm" id="terminSort" data-sort>
                                <option value="datum_desc" selected><?= t('Neueste zuerst') ?></option>
                                <option value="datum_asc"><?= t('Älteste zuerst') ?></option>
                                <option value="titel_asc"><?= t('Titel: A–Z') ?></option>
                                <option value="titel_desc"><?= t('Titel: Z–A') ?></option>
                                <option value="kategorie_asc"><?= t('Kategorie: A–Z') ?></option>
                            </select>
                        </div>
                    </div>
                </div>

                <table class="table table-striped table-sm align-middle" data-termin-tabelle>
                    <thead>
                    <tr>
                        <th><?= t('Wann') ?></th>
                        <th><?= t('Was') ?></th>
                        <th><?= t('Kategorie') ?></th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody data-termin-liste>
                    <?php
                    $heute = date('Y-m-d');
                    foreach ($termine as $t) {
                        $s = \EinfachBdP\Kalender\Kategorien::eine($t['stufe']);
                        $beginnTag = substr($t['beginn'], 0, 10);
                        $endeTag = substr($t['ende'], 0, 10);
                        $mehrtaegig = $beginnTag !== $endeTag;
                        $sucheText = mb_strtolower(trim($t['titel'] . ' ' . ($t['ort'] ?? '') . ' ' . ($t['beschreibung'] ?? '')));
                        ?>
                        <tr data-termin-zeile
                            data-beginn="<?= h($t['beginn']) ?>"
                            data-ende="<?= h($endeTag) ?>"
                            data-jahr="<?= h(substr($beginnTag, 0, 4)) ?>"
                            data-titel="<?= h(mb_strtolower($t['titel'])) ?>"
                            data-kategorie="<?= h($t['stufe']) ?>"
                            data-kategorie-name="<?= h(mb_strtolower($s['name'])) ?>"
                            data-entwurf="<?= !empty($t['entwurf']) ? '1' : '0' ?>"
                            data-suche="<?= h($sucheText) ?>">
                            <td style="white-space:nowrap">
                                <?= h($kurz($t['beginn'])) ?>
                                <?php if ($mehrtaegig) { ?>
                                    <br><span class="text-muted small">bis <?= h($kurz($t['ende'])) ?></span>
                                <?php } elseif (empty($t['ganztaegig'])) { ?>
                                    <br><span class="text-muted small"><?= h(substr($t['beginn'], 11, 5)) ?> Uhr</span>
                                <?php } ?>
                            </td>
                            <td>
                                <?= h($t['titel']) ?>
                                <?php if (!empty($t['entwurf'])) { ?>
                                    <span class="badge bg-warning text-dark ms-1"><?= t('Entwurf') ?></span>
                                <?php } ?>
                            </td>
                            <td>
                                <span style="display:inline-block;width:10px;height:10px;border-radius:2px;background:<?= h($s['farbe']) ?>"></span>
                                <?= h($s['kurz']) ?>
                            </td>
                            <td style="white-space:nowrap">
                                <a class="btn btn-sm btn-outline-secondary"
                                   href="<?= (string) Url::to('/dashboard/einfach_bdp/termine', 'bearbeiten', (int) $t['terminID']) ?>">
                                    <?= t('Ändern') ?>
                                </a>
                                <a class="btn btn-sm btn-outline-danger"
                                   href="<?= (string) Url::to('/dashboard/einfach_bdp/termine', 'loeschen', (int) $t['terminID'], $token->generate('bdp_termin_loeschen')) ?>"
                                   onclick="return confirm('<?= t('Diesen Termin wirklich löschen?') ?>')">
                                    <?= t('Löschen') ?>
                                </a>
                            </td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
                <p class="text-muted small" data-termin-leer hidden>
                    <?= t('Keine Termine entsprechen den gewählten Filtern.') ?>
                </p>
            <?php } ?>

            <h5 class="mt-4"><?= t('Ferien und Feiertage') ?> <span class="badge bg-secondary"><?= count($frei) ?></span></h5>
            <?php if (count($frei) === 0) { ?>
                <p class="text-muted"><?= t('Noch nichts eingetragen.') ?></p>
            <?php } else { ?>
                <ul class="list-unstyled small">
                    <?php foreach ($frei as $f) { ?>
                        <li>
                            <strong><?= h($f['titel']) ?></strong>
                            <?= h($kurz($f['beginn'])) ?><?= $f['beginn'] !== $f['ende'] ? ' – ' . h($kurz($f['ende'])) : '' ?>
                            <span class="text-muted">(<?= h($f['art']) ?>)</span>
                        </li>
                    <?php } ?>
                </ul>
            <?php } ?>
        </div>
    </div>
</div>

<script>
    // Die Uhrzeitfelder verschwinden, solange „Ganztägig“ steht.
    (function () {
        var schalter = document.querySelector('[data-ganztaegig]');
        if (!schalter) { return; }
        var felder = document.querySelectorAll('[data-zeitfeld]');
        schalter.addEventListener('change', function () {
            felder.forEach(function (f) { f.hidden = schalter.checked; });
        });
    })();

    // Filtern und Sortieren der Terminliste im Dashboard.
    (function () {
        var liste = document.querySelector('[data-termin-liste]');
        if (!liste) { return; }

        var zeilen = Array.prototype.slice.call(liste.querySelectorAll('[data-termin-zeile]'));
        var suche = document.querySelector('[data-filter-suche]');
        var kategorie = document.querySelector('[data-filter-kategorie]');
        var jahr = document.querySelector('[data-filter-jahr]');
        var zeitraum = document.querySelector('[data-filter-zeitraum]');
        var status = document.querySelector('[data-filter-status]');
        var sort = document.querySelector('[data-sort]');
        var zaehler = document.querySelector('[data-termin-zaehler]');
        var leer = document.querySelector('[data-termin-leer]');
        var reset = document.querySelector('[data-termin-reset]');
        var heute = <?= json_encode($heute ?? date('Y-m-d')) ?>;

        function anwenden() {
            var q = suche ? suche.value.trim().toLowerCase() : '';
            var kat = kategorie ? kategorie.value : '';
            var j = jahr ? jahr.value : '';
            var z = zeitraum ? zeitraum.value : '';
            var st = status ? status.value : '';
            var s = sort ? sort.value : 'datum_desc';

            var sortiert = zeilen.slice().sort(function (a, b) {
                if (s === 'datum_asc') {
                    return a.dataset.beginn.localeCompare(b.dataset.beginn)
                        || a.dataset.titel.localeCompare(b.dataset.titel, 'de');
                }
                if (s === 'titel_asc') {
                    return a.dataset.titel.localeCompare(b.dataset.titel, 'de');
                }
                if (s === 'titel_desc') {
                    return b.dataset.titel.localeCompare(a.dataset.titel, 'de');
                }
                if (s === 'kategorie_asc') {
                    return a.dataset.kategorieName.localeCompare(b.dataset.kategorieName, 'de')
                        || b.dataset.beginn.localeCompare(a.dataset.beginn);
                }
                return b.dataset.beginn.localeCompare(a.dataset.beginn)
                    || a.dataset.titel.localeCompare(b.dataset.titel, 'de');
            });

            var sichtbar = 0;
            sortiert.forEach(function (tr) {
                var passt = true;
                if (q && tr.dataset.suche.indexOf(q) === -1) { passt = false; }
                if (passt && kat && tr.dataset.kategorie !== kat) { passt = false; }
                if (passt && j && tr.dataset.jahr !== j) { passt = false; }
                if (passt && z === 'kommend' && tr.dataset.ende < heute) { passt = false; }
                if (passt && z === 'vergangen' && tr.dataset.ende >= heute) { passt = false; }
                if (passt && st === 'live' && tr.dataset.entwurf === '1') { passt = false; }
                if (passt && st === 'entwurf' && tr.dataset.entwurf !== '1') { passt = false; }

                tr.hidden = !passt;
                if (passt) { sichtbar++; }
                liste.appendChild(tr);
            });

            var aktiv = Boolean(q || kat || j || z || st || s !== 'datum_desc');
            if (zaehler) {
                zaehler.textContent = aktiv && sichtbar !== zeilen.length
                    ? sichtbar + ' / ' + zeilen.length
                    : String(sichtbar);
            }
            if (leer) { leer.hidden = sichtbar > 0; }
            if (reset) { reset.hidden = !aktiv; }
        }

        [suche, kategorie, jahr, zeitraum, status, sort].forEach(function (el) {
            if (!el) { return; }
            el.addEventListener(el === suche ? 'input' : 'change', anwenden);
        });

        if (reset) {
            reset.addEventListener('click', function () {
                if (suche) { suche.value = ''; }
                if (kategorie) { kategorie.value = ''; }
                if (jahr) { jahr.value = ''; }
                if (zeitraum) { zeitraum.value = ''; }
                if (status) { status.value = ''; }
                if (sort) { sort.value = 'datum_desc'; }
                anwenden();
            });
        }
    })();
</script>
