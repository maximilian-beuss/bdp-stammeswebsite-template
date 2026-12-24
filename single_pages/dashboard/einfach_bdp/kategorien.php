<?php
defined('C5_EXECUTE') or die('Access Denied.');

use Concrete\Core\Support\Facade\Application;
use Concrete\Core\Support\Facade\Url;
use EinfachBdP\Kalender\Feeds;

$app = Application::getFacadeApplication();
$token = $app->make('token');

/**
 * @var array      $kategorien
 * @var array      $terminZahlen
 * @var array      $feeds
 * @var string     $standardIcsUrl
 * @var array|null $bearbeitenKat
 * @var array|null $bearbeitenFeed
 */

$katId = is_array($bearbeitenKat) ? (int) ($bearbeitenKat['kategorieID'] ?? 0) : 0;
$katName = is_array($bearbeitenKat) ? (string) ($bearbeitenKat['name'] ?? '') : '';
$katKurz = is_array($bearbeitenKat) ? (string) ($bearbeitenKat['kurz'] ?? '') : '';
$katHandle = is_array($bearbeitenKat) ? (string) ($bearbeitenKat['handle'] ?? '') : '';
$katFarbe = is_array($bearbeitenKat) && !empty($bearbeitenKat['farbe']) ? (string) $bearbeitenKat['farbe'] : '#0E4278';
$katKontrast = is_array($bearbeitenKat) && !empty($bearbeitenKat['kontrast']) ? (string) $bearbeitenKat['kontrast'] : '#FFFFFF';
$katKontrastAuto = !is_array($bearbeitenKat) || !empty($bearbeitenKat['kontrastAuto']);
$katSort = is_array($bearbeitenKat) ? (string) ($bearbeitenKat['sortierung'] ?? '') : '';
$katStdIcs = is_array($bearbeitenKat) ? !empty($bearbeitenKat['standardIcs']) : true;

$feedId = is_array($bearbeitenFeed) ? (int) ($bearbeitenFeed['feedID'] ?? 0) : 0;
$feedTitel = is_array($bearbeitenFeed) ? (string) ($bearbeitenFeed['titel'] ?? '') : '';
$feedSlug = is_array($bearbeitenFeed) ? (string) ($bearbeitenFeed['slug'] ?? '') : '';
$feedKatListe = is_array($bearbeitenFeed)
    ? array_values(array_filter(array_map('trim', explode(',', (string) ($bearbeitenFeed['kategorien'] ?? '')))))
    : [];
$feedGeschuetzt = is_array($bearbeitenFeed) && ((string) ($bearbeitenFeed['geheimToken'] ?? '')) !== '';
$feedEntwuerfe = is_array($bearbeitenFeed) ? !empty($bearbeitenFeed['mitEntwuerfen']) : false;
$feedAktiv = is_array($bearbeitenFeed) ? !empty($bearbeitenFeed['aktiv']) : true;

$presets = [
    'BdP-Gelb' => '#FFD208',
    'BdP-Blau' => '#0E4278',
    'BdP-Rot' => '#971B2F',
    'Waldgrün' => '#006C55',
    'Violett' => '#5B21B6',
    'Schiefer' => '#334155',
];
?>

