<?php
defined('C5_EXECUTE') or die('Access Denied.');

use Concrete\Core\Support\Facade\Application;
use Concrete\Core\Support\Facade\Url;

$app = Application::getFacadeApplication();
$token = $app->make('token');

/**
 * @var array      $zugaenge
 * @var array      $kategorien
 * @var string     $caldavUrl
 * @var array|null $bearbeiten
 * @var array|null $neuesPasswort
 * @var array|null $diagnose
 */

$zId = is_array($bearbeiten) ? (int) ($bearbeiten['zugangID'] ?? 0) : 0;
$zBez = is_array($bearbeiten) ? (string) ($bearbeiten['bezeichnung'] ?? '') : '';
$zUser = is_array($bearbeiten) ? (string) ($bearbeiten['benutzer'] ?? '') : '';
$zModus = is_array($bearbeiten) ? (string) ($bearbeiten['modus'] ?? 'schreiben') : 'schreiben';
$zKatRoh = is_array($bearbeiten) ? trim((string) ($bearbeiten['kategorien'] ?? '*')) : '*';
$zAlleKat = $zKatRoh === '*';
$zKatListe = (!$zAlleKat && $zKatRoh !== '') ? array_map('trim', explode(',', $zKatRoh)) : [];
$zEntwuerfe = is_array($bearbeiten) ? !empty($bearbeiten['mitEntwuerfen']) : false;
$zAktiv = is_array($bearbeiten) ? !empty($bearbeiten['aktiv']) : true;
?>

