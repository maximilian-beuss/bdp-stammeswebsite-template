<?php
defined('C5_EXECUTE') or die('Access Denied.');

/**
 * @var string $ueberschriftText
 * @var string $einleitungText
 * @var string $textHtml
 * @var string $ebene
 * @var int    $strich
 * @var array  $knopfListe
 * @var int    $rahmen
 * @var string $flaeche
 * @var string $ankerName
 * @var string $bildUrl
 * @var int    $bildBreite
 * @var int    $bildHoehe
 * @var string $bildText
 * @var string $bildStil
 */

$einleitungText = isset($einleitungText) ? trim((string) $einleitungText) : '';
$knopfListe = isset($knopfListe) && is_array($knopfListe) ? $knopfListe : [];
$mitStrich = !isset($strich) || !empty($strich);
$mitRahmen = !empty($rahmen);

$hatText = trim(strip_tags($textHtml, '<img><iframe><video><table>')) !== ''
    || strpos($textHtml, '<img') !== false;
$hatUeberschrift = $ebene !== 'keine' && trim($ueberschriftText) !== '';
$hatEinleitung = $einleitungText !== '';
$hatKnoepfe = count($knopfListe) > 0;
$hatEigenesBild = $bildUrl !== '' && $bildStil !== 'kein';

if (!$hatText && !$hatUeberschrift && !$hatEinleitung && !$hatKnoepfe && !$hatEigenesBild) {
    if (isset($c) && is_object($c) && $c->isEditMode()) {
        echo '<p class="bdp-abschnitt__leer">' . t('Leerer Abschnitt. Bearbeiten oder löschen.') . '</p>';
    }

    return;
}

$klassen = 'bdp-abschnitt';
if (in_array($flaeche, ['gedaempft', 'sand', 'gelb', 'blau'], true)) {
    $klassen .= ' bdp-abschnitt--flaeche bdp-abschnitt--' . h($flaeche);
}
if ($flaeche === 'blau') {
    $klassen .= ' auf-dunkel';
}

$ikonUrl = isset($ikonUrl) ? (string) $ikonUrl : '';
if ($ikonUrl !== '') {
    $klassen .= ' bdp-abschnitt--mit-ikon';
}

$ikonHtml = $ikonUrl === '' ? '' :
    '<span class="bdp-abschnitt__ikon" aria-hidden="true" style="--bdp-ikon: url(\''
    . h($ikonUrl) . '\')"></span>';

$ikonImFeld = $ikonHtml !== '' && $hatUeberschrift;
$ikonImText = false;

if ($ikonHtml !== '' && !$ikonImFeld) {
    $textHtml = preg_replace(
        '/(<h[1-3]\b[^>]*>)/i',
        '$1' . str_replace('$', '\$', $ikonHtml),
        $textHtml,
        1,
        $ikonImText
    );
    $ikonImText = (bool) $ikonImText;
}

$ikonAllein = $ikonHtml !== '' && !$ikonImFeld && !$ikonImText;

$altHtmlRahmen = strpos($textHtml, 'class="container"') !== false
    || strpos($textHtml, 'bdp-sektion') !== false;
$eigenerRahmen = $mitRahmen || $altHtmlRahmen;

if ($eigenerRahmen) {
    $klassen .= ' bdp-abschnitt--rahmen';
}

$hatBild = $hatEigenesBild;
if ($hatBild) {
    $klassen .= ' bdp-abschnitt--bild-' . h($bildStil);
}

$bildAusgeben = function () use ($bildUrl, $bildBreite, $bildHoehe, $bildText) {
    ?>
    <figure class="bdp-abschnitt__bild">
        <img src="<?= h($bildUrl) ?>"
             <?= $bildBreite > 0 ? 'width="' . (int) $bildBreite . '"' : '' ?>
             <?= $bildHoehe > 0 ? 'height="' . (int) $bildHoehe . '"' : '' ?>
             alt="<?= h($bildText) ?>"
             loading="lazy">
        <?php if (trim($bildText) !== '') { ?>
            <figcaption><?= h($bildText) ?></figcaption>
        <?php } ?>
    </figure>
    <?php
};

$innenRahmen = $mitRahmen && !$altHtmlRahmen;
?>
<section class="<?= $klassen ?>"<?= $ankerName !== '' ? ' id="' . h($ankerName) . '"' : '' ?>>
    <?php if ($innenRahmen) { ?><div class="bdp-sektion"><div class="container"><?php } ?>

    <?php if ($hatBild && $bildStil === 'oben') { $bildAusgeben(); } ?>

    <?php if ($hatUeberschrift || $hatEinleitung) { ?>
        <?php if ($innenRahmen) { ?><div class="bdp-sektion__kopf"><?php } ?>
        <?php if ($hatUeberschrift) { ?>
            <<?= $ebene ?><?= $mitStrich ? ' class="mit-strich"' : '' ?>><?= $ikonImFeld ? $ikonHtml : '' ?><?= h($ueberschriftText) ?></<?= $ebene ?>>
        <?php } ?>
        <?php if ($hatEinleitung) { ?>
            <p class="lead"><?= nl2br(h($einleitungText)) ?></p>
        <?php } ?>
        <?php if ($innenRahmen) { ?></div><?php } ?>
    <?php } ?>

    <?php if ($ikonAllein) { ?>
        <?php if ($eigenerRahmen && !$innenRahmen) { ?><div class="container"><?php } ?>
        <?= $ikonHtml ?>
        <?php if ($eigenerRahmen && !$innenRahmen) { ?></div><?php } ?>
    <?php } ?>

    <?php if ($hatBild && ($bildStil === 'links' || $bildStil === 'rechts')) { $bildAusgeben(); } ?>

    <?php if ($hatText) { ?>
        <?php if ($innenRahmen) { ?><div class="lesebreite"><?php } ?>
        <?= $textHtml ?>
        <?php if ($innenRahmen) { ?></div><?php } ?>
    <?php } ?>

    <?php if ($hatKnoepfe) { ?>
        <p class="bdp-abschnitt__knoepfe">
            <?php foreach ($knopfListe as $k) { ?>
                <a class="btn<?= $k['stil'] !== 'btn' ? ' ' . h($k['stil']) : '' ?>" href="<?= h($k['ziel']) ?>">
                    <?= h($k['text']) ?>
                </a>
            <?php } ?>
        </p>
    <?php } ?>

    <?php if ($hatBild && $bildStil === 'unten') { $bildAusgeben(); } ?>

    <?php if ($innenRahmen) { ?></div></div><?php } ?>
</section>
