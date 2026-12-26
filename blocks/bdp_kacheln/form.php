<?php
defined('C5_EXECUTE') or die('Access Denied.');

use Concrete\Core\Support\Facade\Application;
use EinfachBdP\Maske;
use EinfachBdP\Werkzeug;

$form = Application::getFacadeApplication()->make('helper/form');
$seitenwaehler = Application::getFacadeApplication()->make('helper/form/page_selector');
Maske::assets();

/** @var array $kachelListe */
$kachelListe = isset($kachelListe) ? $kachelListe : [];

$zeile = function ($i, array $k = []) {
    $n = 'kacheln[' . $i . ']';
    ?>
    <div class="bdp-rep__zeile" data-rep-zeile>
        <?php Maske::zeilenkopf(t('Kachel')); ?>
        <div class="bdp-rep__koerper">
            <div class="bdp-rep__paar">
                <div>
                    <?php Maske::bildKnopf($n . '[bildfID]', Werkzeug::feld($k, 'bildfID', 0), t('Bild wählen')); ?>
                </div>
                <div>
                    <div class="row">
                        <div class="col-md-8 form-group">
                            <label class="form-label"><?= t('Titel') ?></label>
                            <input type="text" class="form-control" name="<?= $n ?>[titel]"
                                   value="<?= h(Werkzeug::feld($k, 'titel')) ?>" maxlength="160">
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="form-label"><?= t('Etikett') ?></label>
                            <input type="text" class="form-control" name="<?= $n ?>[etikett]"
                                   value="<?= h(Werkzeug::feld($k, 'etikett')) ?>" maxlength="40"
                                   placeholder="<?= t('optional') ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label"><?= t('Text') ?></label>
                        <textarea class="form-control" rows="2" name="<?= $n ?>[text]"><?= h(Werkzeug::feld($k, 'text')) ?></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-7 form-group mb-0">
                            <label class="form-label"><?= t('Ziel') ?></label>
                            <input type="text" class="form-control" name="<?= $n ?>[ziel]"
                                   value="<?= h(Werkzeug::feld($k, 'ziel')) ?>">
                            <p class="text-muted small mb-0">
                                <?= t('Adresse oder {CCM:CID_...}.') ?>
                            </p>
                        </div>
                        <div class="col-md-5 form-group mb-0">
                            <label class="form-label"><?= t('Link-Text (optional)') ?></label>
                            <input type="text" class="form-control" name="<?= $n ?>[knopfText]"
                                   value="<?= h(Werkzeug::feld($k, 'knopfText')) ?>" maxlength="80"
                                   placeholder="<?= t('sonst Standard unten') ?>">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php
};

$quelle = isset($quelle) ? $quelle : 'unterseiten';
?>

<div class="row">
    <div class="col-md-8 form-group">
        <?= $form->label('ueberschrift', t('Überschrift (optional)')) ?>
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

<div class="form-check mb-2">
    <?= $form->checkbox('strich', 1, !isset($strich) || (bool) $strich, ['class' => 'form-check-input']) ?>
    <?= $form->label('strich', t('Gestrichelte Linie unter der Überschrift anzeigen'), ['class' => 'form-check-label']) ?>
</div>

<div class="form-group">
    <?= $form->label('einleitung', t('Einleitungstext (optional)')) ?>
    <?= $form->textarea('einleitung', isset($einleitung) ? $einleitung : '', ['rows' => 2, 'class' => 'form-control']) ?>
</div>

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
</div>

<hr>

