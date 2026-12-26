<?php
defined('C5_EXECUTE') or die('Access Denied.');

/**
 * @var string $ueberschriftText
 * @var string $ebene
 * @var int    $strich
 * @var string $einleitungText
 * @var string $flaeche
 * @var string $ikonUrl
 * @var int    $rahmen
 * @var array  $kachelListe
 * @var string $spalten
 * @var int    $zeigeBild
 * @var int    $zeigeText
 * @var string $knopfText
 */

$ueberschriftText = isset($ueberschriftText) ? trim((string) $ueberschriftText) : '';
$einleitungText = isset($einleitungText) ? trim((string) $einleitungText) : '';
$flaeche = isset($flaeche) ? (string) $flaeche : 'weiss';
$ikonUrl = isset($ikonUrl) ? (string) $ikonUrl : '';
$mitStrich = !isset($strich) || !empty($strich);
$mitRahmen = !empty($rahmen);
$ebene = isset($ebene) && in_array($ebene, ['h2', 'h3', 'keine'], true) ? $ebene : 'h2';

$hatUeberschrift = $ebene !== 'keine' && $ueberschriftText !== '';
$hatEinleitung = $einleitungText !== '';

if (count($kachelListe) === 0 && !$hatUeberschrift) {
    if (isset($c) && is_object($c) && $c->isEditMode()) {
        echo '<p class="bdp-raster__leer">' . t('Keine Kacheln. Block bearbeiten — oder es gibt noch keine Unterseiten.') . '</p>';
    }

    return;
}

$wrapperAktiv = $mitRahmen || $hatUeberschrift || $hatEinleitung || in_array($flaeche, ['gedaempft', 'sand', 'gelb', 'blau'], true);
$klassen = 'bdp-abschnitt';
if (in_array($flaeche, ['gedaempft', 'sand', 'gelb', 'blau'], true)) {
    $klassen .= ' bdp-abschnitt--flaeche bdp-abschnitt--' . h($flaeche);
}
if ($flaeche === 'blau') {
    $klassen .= ' auf-dunkel';
}
if ($mitRahmen) {
    $klassen .= ' bdp-abschnitt--rahmen';
}
if ($ikonUrl !== '') {
    $klassen .= ' bdp-abschnitt--mit-ikon';
}

$ikonHtml = $ikonUrl === '' ? '' :
    '<span class="bdp-abschnitt__ikon" aria-hidden="true" style="--bdp-ikon: url(\''
    . h($ikonUrl) . '\')"></span>';

$kachelTitelTag = $hatUeberschrift ? ($ebene === 'h2' ? 'h3' : 'h4') : 'h2';
?>

<?php if ($wrapperAktiv) { ?>
<section class="<?= $klassen ?>">
    <?php if ($mitRahmen) { ?><div class="bdp-sektion"><div class="container"><?php } ?>
    <?php if ($hatUeberschrift || $hatEinleitung) { ?>
        <div class="bdp-sektion__kopf">
            <?php if ($hatUeberschrift) { ?>
                <<?= $ebene ?><?= $mitStrich ? ' class="mit-strich"' : '' ?>><?= $ikonHtml ?><?= h($ueberschriftText) ?></<?= $ebene ?>>
            <?php } ?>
            <?php if ($hatEinleitung) { ?>
                <p class="lead"><?= nl2br(h($einleitungText)) ?></p>
            <?php } ?>
        </div>
    <?php } ?>
<?php } ?>

<?php if (count($kachelListe) > 0) { ?>
<div class="bdp-raster<?= $spalten !== 'auto' ? ' bdp-raster--' . (int) $spalten : '' ?>">
    <?php foreach ($kachelListe as $k) { ?>
        <?php
        $hatZiel = $k['ziel'] !== '';
        $tag = $hatZiel ? 'a' : 'div';
        $linkText = !empty($k['knopfText']) ? (string) $k['knopfText'] : trim($knopfText);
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

                <<?= $kachelTitelTag ?> class="bdp-kachel__titel"><?= h($k['titel']) ?></<?= $kachelTitelTag ?>>

                <?php if ($zeigeText && $k['text'] !== '') { ?>
                    <p class="bdp-kachel__text"><?= h($k['text']) ?></p>
                <?php } ?>

                <?php if ($hatZiel && $linkText !== '') { ?>
                    <span class="bdp-kachel__fuss pfeil-link"><?= h($linkText) ?></span>
                <?php } ?>
            </div>
        </<?= $tag ?>>
    <?php } ?>
</div>
<?php } elseif (isset($c) && is_object($c) && $c->isEditMode()) { ?>
    <p class="bdp-raster__leer"><?= t('Keine Kacheln. Block bearbeiten — oder es gibt noch keine Unterseiten.') ?></p>
<?php } ?>

<?php if ($wrapperAktiv) { ?>
    <?php if ($mitRahmen) { ?></div></div><?php } ?>
</section>
<?php } ?>
