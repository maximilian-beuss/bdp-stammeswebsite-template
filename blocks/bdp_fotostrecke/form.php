<?php
defined('C5_EXECUTE') or die('Access Denied.');

use Concrete\Core\Support\Facade\Application;
use Concrete\Package\EinfachBdp\Block\BdPFotostrecke\Controller as FotostreckeController;
use EinfachBdP\Maske;
use EinfachBdP\Werkzeug;

$form = Application::getFacadeApplication()->make('helper/form');
Maske::assets();

/** @var string $quelle */
$quelle = isset($quelle) && $quelle === 'ordner' ? 'ordner' : 'manuell';
/** @var int $ordnerID */
$ordnerID = isset($ordnerID) ? (int) $ordnerID : 0;
/** @var int $unterordner */
$unterordner = !empty($unterordner) ? 1 : 0;
/** @var string $sortierung */
$sortierung = isset($sortierung) ? (string) $sortierung : 'name_asc';
/** @var array $ordnerListe */
$ordnerListe = isset($ordnerListe) ? $ordnerListe : [0 => t('— Ordner wählen —')];
/** @var array $bilderListe */
$bilderListe = isset($bilderListe) ? $bilderListe : [];

$sortierOptionen = [];
foreach (FotostreckeController::SORTIERUNGEN as $schluessel => $beschriftung) {
    $sortierOptionen[$schluessel] = t($beschriftung);
}

$zeile = function ($i, array $b = []) {
    $n = 'bilder[' . $i . ']';
    ?>
    <div class="bdp-rep__zeile" data-rep-zeile>
        <?php Maske::zeilenkopf(t('Bild')); ?>
        <div class="bdp-rep__koerper">
            <div class="bdp-rep__paar">
                <div>
                    <?php Maske::bildKnopf($n . '[bildfID]', Werkzeug::feld($b, 'bildfID', 0), t('Bild wählen')); ?>
                </div>
                <div>
                    <div class="form-group mb-0">
                        <label class="form-label"><?= t('Bildbeschreibung für Screenreader') ?></label>
                        <input type="text" class="form-control" name="<?= $n ?>[alt]"
                               value="<?= h(Werkzeug::feld($b, 'alt')) ?>" maxlength="200">
                        <p class="text-muted small mb-0">
                            <?= t('Leer lassen, wenn das Bild nur schmückt.') ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php
};

$uid = uniqid('fs_', false);
?>

<div class="form-group mb-3">
    <?= $form->label($uid . '_quelle', t('Bilder-Quelle')) ?>
    <div class="d-flex gap-4 flex-wrap">
        <label class="form-check-label d-flex align-items-center gap-2">
            <input type="radio" class="form-check-input" name="quelle" value="manuell"
                   data-fs-quelle="<?= h($uid) ?>" <?= $quelle === 'manuell' ? 'checked' : '' ?>>
            <?= t('Einzelne Bilder auswählen') ?>
        </label>
        <label class="form-check-label d-flex align-items-center gap-2">
            <input type="radio" class="form-check-input" name="quelle" value="ordner"
                   data-fs-quelle="<?= h($uid) ?>" <?= $quelle === 'ordner' ? 'checked' : '' ?>>
            <?= t('Ordner aus Dateimanager') ?>
        </label>
    </div>
</div>

<div id="<?= h($uid) ?>_ordner" style="<?= $quelle === 'ordner' ? '' : 'display:none' ?>">
    <div class="form-group mb-3">
        <?= $form->label('ordnerID', t('Ordner')) ?>
        <?= $form->select('ordnerID', $ordnerListe, $ordnerID) ?>
        <p class="text-muted small mb-0">
            <?= t('Alle Bilddateien in diesem Ordner werden automatisch angezeigt.') ?>
        </p>
    </div>

    <div class="row">
        <div class="col-md-6 form-group mb-3">
            <?= $form->label('sortierung', t('Sortierung')) ?>
            <?= $form->select('sortierung', $sortierOptionen, $sortierung) ?>
        </div>
        <div class="col-md-6 form-group mb-3 d-flex align-items-end">
            <label class="form-check-label d-flex align-items-center gap-2 mb-2">
                <?= $form->checkbox('unterordner', 1, $unterordner === 1) ?>
                <?= t('Unterordner mit einbeziehen') ?>
            </label>
        </div>
    </div>
</div>

<div id="<?= h($uid) ?>_manuell" style="<?= $quelle === 'manuell' ? '' : 'display:none' ?>">
    <div data-rep>
        <div class="bdp-rep__zeilen" data-rep-zeilen>
            <?php foreach ($bilderListe as $i => $b) { $zeile($i, $b); } ?>
        </div>

        <p class="bdp-rep__leer" data-rep-leer style="display:none">
            <?= t('Noch kein Bild. Unten hinzufügen.') ?>
        </p>

        <template data-rep-vorlage><?php $zeile('__I__'); ?></template>

        <button type="button" class="btn btn-secondary" data-rep-neu>
            <?= t('Bild hinzufügen') ?>
        </button>
    </div>
</div>

<hr>

<div class="row">
    <div class="col-md-8 form-group">
        <?= $form->label('takt', t('Automatischer Bildwechsel (Millisekunden)')) ?>
        <?= $form->number('takt', isset($takt) ? $takt : 0, ['min' => 0, 'max' => 60000, 'step' => 500]) ?>
        <p class="text-muted small mb-0">
            <?= t('0 schaltet den automatischen Wechsel ab — die Galerie wird dann nur durch Wischen, Ziehen und mit den Pfeiltasten bedient.') ?>
        </p>
    </div>
</div>

<script>
(function () {
    var uid = <?= json_encode($uid) ?>;
    var schalter = document.querySelectorAll('[data-fs-quelle="' + uid + '"]');
    var manuell = document.getElementById(uid + '_manuell');
    var ordner = document.getElementById(uid + '_ordner');

    function aktualisieren() {
        var gewaehlt = document.querySelector('[data-fs-quelle="' + uid + '"]:checked');
        var istOrdner = gewaehlt && gewaehlt.value === 'ordner';
        if (manuell) { manuell.style.display = istOrdner ? 'none' : ''; }
        if (ordner) { ordner.style.display = istOrdner ? '' : 'none'; }
    }

    Array.prototype.forEach.call(schalter, function (el) {
        el.addEventListener('change', aktualisieren);
    });
    aktualisieren();
})();
</script>