<div class="form-group">
    <?= $form->label('quelle', t('Woher kommen die Kacheln?')) ?>
    <div class="form-check">
        <input type="radio" class="form-check-input" id="quelle-unterseiten" name="quelle"
               value="unterseiten" <?= !in_array($quelle, ['berichte', 'manuell'], true) ? 'checked' : '' ?> data-kachelquelle>
        <label class="form-check-label" for="quelle-unterseiten">
            <strong><?= t('Automatisch aus den Unterseiten') ?></strong><br>
            <span class="text-muted small">
                <?= t('Jede Unterseite wird eine Kachel, mit ihrem Namen, ihrer Kurzbeschreibung und ihrem Seitenbild.') ?>
            </span>
        </label>
    </div>
    <div class="form-check mt-2">
        <input type="radio" class="form-check-input" id="quelle-berichte" name="quelle"
               value="berichte" <?= $quelle === 'berichte' ? 'checked' : '' ?> data-kachelquelle>
        <label class="form-check-label" for="quelle-berichte">
            <strong><?= t('Alle Berichte (Seitentyp „Bericht")') ?></strong><br>
            <span class="text-muted small">
                <?= t('Zeigt alle Seiten vom Typ „Bericht" mit Vorschaubild, Berichtsdatum, Titel und Kurzbeschreibung.') ?>
            </span>
        </label>
    </div>
    <div class="form-check mt-2">
        <input type="radio" class="form-check-input" id="quelle-manuell" name="quelle"
               value="manuell" <?= $quelle === 'manuell' ? 'checked' : '' ?> data-kachelquelle>
        <label class="form-check-label" for="quelle-manuell">
            <strong><?= t('Von Hand zusammengestellt') ?></strong><br>
            <span class="text-muted small">
                <?= t('Für Wegweiser, die auch auf andere Seiten zeigen dürfen.') ?>
            </span>
        </label>
    </div>
</div>

<div data-kachelbereich="unterseiten"<?= in_array($quelle, ['berichte', 'manuell'], true) ? ' hidden' : '' ?>>
    <div class="form-group">
        <?= $form->label('elternID', t('Unterseiten von')) ?>
        <?= $seitenwaehler->selectPage('elternID', isset($elternID) ? $elternID : 0) ?>
        <p class="text-muted small mb-0">
            <?= t('Leer lassen für die Unterseiten der Seite, auf der dieser Block steht.') ?>
        </p>
    </div>
</div>

<div data-kachelbereich="manuell"<?= $quelle !== 'manuell' ? ' hidden' : '' ?>>
    <div data-rep>
        <div class="bdp-rep__zeilen" data-rep-zeilen>
            <?php foreach ($kachelListe as $i => $k) { $zeile($i, $k); } ?>
        </div>

        <p class="bdp-rep__leer" data-rep-leer style="display:none">
            <?= t('Noch keine Kachel. Unten hinzufügen.') ?>
        </p>

        <template data-rep-vorlage><?php $zeile('__I__'); ?></template>

        <button type="button" class="btn btn-secondary" data-rep-neu>
            <?= t('Kachel hinzufügen') ?>
        </button>
    </div>
</div>

<hr>

<div class="row">
    <div class="col-md-3 form-group">
        <?= $form->label('spalten', t('Spalten')) ?>
        <?= $form->select('spalten', [
            'auto' => t('Automatisch'),
            '2' => t('Zwei'),
            '3' => t('Drei'),
            '4' => t('Vier'),
        ], isset($spalten) ? $spalten : 'auto') ?>
    </div>
    <div class="col-md-4 form-group">
        <?= $form->label('knopfText', t('Standard-Beschriftung Pfeil-Link')) ?>
        <?= $form->text('knopfText', isset($knopfText) ? $knopfText : 'Mehr erfahren', ['maxlength' => 80]) ?>
        <p class="text-muted small mb-0"><?= t('Leer lassen, um ihn wegzulassen.') ?></p>
    </div>
    <div class="col-md-5 form-group">
        <div class="form-check mt-4">
            <?= $form->checkbox('zeigeBild', 1, isset($zeigeBild) ? (bool) $zeigeBild : true, ['class' => 'form-check-input']) ?>
            <?= $form->label('zeigeBild', t('Bilder anzeigen'), ['class' => 'form-check-label']) ?>
        </div>
        <div class="form-check">
            <?= $form->checkbox('zeigeText', 1, isset($zeigeText) ? (bool) $zeigeText : true, ['class' => 'form-check-input']) ?>
            <?= $form->label('zeigeText', t('Texte anzeigen'), ['class' => 'form-check-label']) ?>
        </div>
    </div>
</div>

<script>
    (function () {
        var schalter = document.querySelectorAll('[data-kachelquelle]');
        var bereiche = document.querySelectorAll('[data-kachelbereich]');

        function zeigen() {
            var gewaehlt = 'unterseiten';
            schalter.forEach(function (s) { if (s.checked) { gewaehlt = s.value; } });
            bereiche.forEach(function (b) {
                b.hidden = b.getAttribute('data-kachelbereich') !== gewaehlt;
            });
        }

        schalter.forEach(function (s) { s.addEventListener('change', zeigen); });
        zeigen();
    })();
</script>
