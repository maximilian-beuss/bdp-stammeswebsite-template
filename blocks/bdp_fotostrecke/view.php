<?php
defined('C5_EXECUTE') or die('Access Denied.');

/**
 * @var array  $bilderListe
 * @var int    $anzahl
 * @var int    $takt
 */

if ($anzahl === 0) {
    // Im Bearbeitungsmodus muss etwas dastehen, sonst ist der Block
    // unsichtbar und nicht mehr anklickbar.
    if (isset($c) && is_object($c) && $c->isEditMode()) {
        echo '<div class="bdp-hero bdp-hero--leer"><p>' . t('Noch keine Bilder. Block bearbeiten und Bilder hinzufügen.') . '</p></div>';
    }

    return;
}
?>
<section class="bdp-hero auf-dunkel" data-hero data-takt="<?= (int) $takt ?>">

    <div class="bdp-hero__spur"
         data-hero-spur
         tabindex="0"
         role="group"
         aria-roledescription="Bildergalerie"
         aria-label="Fotostrecke. Mit den Pfeiltasten blättern.">

        <?php foreach ($bilderListe as $i => $bild) { ?>
            <?php
            /* Dieselben drei Klassen auf dem ersten Bild wie beim
               Hero, alle schon im HTML, damit die Spur vollständig
               dasteht, bevor irgendein Skript gelaufen ist:

                 ist-aktiv      Zustand der Punkte unten
                 ist-sichtbar   sie steht im Sichtfenster
                 ist-dran       Bildzoom ist eingeblendet

               Danach vergibt theme.js alle drei weiter. */
            ?>
            <article class="bdp-hero__folie<?= $i === 0 ? ' ist-aktiv ist-sichtbar ist-dran' : '' ?>"
                     role="group"
                     aria-roledescription="Bild"
                     aria-label="<?= ($i + 1) . ' von ' . (int) $anzahl ?>">

                <img class="bdp-hero__bild" src="<?= h($bild['bild']) ?>" alt="<?= h($bild['alt']) ?>"
                     <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>>
            </article>
        <?php } ?>
    </div>

    <?php if ($anzahl > 1) { ?>
        <?php
        /* Pfeile und Punkte stehen zusammen in einer Leiste am
           unteren Rand — dieselbe Anordnung wie beim Hero, nur dass
           hier nichts übersteht, was sie verdecken könnte. */
        ?>
        <div class="bdp-hero__leiste">
            <button class="bdp-hero__pfeil bdp-hero__pfeil--zurueck" type="button"
                    data-hero-zurueck aria-label="Vorheriges Bild">
                <span aria-hidden="true"></span>
            </button>

            <div class="bdp-hero__punkte" role="group" aria-label="Bild auswählen">
                <?php foreach ($bilderListe as $i => $bild) { ?>
                    <button class="bdp-hero__punkt" type="button"
                            data-hero-punkt="<?= $i ?>"
                            aria-current="<?= $i === 0 ? 'true' : 'false' ?>"
                            aria-label="Bild <?= $i + 1 ?>"></button>
                <?php } ?>
            </div>

            <button class="bdp-hero__pfeil bdp-hero__pfeil--vor" type="button"
                    data-hero-vor aria-label="Nächstes Bild">
                <span aria-hidden="true"></span>
            </button>
        </div>

        <p class="nur-sr" aria-live="polite" data-hero-stand></p>
    <?php } ?>

</section>
