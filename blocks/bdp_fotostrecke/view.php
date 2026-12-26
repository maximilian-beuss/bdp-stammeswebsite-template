<?php
defined('C5_EXECUTE') or die('Access Denied.');

/**
 * @var array $bilderListe
 * @var int   $anzahl
 * @var int   $takt
 */

if ($anzahl === 0) {
    if (isset($c) && is_object($c) && $c->isEditMode()) {
        echo '<div class="bdp-fs bdp-fs--leer"><p>'
            . t('Noch keine Bilder. Block bearbeiten und Bilder auswählen oder einen Ordner angeben.')
            . '</p></div>';
    }

    return;
}

$daten = [];
foreach ($bilderListe as $bild) {
    $daten[] = [
        'url' => (string) $bild['bild'],
        'thumb' => (string) ($bild['thumb'] ?? $bild['bild']),
        'alt' => (string) ($bild['alt'] ?? ''),
    ];
}
$datenJson = json_encode($daten, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
$vielePunkte = $anzahl > 8;
?>
<section class="bdp-fs<?= $vielePunkte ? ' bdp-fs--viele' : '' ?>"
         data-fs
         data-takt="<?= (int) $takt ?>"
         aria-roledescription="Bildergalerie"
         aria-label="<?= h(t('Fotostrecke mit %d Bildern', $anzahl)) ?>">

    <div class="bdp-fs__buehne">
        <?php if ($anzahl > 1) { ?>
            <div class="bdp-fs__menu" role="toolbar" aria-label="<?= h(t('Ansichten')) ?>">
                <button type="button" class="bdp-fs__menuknopf" data-fs-grid
                        title="<?= h(t('Alle Bilder anzeigen')) ?>"
                        aria-label="<?= h(t('Alle %d Bilder im Raster anzeigen', $anzahl)) ?>">
                    <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false">
                        <rect x="3" y="3" width="7" height="7" rx="1.2" fill="currentColor"/>
                        <rect x="14" y="3" width="7" height="7" rx="1.2" fill="currentColor"/>
                        <rect x="3" y="14" width="7" height="7" rx="1.2" fill="currentColor"/>
                        <rect x="14" y="14" width="7" height="7" rx="1.2" fill="currentColor"/>
                    </svg>
                </button>
            </div>
        <?php } ?>

        <div class="bdp-fs__spur"
             data-fs-spur
             tabindex="0"
             role="group"
             aria-label="<?= h(t('Bilder. Mit den Pfeiltasten blättern.')) ?>">

            <?php foreach ($bilderListe as $i => $bild) { ?>
                <article class="bdp-fs__folie<?= $i === 0 ? ' ist-aktiv' : '' ?>"
                         role="group"
                         aria-roledescription="Bild"
                         aria-label="<?= h(t('%d von %d', $i + 1, $anzahl)) ?>">
                    <button type="button"
                            class="bdp-fs__bildknopf"
                            data-fs-oeffnen="<?= (int) $i ?>"
                            aria-label="<?= h($bild['alt'] !== '' ? t('Großansicht öffnen: %s', $bild['alt']) : t('Bild %d groß ansehen', $i + 1)) ?>">
                        <img class="bdp-fs__bild"
                             src="<?= h($bild['bild']) ?>"
                             alt="<?= h($bild['alt']) ?>"
                             <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>
                             decoding="async">
                    </button>
                </article>
            <?php } ?>
        </div>

        <?php if ($anzahl > 1) { ?>
            <div class="bdp-fs__leiste">
                <button class="bdp-fs__pfeil bdp-fs__pfeil--zurueck" type="button"
                        data-fs-zurueck aria-label="<?= h(t('Vorheriges Bild')) ?>">
                    <span aria-hidden="true"></span>
                </button>

                <div class="bdp-fs__mitte">
                    <?php if (!$vielePunkte) { ?>
                        <div class="bdp-fs__punkte" role="group" aria-label="<?= h(t('Bild auswählen')) ?>">
                            <?php foreach ($bilderListe as $i => $bild) { ?>
                                <button class="bdp-fs__punkt" type="button"
                                        data-fs-punkt="<?= (int) $i ?>"
                                        aria-current="<?= $i === 0 ? 'true' : 'false' ?>"
                                        aria-label="<?= h(t('Bild %d', $i + 1)) ?>"></button>
                            <?php } ?>
                        </div>
                    <?php } ?>

                    <span class="bdp-fs__zaehler" data-fs-zaehler aria-hidden="true">
                        1 / <?= (int) $anzahl ?>
                    </span>
                </div>

                <button class="bdp-fs__pfeil bdp-fs__pfeil--vor" type="button"
                        data-fs-vor aria-label="<?= h(t('Nächstes Bild')) ?>">
                    <span aria-hidden="true"></span>
                </button>
            </div>

            <p class="nur-sr" aria-live="polite" data-fs-stand></p>
        <?php } ?>
    </div>

    <script type="application/json" data-fs-daten><?= $datenJson ?></script>
</section>
