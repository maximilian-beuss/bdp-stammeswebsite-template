<?php
defined('C5_EXECUTE') or die('Access Denied.');

use Concrete\Core\Support\Facade\Application;
use EinfachBdP\Maske;
use EinfachBdP\Werkzeug;

$app = Application::getFacadeApplication();
$form = $app->make('helper/form');
$editor = $app->make('editor');
Maske::assets();

/** @var array $knopfListe */
/** @var array $knopfStile */
$knopfListe = isset($knopfListe) ? $knopfListe : [];
$knopfStile = isset($knopfStile) ? $knopfStile : ['btn' => 'Blau', 'btn--gelb' => 'Gelb', 'btn--hell' => 'Weiß', 'btn--linie' => 'Umriss'];

$knopfZeile = function ($i, array $k = []) use ($knopfStile) {
    $n = 'knoepfe[' . $i . ']';
    $aktuell = Werkzeug::feld($k, 'stil', 'btn--gelb');
    ?>
    <div class="bdp-rep__zeile" data-rep-zeile>
        <?php Maske::zeilenkopf(t('Knopf')); ?>
        <div class="bdp-rep__koerper">
            <div class="row">
                <div class="col-md-4 form-group mb-md-0">
                    <label class="form-label"><?= t('Beschriftung') ?></label>
                    <input type="text" class="form-control" name="<?= $n ?>[text]"
                           value="<?= h(Werkzeug::feld($k, 'text')) ?>" maxlength="80">
                </div>
                <div class="col-md-5 form-group mb-md-0">
                    <label class="form-label"><?= t('Ziel (URL oder {CCM:CID_...})') ?></label>
                    <input type="text" class="form-control" name="<?= $n ?>[ziel]"
                           value="<?= h(Werkzeug::feld($k, 'ziel')) ?>">
                </div>
                <div class="col-md-3 form-group mb-0">
                    <label class="form-label"><?= t('Stil') ?></label>
                    <select class="form-select" name="<?= $n ?>[stil]">
                        <?php foreach ($knopfStile as $wert => $beschriftung) { ?>
                            <option value="<?= h($wert) ?>"<?= $aktuell === $wert ? ' selected' : '' ?>>
                                <?= h(t($beschriftung)) ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>
            </div>
        </div>
    </div>
    <?php
};
?>

<div class="row">
    <div class="col-md-8 form-group">
        <?= $form->label('ueberschrift', t('Überschrift')) ?>
        <?= $form->text('ueberschrift', isset($ueberschrift) ? $ueberschrift : '', ['maxlength' => 255]) ?>
    </div>
    <div class="col-md-4 form-group">
        <?= $form->label('ebene', t('Ebene')) ?>
        <?= $form->select('ebene', [
            'h2' => t('Hauptüberschrift'),
            'h3' => t('Unterüberschrift'),
            'keine' => t('Keine Überschrift'),
        ], isset($ebene) ? $ebene : 'h2') ?>
    </div>
</div>

<div class="form-check mb-3">
    <?= $form->checkbox('strich', 1, !isset($strich) || (bool) $strich, ['class' => 'form-check-input']) ?>
    <?= $form->label('strich', t('Gestrichelte Linie unter der Überschrift anzeigen'), ['class' => 'form-check-label']) ?>
</div>

<div class="form-group">
    <?= $form->label('einleitung', t('Einleitungstext (optional, größer dargestellt)')) ?>
    <?= $form->textarea('einleitung', isset($einleitung) ? $einleitung : '', ['rows' => 2, 'class' => 'form-control']) ?>
</div>

<div class="form-group">
    <?= $form->label('text', t('Text')) ?>
    <?= $editor->outputBlockEditModeEditor('text', isset($textFuerEditor) ? $textFuerEditor : '') ?>
</div>

<hr>

<h5><?= t('Aktionsknöpfe (optional)') ?></h5>
<div data-rep>
    <div class="bdp-rep__zeilen" data-rep-zeilen>
        <?php foreach ($knopfListe as $i => $k) { $knopfZeile($i, $k); } ?>
    </div>
    <p class="bdp-rep__leer" data-rep-leer style="display:none"><?= t('Keine Knöpfe.') ?></p>
    <template data-rep-vorlage><?php $knopfZeile('__I__'); ?></template>
    <button type="button" class="btn btn-secondary btn-sm" data-rep-neu><?= t('Knopf hinzufügen') ?></button>
</div>

<hr>

<h5><?= t('Bild in diesem Abschnitt') ?></h5>
<p class="text-muted small">
    <?= t('Für ein Bild, um das der Text herumfließen soll. Der Umfluss bleibt auf diesen Abschnitt begrenzt. Brauchst du ein Bild für sich allein oder eine Bildreihe, nimm den Block „Bild“.') ?>
</p>

<div class="bdp-rep__paar">
    <div>
        <?php Maske::bildKnopf('bildfID', isset($bildfID) ? $bildfID : 0, t('Bild wählen')); ?>
    </div>
    <div>
        <div class="form-group">
            <?= $form->label('bildStil', t('Anordnung')) ?>
            <?= $form->select('bildStil', [
                'kein' => t('Kein Bild'),
                'rechts' => t('Rechts, Text fließt herum'),
                'links' => t('Links, Text fließt herum'),
                'oben' => t('Über dem Abschnitt, volle Breite'),
                'unten' => t('Unter dem Abschnitt, volle Breite'),
            ], isset($bildStil) ? $bildStil : 'kein') ?>
        </div>
        <div class="form-group mb-0">
            <?= $form->label('bildText', t('Bildunterschrift')) ?>
            <?= $form->text('bildText', isset($bildText) ? $bildText : '', ['maxlength' => 255]) ?>
            <p class="text-muted small mb-0">
                <?= t('Dient zugleich als Bildbeschreibung für Screenreader. Leer lassen, wenn das Bild nur schmückt.') ?>
            </p>
        </div>
    </div>
</div>

<hr>

<div class="row">
    <div class="col-md-6 form-group">
        <?= $form->label('flaeche', t('Fläche')) ?>
        <?= $form->select('flaeche', [
            'weiss' => t('Weiß'),
            'gedaempft' => t('Hellgrau abgesetzt'),
            'sand' => t('Helles Gelb, warm abgesetzt'),
            'gelb' => t('Wölflingsgelb, blauer Text'),
            'blau' => t('Pfadiblau, heller Text'),
        ], isset($flaeche) ? $flaeche : 'weiss') ?>
    </div>

    <div class="col-md-6 form-group">
        <?= $form->label('ikon', t('Ikon neben der Überschrift')) ?>
        <select class="form-select" id="ikon" name="ikon">
            <option value=""><?= t('Kein Ikon') ?></option>
            <?php
            $gruppenNamen = [
                'unterwegs' => t('Unterwegs'),
                'lager' => t('Lager'),
                'stamm' => t('Stamm und Natur'),
                'zeichen' => t('Zeichen'),
            ];
            foreach ((isset($ikonGruppen) ? $ikonGruppen : []) as $schluessel => $gruppe) { ?>
                <optgroup label="<?= h($gruppenNamen[$schluessel] ?? $schluessel) ?>">
                    <?php foreach ($gruppe as $kuerzel => $name) { ?>
                        <option value="<?= h($kuerzel) ?>"<?= (isset($ikon) && $ikon === $kuerzel) ? ' selected' : '' ?>>
                            <?= h($name) ?>
                        </option>
                    <?php } ?>
                </optgroup>
            <?php } ?>
        </select>
    </div>
</div>

<div class="form-check mb-3">
    <?= $form->checkbox('rahmen', 1, !empty($rahmen), ['class' => 'form-check-input']) ?>
    <?= $form->label('rahmen', t('Eigener Seitenrahmen (für volle Breite z. B. auf der Startseite)'), ['class' => 'form-check-label']) ?>
    <p class="text-muted small mb-0"><?= t('Umschließt den Inhalt mit Sektionsabstand und Container — ideal für vollflächige Layouts ohne eigenes HTML.') ?></p>
</div>

<div class="row">
    <div class="col-md-6 form-group">
        <?= $form->label('ankerName', t('Sprungmarke')) ?>
        <?= $form->text('ankerName', isset($ankerName) ? $ankerName : '', ['maxlength' => 80]) ?>
        <p class="text-muted small mb-0">
            <?= t('Optional. Erlaubt einen Link direkt auf diesen Abschnitt, z. B. #beitrag. Nur Kleinbuchstaben, Ziffern und Bindestriche.') ?>
        </p>
    </div>
</div>

<?php Maske::platzhalterhilfe(); ?>
