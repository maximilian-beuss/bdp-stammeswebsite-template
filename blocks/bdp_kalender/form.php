<?php
defined('C5_EXECUTE') or die('Access Denied.');

use Concrete\Core\Support\Facade\Application;
use Concrete\Core\Support\Facade\Url;
use EinfachBdP\Kalender\Feeds;

$form = Application::getFacadeApplication()->make('helper/form');

/** @var array $stufenKatalog */
/** @var array $gewaehlteStufen */
/** @var array $oeffentlicheFeeds */
/** @var array $gewaehlteFeeds */
$gewaehlteStufen = isset($gewaehlteStufen) ? $gewaehlteStufen : [];
$oeffentlicheFeeds = isset($oeffentlicheFeeds) ? $oeffentlicheFeeds : [];
$gewaehlteFeeds = isset($gewaehlteFeeds) ? $gewaehlteFeeds : ['standard'];
?>

<div class="alert alert-info">
    <?= t('Termine pflegst du unter <strong>einfachBdP → Termine</strong>, Kategorien und zusätzliche ICS-Links unter <strong><a href="%s" target="_blank">einfachBdP → Kategorien &amp; ICS-Abos</a></strong>.', h((string) Url::to('/dashboard/einfach_bdp/kategorien'))) ?>
</div>

<div class="form-group">
    <?= $form->label('ansicht', t('Ansicht beim Öffnen')) ?>
    <?= $form->select('ansicht', [
        'monat' => t('Monat'),
        'halbjahr' => t('Halbjahr'),
        'jahr' => t('Ganzes Jahr'),
        'liste' => t('Nur Terminliste'),
    ], isset($ansicht) ? $ansicht : 'monat') ?>
</div>

<div class="form-group">
    <label class="form-label fw-bold"><?= t('Öffentlich sichtbare Kategorien in diesem Block') ?></label>
    <?php foreach ($stufenKatalog as $handle => $stufe) { ?>
        <div class="form-check">
            <input type="checkbox" class="form-check-input" id="kat-<?= h($handle) ?>"
                   name="stufen[]" value="<?= h($handle) ?>"
                   <?= in_array($handle, $gewaehlteStufen, true) ? 'checked' : '' ?>>
            <label class="form-check-label" for="kat-<?= h($handle) ?>">
                <span style="display:inline-block;width:12px;height:12px;border-radius:2px;background:<?= h($stufe['farbe']) ?>;vertical-align:-1px;margin-right:6px"></span>
                <?= h($stufe['name']) ?>
                <code class="small text-muted ms-1"><?= h($handle) ?></code>
            </label>
        </div>
    <?php } ?>
    <p class="text-muted small mb-0 mt-1">
        <?= t('Nur angekreuzte Kategorien werden serverseitig an den Browser ausgeliefert. Neu angelegte Kategorien bleiben in diesem Block verborgen, bis du sie hier ausdrücklich freischaltest.') ?>
    </p>
</div>

<hr>

<div class="form-check">
    <?= $form->checkbox('zeigeFrei', 1, isset($zeigeFrei) ? (bool) $zeigeFrei : true, ['class' => 'form-check-input']) ?>
    <?= $form->label('zeigeFrei', t('Schulferien und Feiertage hinterlegen'), ['class' => 'form-check-label']) ?>
</div>

<div class="form-check">
    <?= $form->checkbox('zeigeUmschalter', 1, isset($zeigeUmschalter) ? (bool) $zeigeUmschalter : true, ['class' => 'form-check-input']) ?>
    <?= $form->label('zeigeUmschalter', t('Besucher dürfen die Ansicht wechseln'), ['class' => 'form-check-label']) ?>
</div>

<div class="form-check">
    <?= $form->checkbox('zeigeAbo', 1, isset($zeigeAbo) ? (bool) $zeigeAbo : true, ['class' => 'form-check-input']) ?>
    <?= $form->label('zeigeAbo', t('Knopf „Kalender abonnieren“ zeigen'), ['class' => 'form-check-label']) ?>
</div>

<div class="form-check mt-2">
    <?= $form->checkbox('sechseckAktiviert', 1, isset($sechseckAktiviert) ? (bool) $sechseckAktiviert : false, ['class' => 'form-check-input']) ?>
    <?= $form->label('sechseckAktiviert', t('Sechseck-Feature: Legende mit Sechsecken statt Kreisen'), ['class' => 'form-check-label']) ?>
    <p class="text-muted small mb-0"><?= t('Standardmäßig deaktiviert. Das Sechseck ist ein Stammessymbol — nur aktivieren, wenn es zum eigenen Auftritt passt.') ?></p>
</div>

<hr>

<div class="form-group">
    <label class="form-label fw-bold"><?= t('Im Abo-Fenster angebotene ICS-Links') ?></label>
    <div class="form-check">
        <input type="checkbox" class="form-check-input" id="abo-standard"
               name="aboFeeds[]" value="standard"
               <?= in_array('standard', $gewaehlteFeeds, true) ? 'checked' : '' ?>>
        <label class="form-check-label" for="abo-standard">
            <?= t('Standard-Kalenderabo') ?>
            <code class="small text-muted ms-1">/kalender/termine.ics</code>
        </label>
    </div>

    <?php foreach ($oeffentlicheFeeds as $feed) {
        $slug = (string) $feed['slug'];
        $katNamen = [];
        foreach (Feeds::kategorienListe($feed) as $kh) {
            if (isset($stufenKatalog[$kh])) {
                $katNamen[] = $stufenKatalog[$kh]['kurz'];
            }
        }
        ?>
        <div class="form-check">
            <input type="checkbox" class="form-check-input" id="abo-<?= h($slug) ?>"
                   name="aboFeeds[]" value="<?= h($slug) ?>"
                   <?= in_array($slug, $gewaehlteFeeds, true) ? 'checked' : '' ?>>
            <label class="form-check-label" for="abo-<?= h($slug) ?>">
                <?= h($feed['titel']) ?>
                <code class="small text-muted ms-1">/kalender/abo/<?= h($slug) ?>.ics</code>
                <?php if (count($katNamen) > 0) { ?>
                    <span class="text-muted small">(<?= h(implode(', ', $katNamen)) ?>)</span>
                <?php } ?>
            </label>
        </div>
    <?php } ?>

    <p class="text-muted small mb-0 mt-1">
        <?= t('Geschützte Token-Abos erscheinen hier bewusst nicht. Öffentliche Zusatz-Abos legst du unter Kategorien & ICS-Abos an.') ?>
    </p>
</div>