<div class="ccm-dashboard-content-full">
    <?php \Concrete\Core\View\View::element('dashboard_navigation', ['aktiv' => 'caldav'], 'einfach_bdp'); ?>

    <?php if (is_array($neuesPasswort)) { ?>
        <div class="alert alert-warning border-2">
            <h5 class="alert-heading"><?= t('Einmaliges App-Passwort für „%s“', h($neuesPasswort['benutzer'])) ?></h5>
            <p class="mb-2"><?= t('Dieses Passwort wird nur ein einziges Mal angezeigt und in der Datenbank ausschließlich als Hash gespeichert.') ?></p>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <code class="fs-5 bg-white px-3 py-1 border rounded"><?= h($neuesPasswort['passwort']) ?></code>
                <button type="button" class="btn btn-sm btn-outline-dark" data-copy="<?= h($neuesPasswort['passwort']) ?>"><?= t('Passwort kopieren') ?></button>
            </div>
        </div>
    <?php } ?>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title h5"><?= $zId > 0 ? t('Zugang bearbeiten') : t('Neuer CalDAV-Zugang') ?></h4>
                    <form method="post" action="<?= (string) Url::to('/dashboard/einfach_bdp/caldav', 'sichern') ?>">
                        <?= $token->output('bdp_caldav_sichern') ?>
                        <input type="hidden" name="zugangID" value="<?= $zId ?>">

                        <div class="mb-3">
                            <label class="form-label" for="cd-bez"><?= t('Bezeichnung') ?></label>
                            <input type="text" class="form-control" id="cd-bez" name="bezeichnung" maxlength="120" value="<?= h($zBez) ?>" placeholder="<?= t('z. B. StaFü – iPhone & Mac') ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="cd-user"><?= t('Benutzername') ?></label>
                            <input type="text" class="form-control" id="cd-user" name="benutzer" maxlength="64" value="<?= h($zUser) ?>"
                                   <?= $zId > 0 ? 'readonly' : '' ?> placeholder="<?= t('wird automatisch erzeugt') ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="cd-modus"><?= t('Berechtigung') ?></label>
                            <select class="form-select" id="cd-modus" name="modus">
                                <option value="schreiben"<?= $zModus === 'schreiben' ? ' selected' : '' ?>><?= t('Lesen & Schreiben (Termine anlegen/ändern/löschen)') ?></option>
                                <option value="nur_lesen"<?= $zModus === 'nur_lesen' ? ' selected' : '' ?>><?= t('Nur Lesen') ?></option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <div class="form-check mb-2">
                                <input type="checkbox" class="form-check-input" id="cd-alle-kat" name="alleKategorien" value="1" <?= $zAlleKat ? 'checked' : '' ?>>
                                <label class="form-check-label fw-bold" for="cd-alle-kat"><?= t('Alle Kategorien (auch künftige)') ?></label>
                            </div>
                            <div id="cd-kat-liste" <?= $zAlleKat ? 'hidden' : '' ?>>
                                <?php foreach ($kategorien as $handle => $k) { ?>
                                    <div class="form-check">
                                        <input type="checkbox" class="form-check-input" id="cdkat-<?= h($handle) ?>"
                                               name="kategorien[]" value="<?= h($handle) ?>"
                                               <?= in_array($handle, $zKatListe, true) ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="cdkat-<?= h($handle) ?>">
                                            <span style="display:inline-block;width:10px;height:10px;border-radius:2px;background:<?= h($k['farbe']) ?>;margin-right:4px"></span>
                                            <?= h($k['name']) ?>
                                        </label>
                                    </div>
                                <?php } ?>
                            </div>
                        </div>

                        <div class="form-check mb-2">
                            <input type="checkbox" class="form-check-input" id="cd-entwuerfe" name="mitEntwuerfen" value="1" <?= $zEntwuerfe ? 'checked' : '' ?>>
                            <label class="form-check-label" for="cd-entwuerfe"><?= t('Entwürfe aus der Jahresplanung anzeigen (als vorläufig)') ?></label>
                        </div>

                        <div class="form-check mb-3">
                            <input type="checkbox" class="form-check-input" id="cd-aktiv" name="aktiv" value="1" <?= $zAktiv ? 'checked' : '' ?>>
                            <label class="form-check-label" for="cd-aktiv"><?= t('Aktiv') ?></label>
                        </div>

                        <button type="submit" class="btn btn-primary"><?= $zId > 0 ? t('Speichern') : t('Zugang & Passwort erzeugen') ?></button>
                        <?php if ($zId > 0) { ?>
                            <a class="btn btn-secondary" href="<?= (string) Url::to('/dashboard/einfach_bdp/caldav') ?>"><?= t('Abbrechen') ?></a>
                        <?php } ?>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <h4 class="h5 mb-3"><?= t('Eingerichtete CalDAV-Zugänge') ?> <span class="badge bg-secondary"><?= count($zugaenge) ?></span></h4>
            <?php if (count($zugaenge) === 0) { ?>
                <p class="text-muted"><?= t('Noch keine CalDAV-Zugänge angelegt.') ?></p>
            <?php } else { ?>
                <table class="table table-striped table-sm align-middle">
                    <thead>
                    <tr>
                        <th><?= t('Bezeichnung') ?></th>
                        <th><?= t('Modus') ?></th>
                        <th><?= t('Kategorien') ?></th>
                        <th><?= t('Zuletzt genutzt') ?></th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($zugaenge as $z) {
                        $katText = trim((string) $z['kategorien']) === '*'
                            ? t('Alle')
                            : (trim((string) $z['kategorien']) !== '' ? h($z['kategorien']) : t('keine'));
                        ?>
                        <tr class="<?= empty($z['aktiv']) ? 'opacity-50' : '' ?>">
                            <td>
                                <strong><?= h($z['bezeichnung']) ?></strong>
                                <?php if (empty($z['aktiv'])) { ?>
                                    <span class="badge bg-secondary ms-1"><?= t('gesperrt') ?></span>
                                <?php } ?>
                                <div class="small"><code><?= h($z['benutzer']) ?></code></div>
                            </td>
                            <td>
                                <?php if ($z['modus'] === 'schreiben') { ?>
                                    <span class="badge bg-primary"><?= t('Schreiben') ?></span>
                                <?php } else { ?>
                                    <span class="badge bg-info text-dark"><?= t('Nur Lesen') ?></span>
                                <?php } ?>
                            </td>
                            <td class="small"><?= $katText ?></td>
                            <td class="small"><?= !empty($z['zuletztGenutzt']) ? h(date('d.m.Y H:i', strtotime($z['zuletztGenutzt']))) : '—' ?></td>
                            <td class="text-end" style="white-space:nowrap">
                                <a class="btn btn-sm btn-outline-warning"
                                   href="<?= (string) Url::to('/dashboard/einfach_bdp/caldav', 'passwort_neu', (int) $z['zugangID'], $token->generate('bdp_caldav_pw')) ?>"
                                   onclick="return confirm('<?= t('Neues App-Passwort erzeugen? Das alte Passwort funktioniert danach nicht mehr.') ?>')">
                                    <?= t('Passwort neu') ?>
                                </a>
                                <a class="btn btn-sm btn-outline-secondary"
                                   href="<?= (string) Url::to('/dashboard/einfach_bdp/caldav', 'umschalten', (int) $z['zugangID'], empty($z['aktiv']) ? 1 : 0, $token->generate('bdp_caldav_toggle')) ?>">
                                    <?= empty($z['aktiv']) ? t('Aktivieren') : t('Sperren') ?>
                                </a>
                                <a class="btn btn-sm btn-outline-secondary"
                                   href="<?= (string) Url::to('/dashboard/einfach_bdp/caldav', 'bearbeiten', (int) $z['zugangID']) ?>">
                                    <?= t('Ändern') ?>
                                </a>
                                <a class="btn btn-sm btn-outline-danger"
                                   href="<?= (string) Url::to('/dashboard/einfach_bdp/caldav', 'loeschen', (int) $z['zugangID'], $token->generate('bdp_caldav_loeschen')) ?>"
                                   onclick="return confirm('<?= t('Diesen CalDAV-Zugang wirklich löschen?') ?>')">
                                    <?= t('Löschen') ?>
                                </a>
                            </td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            <?php } ?>

            <div class="card mt-4">
                <div class="card-body">
                    <h5 class="card-title h6"><?= t('Einrichtung in Kalender-Apps') ?></h5>
                    <p class="small mb-2">
                        <?= t('Serveradresse:') ?> <code><?= h($caldavUrl) ?></code>
                        <button type="button" class="btn btn-sm btn-link p-0 ms-1" data-copy="<?= h($caldavUrl) ?>"><?= t('Kopieren') ?></button>
                    </p>
                    <ul class="small mb-2">
                        <li><strong>Apple Kalender (macOS / iOS):</strong> <?= t('Neuer CalDAV-Account → Manuell → Server, Benutzername und App-Passwort eintragen.') ?></li>
                        <li><strong>Thunderbird:</strong> <?= t('Neuer Kalender → Im Netzwerk → Benutzername & Serveradresse eintragen.') ?></li>
                        <li><strong>Android (DAVx⁵):</strong> <?= t('Mit URL und Benutzername anmelden → Base-URL ist die Serveradresse oben.') ?></li>
                        <li><strong>Outlook Desktop:</strong> <?= t('Über das Plugin „CalDAV Synchronizer“ einbinden.') ?></li>
                        <li><strong>Google Kalender (Web):</strong> <?= t('Unterstützt kein externes CalDAV — bitte die angepassten ICS-Links nutzen.') ?></li>
                    </ul>
                    <p class="small text-muted mb-0">
                        <?= t('Jede freigegebene Kategorie erscheint als eigener farbiger Unterkalender. Ein neuer Termin in der jeweiligen Kategorie wird automatisch mit genau dieser Kategorie gespeichert und erscheint direkt in „Termine“ und „Jahresplanung“.') ?>
                    </p>
                </div>
            </div>

            <div class="card mt-3">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <h5 class="card-title h6 mb-0"><?= t('CalDAV-Serverdiagnose') ?></h5>
                        <form method="post" action="<?= (string) Url::to('/dashboard/einfach_bdp/caldav', 'diagnose') ?>">
                            <?= $token->output('bdp_caldav_diagnose') ?>
                            <button type="submit" class="btn btn-sm btn-outline-primary"><?= t('Jetzt prüfen') ?></button>
                        </form>
                    </div>
                    <?php if (is_array($diagnose)) { ?>
                        <table class="table table-sm mt-3 mb-0 small">
                            <tbody>
                            <?php foreach ($diagnose as $d) { ?>
                                <tr>
                                    <td style="width:2rem"><?= $d['ok'] ? '<span class="badge bg-success">OK</span>' : '<span class="badge bg-warning text-dark">!</span>' ?></td>
                                    <td class="fw-bold"><?= h($d['name']) ?></td>
                                    <td class="text-muted"><?= h($d['detail']) ?></td>
                                </tr>
                            <?php } ?>
                            </tbody>
                        </table>
                    <?php } ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        var alle = document.getElementById('cd-alle-kat');
        var liste = document.getElementById('cd-kat-liste');
        if (alle && liste) {
            alle.addEventListener('change', function () { liste.hidden = alle.checked; });
        }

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
                    window.prompt('Wert kopieren:', val);
                }
            });
        });
    })();
</script>
