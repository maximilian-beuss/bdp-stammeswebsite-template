<?php
defined('C5_EXECUTE') or die('Access Denied.');

use Concrete\Core\Support\Facade\Url;

/**
 * Gemeinsame Bereichsnavigation der einfachBdP-Dashboard-Seiten.
 *
 * Überschreibt bewusst die hohe Spezifität von ConcreteCMS 9
 * (`div.ccm-ui .nav a.nav-link.active { color: #4a90e2; }`), die
 * sonst blaue Schrift auf blauem Pill-Hintergrund erzeugt.
 *
 * @var string $aktiv 'stamm' | 'termine' | 'planung' | 'kategorien' | 'caldav'
 */
$aktiv = isset($aktiv) ? (string) $aktiv : '';

$eintraege = [
    'stamm' => ['/dashboard/einfach_bdp/stamm', t('Stamm')],
    'termine' => ['/dashboard/einfach_bdp/termine', t('Termine')],
    'planung' => ['/dashboard/einfach_bdp/planung', t('Jahresplanung')],
    'kategorien' => ['/dashboard/einfach_bdp/kategorien', t('Kategorien & ICS-Abos')],
    'caldav' => ['/dashboard/einfach_bdp/caldav', t('CalDAV-Zugänge')],
];
?>
<style>
    div.ccm-ui ul.nav.nav-pills.bdp-kal-dashnav a.nav-link {
        color: var(--bs-body-color, #343a40);
        font-weight: 500;
    }
    div.ccm-ui ul.nav.nav-pills.bdp-kal-dashnav a.nav-link:hover,
    div.ccm-ui ul.nav.nav-pills.bdp-kal-dashnav a.nav-link:focus-visible {
        background-color: rgba(14, 66, 120, 0.08);
        color: #0E4278;
    }
    div.ccm-ui ul.nav.nav-pills.bdp-kal-dashnav a.nav-link.active,
    div.ccm-ui ul.nav.nav-pills.bdp-kal-dashnav a.nav-link.active:hover,
    div.ccm-ui ul.nav.nav-pills.bdp-kal-dashnav a.nav-link.active:focus-visible,
    ul.nav.nav-pills.bdp-kal-dashnav a.nav-link.active {
        background-color: #0E4278;
        color: #ffffff;
        font-weight: 700;
    }
    [data-bs-theme="dark"] div.ccm-ui ul.nav.nav-pills.bdp-kal-dashnav a.nav-link:hover,
    [data-bs-theme="dark"] div.ccm-ui ul.nav.nav-pills.bdp-kal-dashnav a.nav-link:focus-visible {
        background-color: rgba(110, 168, 254, 0.16);
        color: #e9ecef;
    }
    [data-bs-theme="dark"] div.ccm-ui ul.nav.nav-pills.bdp-kal-dashnav a.nav-link.active,
    [data-bs-theme="dark"] div.ccm-ui ul.nav.nav-pills.bdp-kal-dashnav a.nav-link.active:hover,
    [data-bs-theme="dark"] div.ccm-ui ul.nav.nav-pills.bdp-kal-dashnav a.nav-link.active:focus-visible,
    [data-bs-theme="dark"] ul.nav.nav-pills.bdp-kal-dashnav a.nav-link.active {
        background-color: #2b6cb0;
        color: #ffffff;
    }
    .bdp-plan.ist-vollbild .bdp-kal-dashnav-wrap {
        display: none;
    }
</style>
<nav class="bdp-kal-dashnav-wrap mb-3" aria-label="<?= t('einfachBdP-Bereiche') ?>">
    <ul class="nav nav-pills bdp-kal-dashnav gap-1">
        <?php foreach ($eintraege as $key => $info) {
            $istAktiv = ($key === $aktiv);
            ?>
            <li class="nav-item">
                <a class="nav-link<?= $istAktiv ? ' active' : '' ?>"
                   href="<?= (string) Url::to($info[0]) ?>"<?= $istAktiv ? ' aria-current="page"' : '' ?>>
                    <?= h($info[1]) ?>
                </a>
            </li>
        <?php } ?>
    </ul>
</nav>