<div class="ccm-dashboard-content-full">
    <?php \Concrete\Core\View\View::element('dashboard_navigation', ['aktiv' => 'kategorien'], 'einfach_bdp'); ?>

    <?php /* ================= KATEGORIEN ================= */ ?>
    <div class="row g-4 mb-5">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title h5"><?= $katId > 0 ? t('Kategorie ändern') : t('Neue Kategorie') ?></h4>
                    <form method="post" action="<?= (string) Url::to('/dashboard/einfach_bdp/kategorien', 'kategorie_sichern') ?>">
                        <?= $token->output('bdp_kategorie_sichern') ?>
                        <input type="hidden" name="kategorieID" value="<?= $katId ?>">

                        <div class="mb-3">
                            <label class="form-label" for="kat-name"><?= t('Name') ?></label>
                            <input type="text" class="form-control" id="kat-name" name="name" maxlength="120" value="<?= h($katName) ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="kat-kurz"><?= t('Kurzbezeichnung') ?></label>
                            <input type="text" class="form-control" id="kat-kurz" name="kurz" maxlength="48" value="<?= h($katKurz) ?>" placeholder="<?= t('optional, sonst wie Name') ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="kat-handle"><?= t('Kürzel (Handle)') ?></label>
                            <input type="text" class="form-control" id="kat-handle" name="handle" maxlength="48" value="<?= h($katHandle) ?>"
                                   <?= $katId > 0 ? 'readonly' : '' ?> placeholder="<?= t('wird automatisch erzeugt') ?>">
                            <div class="form-text">
                                <?= $katId > 0
                                    ? t('Bleibt stabil, damit Termine, Blockfilter und CalDAV-Adressen erhalten bleiben.')
                                    : t('Dient als stabiler Schlüssel in URLs und CalDAV.') ?>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="kat-farbe-text"><?= t('Farbe') ?></label>
                            <div class="input-group">
                                <input type="color" class="form-control form-control-color" id="kat-farbe-picker" value="<?= h($katFarbe) ?>" aria-label="<?= t('Farbauswahl') ?>">
                                <input type="text" class="form-control" id="kat-farbe-text" name="farbe" maxlength="7" value="<?= h($katFarbe) ?>" pattern="^#[0-9A-Fa-f]{6}$" required>
                            </div>
                            <div class="d-flex flex-wrap gap-1 mt-2">
                                <?php foreach ($presets as $pName => $pHex) { ?>
                                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" data-farbe-preset="<?= h($pHex) ?>">
                                        <span style="display:inline-block;width:10px;height:10px;border-radius:2px;background:<?= h($pHex) ?>;margin-right:4px;vertical-align:middle"></span><?= h($pName) ?>
                                    </button>
                                <?php } ?>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="form-check mb-1">
                                <input type="checkbox" class="form-check-input" id="kat-kontrast-auto" name="kontrastAuto" value="1" <?= $katKontrastAuto ? 'checked' : '' ?>>
                                <label class="form-check-label" for="kat-kontrast-auto"><?= t('Kontrastfarbe automatisch (WCAG)') ?></label>
                            </div>
                            <input type="text" class="form-control form-control-sm" id="kat-kontrast" name="kontrast" maxlength="7" value="<?= h($katKontrast) ?>"
                                   placeholder="#FFFFFF" <?= $katKontrastAuto ? 'disabled' : '' ?>>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="kat-sort"><?= t('Sortierung') ?></label>
                            <input type="number" class="form-control" id="kat-sort" name="sortierung" value="<?= h($katSort) ?>" placeholder="<?= t('automatisch') ?>">
                        </div>

                        <div class="form-check mb-3">
                            <input type="checkbox" class="form-check-input" id="kat-std-ics" name="standardIcs" value="1" <?= $katStdIcs ? 'checked' : '' ?>>
                            <label class="form-check-label" for="kat-std-ics">
                                <?= t('Im Standard-ICS-Abo (/kalender/termine.ics) sichtbar') ?>
                            </label>
                        </div>

                        <button type="submit" class="btn btn-primary"><?= $katId > 0 ? t('Änderung speichern') : t('Kategorie anlegen') ?></button>
                        <?php if ($katId > 0) { ?>
                            <a class="btn btn-secondary" href="<?= (string) Url::to('/dashboard/einfach_bdp/kategorien') ?>"><?= t('Abbrechen') ?></a>
                        <?php } ?>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <h4 class="h5 mb-3"><?= t('Vorhandene Kategorien') ?> <span class="badge bg-secondary"><?= count($kategorien) ?></span></h4>

            <form method="post" action="<?= (string) Url::to('/dashboard/einfach_bdp/kategorien', 'standard_ics') ?>">
                <?= $token->output('bdp_standard_ics') ?>
                <table class="table table-striped table-sm align-middle">
                    <thead>
                    <tr>
                        <th><?= t('Kategorie') ?></th>
                        <th><?= t('Kürzel') ?></th>
                        <th><?= t('Termine') ?></th>
                        <th><?= t('Standard-ICS') ?></th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($kategorien as $handle => $k) {
                        $zahl = (int) ($terminZahlen[$handle] ?? 0);
                        ?>
                        <tr>
                            <td>
                                <span class="badge" style="background:<?= h($k['farbe']) ?>;color:<?= h($k['kontrast']) ?>">
                                    <?= h($k['name']) ?>
                                </span>
                                <?php if ($k['kurz'] !== $k['name']) { ?>
                                    <span class="text-muted small ms-1">(<?= h($k['kurz']) ?>)</span>
                                <?php } ?>
                            </td>
                            <td><code><?= h($handle) ?></code></td>
                            <td><?= $zahl ?></td>
                            <td>
                                <input type="checkbox" class="form-check-input" name="standardIcsHandles[]"
                                       value="<?= h($handle) ?>"
                                       aria-label="<?= h($k['name']) ?> im Standard-ICS-Abo"
                                       <?= !empty($k['standardIcs']) ? 'checked' : '' ?>>
                            </td>
                            <td class="text-end" style="white-space:nowrap">
                                <a class="btn btn-sm btn-outline-secondary"
                                   href="<?= (string) Url::to('/dashboard/einfach_bdp/kategorien', 'kategorie_bearbeiten', (int) $k['kategorieID']) ?>">
                                    <?= t('Ändern') ?>
                                </a>
                            </td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
                <div class="d-flex flex-wrap align-items-center gap-3 mb-4">
                    <button type="submit" class="btn btn-sm btn-primary"><?= t('Standard-ICS-Auswahl speichern') ?></button>
                    <span class="small text-muted">
                        <?= t('Gilt für:') ?> <code><?= h($standardIcsUrl) ?></code>
                        <button type="button" class="btn btn-sm btn-link p-0 ms-1" data-copy="<?= h($standardIcsUrl) ?>"><?= t('Kopieren') ?></button>
                    </span>
                </div>
            </form>

            <?php if (count($kategorien) > 1) { ?>
                <details class="border rounded p-3 bg-light">
                    <summary class="fw-bold small"><?= t('Kategorie löschen & Termine neu zuordnen') ?></summary>
                    <form method="post" class="row g-2 align-items-end mt-2"
                          action="<?= (string) Url::to('/dashboard/einfach_bdp/kategorien', 'kategorie_loeschen') ?>"
                          onsubmit="return confirm('<?= t('Ausgewählte Kategorie wirklich löschen? Alle zugehörigen Termine werden in die Ersatzkategorie verschoben.') ?>')">
                        <?= $token->output('bdp_kategorie_loeschen') ?>
                        <div class="col-md-5">
                            <label class="form-label small" for="del-kat"><?= t('Zu löschende Kategorie') ?></label>
                            <select class="form-select form-select-sm" id="del-kat" name="kategorieID">
                                <?php foreach ($kategorien as $k) { ?>
                                    <option value="<?= (int) $k['kategorieID'] ?>">
                                        <?= h($k['name']) ?> (<?= (int) ($terminZahlen[$k['handle']] ?? 0) ?>)
                                    </option>
                                <?php } ?>
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small" for="ersatz-kat"><?= t('Termine verschieben nach') ?></label>
                            <select class="form-select form-select-sm" id="ersatz-kat" name="ersatzHandle">
                                <?php foreach ($kategorien as $handle => $k) { ?>
                                    <option value="<?= h($handle) ?>"<?= $handle === 'alle' ? ' selected' : '' ?>>
                                        <?= h($k['name']) ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-sm btn-outline-danger w-100"><?= t('Löschen') ?></button>
                        </div>
                    </form>
                </details>
            <?php } ?>

            <p class="small text-muted mt-3 mb-0">
                <?= t('Hinweis: Welche Kategorien auf der Website öffentlich angezeigt werden, entscheidest du je Kalenderblock in den Block-Einstellungen.') ?>
            </p>
        </div>
    </div>

    <hr class="my-4">

    <?php /* ================= ZUSÄTZLICHE ICS-ABOS ================= */ ?>
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title h5"><?= $feedId > 0 ? t('Kalender-Abo ändern') : t('Neues ICS-Abo anlegen') ?></h4>
                    <form method="post" action="<?= (string) Url::to('/dashboard/einfach_bdp/kategorien', 'feed_sichern') ?>">
                        <?= $token->output('bdp_feed_sichern') ?>
                        <input type="hidden" name="feedID" value="<?= $feedId ?>">

                        <div class="mb-3">
                            <label class="form-label" for="feed-titel"><?= t('Kalendername (in der App)') ?></label>
                            <input type="text" class="form-control" id="feed-titel" name="feedTitel" maxlength="120" value="<?= h($feedTitel) ?>" placeholder="<?= t('z. B. Stammeskalender – Wölflinge') ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="feed-slug"><?= t('URL-Kürzel') ?></label>
                            <input type="text" class="form-control" id="feed-slug" name="feedSlug" maxlength="64" value="<?= h($feedSlug) ?>" placeholder="<?= t('wird automatisch erzeugt') ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold"><?= t('Enthaltene Kategorien') ?></label>
                            <?php foreach ($kategorien as $handle => $k) { ?>
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input" id="fkat-<?= h($handle) ?>"
                                           name="feedKategorien[]" value="<?= h($handle) ?>"
                                           <?= in_array($handle, $feedKatListe, true) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="fkat-<?= h($handle) ?>">
                                        <span style="display:inline-block;width:10px;height:10px;border-radius:2px;background:<?= h($k['farbe']) ?>;margin-right:4px"></span>
                                        <?= h($k['name']) ?>
                                    </label>
                                </div>
                            <?php } ?>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold"><?= t('Sichtbarkeit') ?></label>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="feedSichtbarkeit" id="fs-pub" value="oeffentlich" <?= !$feedGeschuetzt ? 'checked' : '' ?>>
                                <label class="form-check-label" for="fs-pub"><?= t('Öffentlicher Link') ?></label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="feedSichtbarkeit" id="fs-tok" value="token" <?= $feedGeschuetzt ? 'checked' : '' ?>>
                                <label class="form-check-label" for="fs-tok"><?= t('Geheimer Token-Link (für interne Kategorien)') ?></label>
                            </div>
                        </div>

                        <div class="form-check mb-2" id="feed-entwurf-wrap" <?= !$feedGeschuetzt ? 'hidden' : '' ?>>
                            <input type="checkbox" class="form-check-input" id="feed-entwuerfe" name="feedMitEntwuerfen" value="1" <?= $feedEntwuerfe ? 'checked' : '' ?>>
                            <label class="form-check-label" for="feed-entwuerfe"><?= t('Entwürfe aus der Jahresplanung einschließen') ?></label>
                        </div>

                        <div class="form-check mb-3">
                            <input type="checkbox" class="form-check-input" id="feed-aktiv" name="feedAktiv" value="1" <?= $feedAktiv ? 'checked' : '' ?>>
                            <label class="form-check-label" for="feed-aktiv"><?= t('Aktiv') ?></label>
                        </div>

                        <button type="submit" class="btn btn-primary"><?= $feedId > 0 ? t('Änderung speichern') : t('Abo anlegen') ?></button>
                        <?php if ($feedId > 0) { ?>
                            <a class="btn btn-secondary" href="<?= (string) Url::to('/dashboard/einfach_bdp/kategorien') ?>"><?= t('Abbrechen') ?></a>
                        <?php } ?>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <h4 class="h5 mb-3"><?= t('Eigene ICS-Abos') ?> <span class="badge bg-secondary"><?= count($feeds) ?></span></h4>
            <?php if (count($feeds) === 0) { ?>
                <p class="text-muted"><?= t('Noch keine zusätzlichen ICS-Abos angelegt.') ?></p>
            <?php } else { ?>
                <table class="table table-striped table-sm align-middle">
                    <thead>
                    <tr>
                        <th><?= t('Titel & Link') ?></th>
                        <th><?= t('Kategorien') ?></th>
                        <th><?= t('Typ') ?></th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($feeds as $f) {
                        $url = Feeds::url($f);
                        $istTok = ((string) $f['geheimToken']) !== '';
                        $katNamen = [];
                        foreach (Feeds::kategorienListe($f) as $kh) {
                            if (isset($kategorien[$kh])) {
                                $katNamen[] = $kategorien[$kh]['kurz'];
                            }
                        }
                        ?>
                        <tr class="<?= empty($f['aktiv']) ? 'opacity-50' : '' ?>">
                            <td>
                                <strong><?= h($f['titel']) ?></strong>
                                <?php if (empty($f['aktiv'])) { ?>
                                    <span class="badge bg-secondary ms-1"><?= t('inaktiv') ?></span>
                                <?php } ?>
                                <div class="small mt-1">
                                    <code style="word-break:break-all"><?= h($url) ?></code>
                                    <button type="button" class="btn btn-sm btn-link p-0 ms-1" data-copy="<?= h($url) ?>"><?= t('Kopieren') ?></button>
                                </div>
                            </td>
                            <td class="small"><?= count($katNamen) > 0 ? h(implode(', ', $katNamen)) : '<span class="text-muted">' . t('keine') . '</span>' ?></td>
                            <td>
                                <?php if ($istTok) { ?>
                                    <span class="badge bg-dark"><?= t('Token') ?></span>
                                    <?php if (!empty($f['mitEntwuerfen'])) { ?>
                                        <span class="badge bg-warning text-dark"><?= t('inkl. Entwürfe') ?></span>
                                    <?php } ?>
                                <?php } else { ?>
                                    <span class="badge bg-success"><?= t('Öffentlich') ?></span>
                                <?php } ?>
                            </td>
                            <td class="text-end" style="white-space:nowrap">
                                <?php if ($istTok) { ?>
                                    <a class="btn btn-sm btn-outline-warning"
                                       href="<?= (string) Url::to('/dashboard/einfach_bdp/kategorien', 'feed_token', (int) $f['feedID'], $token->generate('bdp_feed_token')) ?>"
                                       onclick="return confirm('<?= t('Neuen Token erzeugen? Der alte Link funktioniert danach nicht mehr.') ?>')">
                                        <?= t('Token neu') ?>
                                    </a>
                                <?php } ?>
                                <a class="btn btn-sm btn-outline-secondary"
                                   href="<?= (string) Url::to('/dashboard/einfach_bdp/kategorien', 'feed_bearbeiten', (int) $f['feedID']) ?>">
                                    <?= t('Ändern') ?>
                                </a>
                                <a class="btn btn-sm btn-outline-danger"
                                   href="<?= (string) Url::to('/dashboard/einfach_bdp/kategorien', 'feed_loeschen', (int) $f['feedID'], $token->generate('bdp_feed_loeschen')) ?>"
                                   onclick="return confirm('<?= t('Dieses Kalender-Abo wirklich löschen?') ?>')">
                                    <?= t('Löschen') ?>
                                </a>
                            </td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            <?php } ?>
        </div>
    </div>
</div>

<script>
    (function () {
        var picker = document.getElementById('kat-farbe-picker');
        var textFeld = document.getElementById('kat-farbe-text');
        if (picker && textFeld) {
            picker.addEventListener('input', function () { textFeld.value = picker.value.toUpperCase(); });
            textFeld.addEventListener('input', function () {
                if (/^#[0-9A-Fa-f]{6}$/.test(textFeld.value)) { picker.value = textFeld.value; }
            });
            document.querySelectorAll('[data-farbe-preset]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var hex = btn.getAttribute('data-farbe-preset');
                    textFeld.value = hex;
                    picker.value = hex;
                });
            });
        }

        var auto = document.getElementById('kat-kontrast-auto');
        var kFeld = document.getElementById('kat-kontrast');
        if (auto && kFeld) {
            auto.addEventListener('change', function () { kFeld.disabled = auto.checked; });
        }

        var pub = document.getElementById('fs-pub');
        var tok = document.getElementById('fs-tok');
        var wrap = document.getElementById('feed-entwurf-wrap');
        function syncFeedWrap() { if (wrap && tok) { wrap.hidden = !tok.checked; } }
        if (pub) { pub.addEventListener('change', syncFeedWrap); }
        if (tok) { tok.addEventListener('change', syncFeedWrap); }

        document.querySelectorAll('[data-copy]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var val = btn.getAttribute('data-copy');
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(val).then(function () {
                        var orig = btn.textContent;
                        btn.textContent = 'Kopiert!';
                        setTimeout(function () { btn.textContent = orig; }, 1500);
                    });
                } else {
                    window.prompt('Adresse kopieren:', val);
                }
            });
        });
    })();
</script>
