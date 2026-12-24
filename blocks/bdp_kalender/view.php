<?php
defined('C5_EXECUTE') or die('Access Denied.');

use EinfachBdP\Kalender\Kategorien;

/**
 * @var array  $termine
 * @var array  $kommend
 * @var array  $stufenKatalog
 * @var array  $gewaehlteStufen
 * @var string $datenUrl
 * @var string $icalUrl
 * @var array  $aboListe
 * @var string $ansicht
 * @var int    $zeigeFrei
 * @var int    $zeigeAbo
 * @var int    $zeigeUmschalter
 * @var int    $sechseckAktiviert
 */

$aboListe = isset($aboListe) && is_array($aboListe) ? $aboListe : [];
$erstesAbo = count($aboListe) > 0 ? $aboListe[0] : null;

$monatsnamen = ['', 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni',
    'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];

/** Termin als lesbarer Zeitraum: „12.–19. Juli 2026“, „3. Mai 2026, 17:15“ */
$spanne = function (array $t) use ($monatsnamen) {
    $a = strtotime($t['beginn']);
    $e = strtotime($t['ende']);
    $ganz = !empty($t['ganztaegig']);

    $gleicherTag = date('Y-m-d', $a) === date('Y-m-d', $e);

    if ($gleicherTag) {
        $text = (int) date('j', $a) . '. ' . $monatsnamen[(int) date('n', $a)] . ' ' . date('Y', $a);

        return $ganz ? $text : $text . ', ' . date('H:i', $a) . '–' . date('H:i', $e) . ' Uhr';
    }

    if (date('Y-n', $a) === date('Y-n', $e)) {
        return (int) date('j', $a) . '.–' . (int) date('j', $e) . '. '
            . $monatsnamen[(int) date('n', $a)] . ' ' . date('Y', $a);
    }

    return (int) date('j', $a) . '. ' . $monatsnamen[(int) date('n', $a)]
        . ($ganz && date('Y', $a) !== date('Y', $e) ? ' ' . date('Y', $a) : '')
        . ' bis ' . (int) date('j', $e) . '. ' . $monatsnamen[(int) date('n', $e)] . ' ' . date('Y', $e);
};
?>
<div class="bdp-kal"
     data-kal
     data-kal-daten="<?= h($datenUrl) ?>"
     data-kal-ansicht="<?= h($ansicht) ?>"
     data-kal-stufen="<?= h(implode(',', $gewaehlteStufen)) ?>"
     data-kal-frei="<?= (int) $zeigeFrei ?>"
     <?php if (!empty($sechseckAktiviert)) { ?>data-kal-sechseck<?php } ?>>

    <div class="bdp-kal__kopf">
        <?php if ($zeigeUmschalter) { ?>
            <div class="bdp-kal__ansichten" role="group" aria-label="Ansicht wählen" data-kal-ansichten hidden>
                <?php
                $ansichten = [
                    'monat' => t('Monat'),
                    'halbjahr' => t('Halbjahr'),
                    'jahr' => t('Jahr'),
                    'liste' => t('Liste'),
                ];
                foreach ($ansichten as $wert => $beschriftung) { ?>
                    <button type="button" class="bdp-kal__ansicht" data-kal-ansicht-zu="<?= h($wert) ?>"
                            aria-pressed="<?= $wert === $ansicht ? 'true' : 'false' ?>">
                        <?= h($beschriftung) ?>
                    </button>
                <?php } ?>
            </div>
        <?php } ?>

        <div class="bdp-kal__steuer" data-kal-steuer hidden>
            <button type="button" class="bdp-kal__blaettern" data-kal-zurueck aria-label="<?= t('Zurück') ?>">
                <span aria-hidden="true"></span>
            </button>
            <strong class="bdp-kal__zeitraum" data-kal-zeitraum aria-live="polite"></strong>
            <button type="button" class="bdp-kal__blaettern" data-kal-vor aria-label="<?= t('Weiter') ?>">
                <span aria-hidden="true"></span>
            </button>
            <button type="button" class="bdp-kal__heute" data-kal-heute><?= t('Heute') ?></button>
        </div>
    </div>

    <?php
    /* Die Legende ist keine Dekoration: ohne sie wäre die Kategorie eines
       Termins nur an der Farbe erkennbar, und Farbe allein darf keine
       Information tragen ✅ WCAG 1.4.1. Deshalb steht die Kategorie
       zusätzlich im Text jedes Termins. */
    ?>
    <ul class="bdp-kal__legende">
        <?php $kannFiltern = count($stufenKatalog) > 1; ?>
        <?php foreach ($stufenKatalog as $handle => $stufe) { ?>
            <li>
                <?php if ($kannFiltern) { ?>
                    <button type="button" class="bdp-kal__legende-knopf"
                            data-kal-filter="<?= h($handle) ?>"
                            aria-pressed="true">
                        <span class="bdp-kal__punkt" style="--stufe:<?= h($stufe['farbe']) ?>" aria-hidden="true"></span>
                        <?= h($stufe['name']) ?>
                    </button>
                <?php } else { ?>
                    <span class="bdp-kal__punkt" style="--stufe:<?= h($stufe['farbe']) ?>" aria-hidden="true"></span>
                    <?= h($stufe['name']) ?>
                <?php } ?>
            </li>
        <?php } ?>
        <?php if ($zeigeFrei) { ?>
            <li data-kal-legende-frei>
                <span class="bdp-kal__punkt bdp-kal__punkt--frei" aria-hidden="true"></span>
                <?= t('Schulfrei: Ferien, Feiertage, Wochenende') ?>
            </li>
        <?php } ?>
    </ul>

    <div class="bdp-kal__flaeche" data-kal-flaeche></div>

    <div class="bdp-kal__ersatz" data-kal-ersatz>
        <?php if (count($kommend) === 0) { ?>
            <p><?= t('Zurzeit stehen keine Termine an.') ?></p>
        <?php } else { ?>
            <?php
            $heuteTag = date('Y-m-d');
            $heuteGesetzt = false;
            $gabVergangenes = false;

            foreach ($kommend as $t) {
                if (substr($t['ende'], 0, 10) < $heuteTag) {
                    $gabVergangenes = true;
                    break;
                }
            }
            ?>
            <ol class="bdp-kal__liste">
                <?php foreach ($kommend as $t) {
                    $stufe = Kategorien::eine($t['stufe']);
                    $vorbei = substr($t['ende'], 0, 10) < $heuteTag;

                    if (!$vorbei && $gabVergangenes && !$heuteGesetzt) {
                        $heuteGesetzt = true;
                        ?>
                        <li class="bdp-kal__heutemarke">
                            <span><?= t('Heute') ?> · <?= (int) date('j') ?>. <?= h($monatsnamen[(int) date('n')]) ?></span>
                        </li>
                    <?php } ?>
                    <li class="bdp-kal__eintrag<?= $vorbei ? ' bdp-kal__eintrag--vorbei' : '' ?>"
                        style="--stufe:<?= h($stufe['farbe']) ?>">
                        <time class="bdp-kal__wann" datetime="<?= h(substr($t['beginn'], 0, 10)) ?>">
                            <?= h($spanne($t)) ?>
                        </time>
                        <h4 class="bdp-kal__was"><?= h($t['titel']) ?></h4>
                        <p class="bdp-kal__stufe"><?= h($stufe['name']) ?><?php
                            if (trim((string) $t['ort']) !== '') {
                                echo ' · ' . h($t['ort']);
                            } ?></p>
                        <?php if (trim((string) $t['beschreibung']) !== '') { ?>
                            <p class="bdp-kal__mehr"><?= nl2br(h($t['beschreibung'])) ?></p>
                        <?php } ?>
                        <?php if (trim((string) $t['link']) !== '') { ?>
                            <p><a class="pfeil-link" href="<?= h($t['link']) ?>"><?= t('Mehr dazu') ?></a></p>
                        <?php } ?>
                    </li>
                <?php } ?>
            </ol>
        <?php } ?>
    </div>

    <?php if ($zeigeAbo && $erstesAbo !== null) { ?>
        <p class="bdp-kal__abo">
            <a class="btn btn--linie" href="<?= h($erstesAbo['icalUrl']) ?>" data-kal-abo>
                <?= t('Kalender abonnieren') ?>
            </a>
            <span class="bdp-kal__abo-hinweis">
                <?= t('Einmal eintragen, dann erscheinen neue Termine von allein im eigenen Kalender.') ?>
            </span>
        </p>

        <dialog class="bdp-kal__abofenster" data-kal-abofenster
                aria-labelledby="abo-titel-<?= (int) $bID ?>">
            <h3 class="bdp-kal__abofenster-titel" id="abo-titel-<?= (int) $bID ?>">
                <?= t('Kalender abonnieren') ?>
            </h3>
            <p class="bdp-kal__abofenster-text">
                <?= t('Such dir aus, womit du deine Termine verwaltest. Der Kalender bleibt danach aktuell, ohne dass du etwas tun musst.') ?>
            </p>

            <?php if (count($aboListe) > 1) { ?>
                <div class="bdp-kal__abowahl" role="group" aria-label="<?= t('Kalender-Abo wählen') ?>">
                    <?php foreach ($aboListe as $idx => $abo) { ?>
                        <button type="button"
                                class="bdp-kal__abowahl-knopf"
                                data-kal-abowahl
                                data-ical="<?= h($abo['icalUrl']) ?>"
                                data-webcal="<?= h($abo['webcalUrl']) ?>"
                                data-google="<?= h($abo['googleUrl']) ?>"
                                aria-pressed="<?= $idx === 0 ? 'true' : 'false' ?>">
                            <?= h($abo['titel']) ?>
                        </button>
                    <?php } ?>
                </div>
            <?php } ?>

            <ul class="bdp-kal__abowege">
                <li>
                    <a class="bdp-kal__aboweg" href="<?= h($erstesAbo['googleUrl']) ?>"
                       data-kal-abogoogle rel="noopener external" target="_blank">
                        <span class="bdp-kal__aboweg-name"><?= t('Google Kalender') ?></span>
                        <span class="bdp-kal__aboweg-text">
                            <?= t('Öffnet Google Kalender und fragt dort nach, ob du den Kalender hinzufügen willst.') ?>
                        </span>
                    </a>
                </li>
                <li>
                    <a class="bdp-kal__aboweg" href="<?= h($erstesAbo['webcalUrl']) ?>" data-kal-abowebcal>
                        <span class="bdp-kal__aboweg-name"><?= t('Apple Kalender') ?></span>
                        <span class="bdp-kal__aboweg-text">
                            <?= t('Auf iPhone, iPad und Mac öffnet sich die Kalender-App und fragt nach dem Abo. Outlook versteht diesen Weg auch.') ?>
                        </span>
                    </a>
                </li>
                <li>
                    <div class="bdp-kal__aboweg bdp-kal__aboweg--kopieren">
                        <span class="bdp-kal__aboweg-name"><?= t('Andere Kalender') ?></span>
                        <span class="bdp-kal__aboweg-text">
                            <?= t('Diese Adresse in deinem Kalenderprogramm als Abo eintragen — in Outlook unter „Kalender aus dem Internet abonnieren“.') ?>
                        </span>
                        <span class="bdp-kal__abofeld">
                            <input type="text" readonly value="<?= h($erstesAbo['icalUrl']) ?>"
                                   data-kal-aboadresse
                                   aria-label="<?= t('Adresse des Kalenders') ?>">
                            <button type="button" class="btn btn--klein" data-kal-abokopieren>
                                <?= t('Kopieren') ?>
                            </button>
                        </span>
                        <a class="pfeil-link" href="<?= h($erstesAbo['icalUrl']) ?>" data-kal-abodownload download>
                            <?= t('Oder die Datei herunterladen') ?>
                        </a>
                    </div>
                </li>
            </ul>

            <p class="bdp-kal__abofenster-schluss">
                <button type="button" class="btn btn--linie" data-kal-abozu><?= t('Schließen') ?></button>
                <span class="bdp-kal__abomeldung" role="status" data-kal-abomeldung></span>
            </p>
        </dialog>
    <?php } ?>
</div>
