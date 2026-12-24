<?php
defined('C5_EXECUTE') or die('Access Denied.');

use Concrete\Core\Support\Facade\Application;
use EinfachBdP\Maske;
use EinfachBdP\Werkzeug;

$form = Application::getFacadeApplication()->make('helper/form');
Maske::assets();

/** @var array $bilderListe */
$bilderListe = isset($bilderListe) ? $bilderListe : [];

/**
 * Eine Bildzeile. Wird zweimal gebraucht: für die vorhandenen
 * Bilder und als Vorlage im <template> für neu hinzugefügte.
 * $i ist entweder eine laufende Nummer oder der Marker __I__, den
 * repeater.js beim Einfügen ersetzt.
 */
$zeile = function ($i, array $b = []) use ($form) {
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
?>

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

<hr>

<div class="row">
    <div class="col-md-6 form-group">
        <?= $form->label('takt', t('Wechsel alle … Millisekunden')) ?>
        <?= $form->number('takt', isset($takt) ? $takt : 0, ['min' => 0, 'max' => 60000, 'step' => 500]) ?>
        <p class="text-muted small mb-0">
            <?= t('0 schaltet den selbsttätigen Wechsel ab — die Galerie wird dann nur durch Wischen, Ziehen und mit den Pfeiltasten bedient. Der Wechsel hält ohnehin an, sobald jemand mit der Maus darüber ist oder die Systemeinstellung „Bewegung reduzieren“ gesetzt hat.') ?>
        </p>
    </div>
</div>
