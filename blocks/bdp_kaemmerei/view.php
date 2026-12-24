<?php
defined('C5_EXECUTE') or die('Access Denied.');

/**
 * @var array  $gruppen  Rubrik => Liste von Artikeln
 * @var string $mail
 */

if (count($gruppen) === 0) {
    if (isset($c) && is_object($c) && $c->isEditMode()) {
        echo '<p class="bdp-kaemmerei__leer">' . t('Noch keine Artikel. Block bearbeiten und Artikel hinzufügen.') . '</p>';
    }

    return;
}
?>
<?php foreach ($gruppen as $rubrik => $artikel) { ?>
    <?php if ($rubrik !== '') { ?>
        <h3 class="mit-strich"><?= h($rubrik) ?></h3>
    <?php } ?>

    <ul class="bdp-waren">
        <?php foreach ($artikel as $a) { ?>
            <li class="bdp-ware<?= $a['zustand'] === 'gebraucht' ? ' bdp-ware--gebraucht' : '' ?>">

                <div class="bdp-ware__bild">
                    <?php if ($a['bild'] !== '') { ?>
                        <img src="<?= h($a['bild']) ?>" alt="<?= h($a['name']) ?>" loading="lazy">
                    <?php } else { ?>
                        <?php /* Kein Bild: die Fläche bleibt, damit die Karten
                                 im Raster gleich hoch bleiben. Das Sechseck
                                 ist rein dekorativ. */ ?>
                        <span class="bdp-ware__ersatz" aria-hidden="true"></span>
                    <?php } ?>
                </div>

                <div class="bdp-ware__text">
                    <h4 class="bdp-ware__name"><?= h($a['name']) ?></h4>

                    <?php if ($a['zustand'] === 'gebraucht') { ?>
                        <span class="bdp-etikett bdp-etikett--gebraucht"><?= t('gebraucht') ?></span>
                    <?php } ?>

                    <?php if ($a['beschreibung'] !== '') { ?>
                        <p class="bdp-ware__info"><?= h($a['beschreibung']) ?></p>
                    <?php } ?>

                    <?php if ($a['hinweis'] !== '') { ?>
                        <p class="bdp-ware__hinweis"><?= h($a['hinweis']) ?></p>
                    <?php } ?>

                    <div class="bdp-ware__fuss">
                        <?php if ($a['preis'] !== '') { ?>
                            <span class="bdp-ware__preis"><?= h($a['preis']) ?></span>
                        <?php } ?>
                        <?php if ($mail !== '') { ?>
                            <a class="bdp-ware__bestellen"
                               href="mailto:<?= h($mail) ?>?subject=<?= rawurlencode('Kämmerei: ' . $a['name']) ?>">
                                <?= t('Anfragen') ?>
                            </a>
                        <?php } ?>
                    </div>
                </div>
            </li>
        <?php } ?>
    </ul>
<?php } ?>
