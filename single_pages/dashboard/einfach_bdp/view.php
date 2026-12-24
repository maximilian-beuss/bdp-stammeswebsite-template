<?php
defined('C5_EXECUTE') or die('Access Denied.');

use Concrete\Core\Support\Facade\Url;
?>

<div class="ccm-dashboard-content-full">
    <div class="row g-3">
        <div class="col-md-6 col-lg-4">
            <div class="card h-100">
                <div class="card-body d-flex flex-column">
                    <h3 class="card-title h5"><?= t('Stamm') ?></h3>
                    <p class="small flex-grow-1"><?= t('Stammesname, Ort, Logo und Links in der Topbar einstellen.') ?></p>
                    <a class="btn btn-primary mt-auto" href="<?= (string) Url::to('/dashboard/einfach_bdp/stamm') ?>">
                        <?= t('Öffnen') ?>
                    </a>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-4">
            <div class="card h-100">
                <div class="card-body d-flex flex-column">
                    <h3 class="card-title h5"><?= t('Termine') ?></h3>
                    <p class="small flex-grow-1"><?= t('Termine des Stammeskalenders anlegen, ändern und löschen. Außerdem Feiertage und Schulferien.') ?></p>
                    <a class="btn btn-primary mt-auto" href="<?= (string) Url::to('/dashboard/einfach_bdp/termine') ?>">
                        <?= t('Öffnen') ?>
                    </a>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-4">
            <div class="card h-100">
                <div class="card-body d-flex flex-column">
                    <h3 class="card-title h5"><?= t('Jahresplanung') ?></h3>
                    <p class="small flex-grow-1"><?= t('Ideen sammeln, ins Jahr ziehen und als Entwürfe planen, bevor sie veröffentlicht werden.') ?></p>
                    <a class="btn btn-primary mt-auto" href="<?= (string) Url::to('/dashboard/einfach_bdp/planung') ?>">
                        <?= t('Öffnen') ?>
                    </a>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-6">
            <div class="card h-100">
                <div class="card-body d-flex flex-column">
                    <h3 class="card-title h5"><?= t('Kategorien & ICS-Abos') ?></h3>
                    <p class="small flex-grow-1"><?= t('Eigene Kategorien samt Farben anlegen, Standard-ICS steuern und zusätzliche Kalender-Abos erstellen.') ?></p>
                    <a class="btn btn-primary mt-auto" href="<?= (string) Url::to('/dashboard/einfach_bdp/kategorien') ?>">
                        <?= t('Öffnen') ?>
                    </a>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-6">
            <div class="card h-100">
                <div class="card-body d-flex flex-column">
                    <h3 class="card-title h5"><?= t('CalDAV-Zugänge') ?></h3>
                    <p class="small flex-grow-1"><?= t('App-Zugänge für Apple Kalender, Thunderbird und DAVx⁵ verwalten sowie den Server testen.') ?></p>
                    <a class="btn btn-primary mt-auto" href="<?= (string) Url::to('/dashboard/einfach_bdp/caldav') ?>">
                        <?= t('Öffnen') ?>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
