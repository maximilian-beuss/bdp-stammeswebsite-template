<?php
defined('C5_EXECUTE') or die('Access Denied.');

/**
 * @var array  $kachelListe
 * @var string $spalten
 * @var int    $zeigeBild
 * @var int    $zeigeText
 * @var string $knopfText
 */

if (count($kachelListe) === 0) {
    if (isset($c) && is_object($c) && $c->isEditMode()) {
        echo '<p class="bdp-raster__leer">' . t('Keine Kacheln. Block bearbeiten — oder es gibt noch keine Unterseiten.') . '</p>';
    }

    return;
}
?>
<div class="bdp-raster<?= $spalten !== 'auto' ? ' bdp-raster--' . (int) $spalten : '' ?>">
    <?php foreach ($kachelListe as $k) { ?>
        <?php
        /* Die ganze Kachel ist der Link. Der Knopf unten ist deshalb
           kein zweiter Link, sondern nur die sichtbare Zusage, dass
           hier etwas passiert — sonst hätte jede Kachel zwei Ziele
           mit demselben Zweck in der Tabreihenfolge ✅ WCAG 2.4.4 */
        $hatZiel = $k['ziel'] !== '';
        $tag = $hatZiel ? 'a' : 'div';
        ?>
        <<?= $tag ?> class="bdp-kachel bdp-auftritt"<?= $hatZiel ? ' href="' . h($k['ziel']) . '"' : '' ?>>
            <?php if ($zeigeBild && $k['bild'] !== '') { ?>
                <div class="bdp-kachel__bild">
                    <img src="<?= h($k['bild']) ?>" alt="" loading="lazy">
                </div>
            <?php } ?>

            <div class="bdp-kachel__inhalt">
                <?php if (!empty($k['datumIso']) && $k['etikett'] !== '') { ?>
                    <time class="bdp-etikett" datetime="<?= h($k['datumIso']) ?>"><?= h($k['etikett']) ?></time>
                <?php } elseif ($k['etikett'] !== '') { ?>
                    <span class="bdp-etikett"><?= h($k['etikett']) ?></span>
                <?php } ?>

                <h2 class="bdp-kachel__titel"><?= h($k['titel']) ?></h2>

                <?php if ($zeigeText && $k['text'] !== '') { ?>
                    <p class="bdp-kachel__text"><?= h($k['text']) ?></p>
                <?php } ?>

                <?php if ($hatZiel && trim($knopfText) !== '') { ?>
                    <span class="bdp-kachel__fuss pfeil-link"><?= h($knopfText) ?></span>
                <?php } ?>
            </div>
        </<?= $tag ?>>
    <?php } ?>
</div>
