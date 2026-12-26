<?php

namespace Concrete\Package\EinfachBdp\Block\BdPKacheln;

defined('C5_EXECUTE') or die('Access Denied.');

use Concrete\Core\Block\BlockController;
use Concrete\Core\Page\Page;
use Concrete\Core\Page\PageList;
use Concrete\Package\EinfachBdp\Block\BdPAbschnitt\Controller as AbschnittController;
use EinfachBdP\Platzhalter;
use EinfachBdP\Werkzeug;

/**
 * Kacheln mit Bild, Titel, Text, Ziel sowie optionaler Sektions-
 * überschrift, Fläche, Ikon und Seitenrahmen.
 */
class Controller extends BlockController
{
    protected $btTable = 'btBdPKacheln';
    protected $btInterfaceWidth = 780;
    protected $btInterfaceHeight = 680;
    protected $btCacheBlockRecord = true;
    protected $btCacheBlockOutput = false;
    protected $btDefaultSet = 'einfach_bdp';

    public function getBlockTypeName()
    {
        return t('Kacheln');
    }

    public function getBlockTypeDescription()
    {
        return t('Kacheln mit Bild, Titel und Text. Optional mit Überschrift und Fläche — automatisch aus Unterseiten/Berichten oder frei zusammengestellt.');
    }

    public function add()
    {
        $seite = Page::getCurrentPage();
        $istStart = is_object($seite) && !$seite->isError() && $seite->isHomePage();

        $this->set('ueberschrift', '');
        $this->set('ebene', 'h2');
        $this->set('strich', 1);
        $this->set('einleitung', '');
        $this->set('flaeche', 'weiss');
        $this->set('ikon', '');
        $this->set('rahmen', $istStart ? 1 : 0);
        $this->set('quelle', 'unterseiten');
        $this->set('elternID', 0);
        $this->set('spalten', 'auto');
        $this->set('zeigeBild', 1);
        $this->set('zeigeText', 1);
        $this->set('knopfText', 'Mehr erfahren');
        $this->set('kachelListe', []);
        $this->set('ikonGruppen', AbschnittController::IKONS);
    }

    public function edit()
    {
        $this->set('kachelListe', Werkzeug::liste($this->kacheln));
        $this->set('ikonGruppen', AbschnittController::IKONS);
        $this->set('strich', $this->strich === null ? 1 : (int) $this->strich);
        $this->set('rahmen', (int) ($this->rahmen ?? 0));
    }

    public function view()
    {
        $seite = Page::getCurrentPage();

        if ($this->quelle === 'manuell') {
            $liste = $this->ausListe();
        } elseif ($this->quelle === 'berichte') {
            $liste = Werkzeug::berichte();
        } else {
            $liste = $this->ausUnterseiten();
        }

        $themeObj = is_object($seite) && !$seite->isError() ? $seite->getCollectionThemeObject() : null;
        $themePfad = is_object($themeObj) ? $themeObj->getThemeURL() : DIR_REL . '/packages/einfach_bdp/themes/einfach_bdp';
        $ikon = (string) ($this->ikon ?? '');

        $this->set('ueberschriftText', Platzhalter::ersetze((string) ($this->ueberschrift ?? ''), $seite));
        $this->set('ebene', in_array($this->ebene ?? '', ['h2', 'h3', 'keine'], true) ? $this->ebene : 'h2');
        $this->set('strich', $this->strich === null ? 1 : (int) $this->strich);
        $this->set('einleitungText', trim((string) ($this->einleitung ?? '')));
        $this->set('flaeche', (string) ($this->flaeche ?? 'weiss'));
        $this->set('rahmen', (int) ($this->rahmen ?? 0));
        $this->set('ikonUrl', isset(AbschnittController::ikonListe()[$ikon])
            ? $themePfad . '/images/ikons/blau/' . $ikon . '.svg'
            : '');
        $this->set('kachelListe', $liste);
    }

    protected function ausUnterseiten()
    {
        $elternID = (int) $this->elternID;

        if ($elternID < 1) {
            $seite = Page::getCurrentPage();
            if (!is_object($seite) || $seite->isError()) {
                return [];
            }
            $elternID = (int) $seite->getCollectionID();
        }

        $liste = new PageList();
        $liste->filterByParentID($elternID);
        $liste->sortByDisplayOrder();

        $kacheln = [];
        $sindBerichte = true;

        foreach ($liste->getResults() as $kind) {
            if ($kind->getAttribute('exclude_nav') || $kind->isSystemPage()) {
                continue;
            }

            if ($kind->getPageTypeHandle() !== 'bericht') {
                $sindBerichte = false;
            }

            $kacheln[] = Werkzeug::berichtDaten($kind);
        }

        if ($sindBerichte && count($kacheln) > 1) {
            usort($kacheln, static function (array $a, array $b) {
                return $b['zeitstempel'] <=> $a['zeitstempel'];
            });
        }

        return $kacheln;
    }

    protected function ausListe()
    {
        $kacheln = [];

        foreach (Werkzeug::liste($this->kacheln) as $k) {
            $titel = trim(Werkzeug::feld($k, 'titel'));
            if ($titel === '') {
                continue;
            }

            $kacheln[] = [
                'titel' => $titel,
                'text' => trim(Werkzeug::feld($k, 'text')),
                'ziel' => Werkzeug::link(trim(Werkzeug::feld($k, 'ziel'))),
                'bild' => Werkzeug::bildUrl(Werkzeug::feld($k, 'bildfID', 0)),
                'etikett' => trim(Werkzeug::feld($k, 'etikett')),
                'knopfText' => trim(Werkzeug::feld($k, 'knopfText')),
            ];
        }

        return $kacheln;
    }

    public function getSearchableContent()
    {
        $teile = [(string) ($this->ueberschrift ?? ''), (string) ($this->einleitung ?? '')];
        foreach (Werkzeug::liste($this->kacheln) as $k) {
            $teile[] = Werkzeug::feld($k, 'titel') . ' ' . Werkzeug::feld($k, 'text');
        }

        return trim(implode(' ', $teile));
    }

    public function save($daten)
    {
        $quelle = $daten['quelle'] ?? 'unterseiten';
        if (!in_array($quelle, ['unterseiten', 'berichte', 'manuell'], true)) {
            $quelle = 'unterseiten';
        }

        parent::save([
            'ueberschrift' => trim((string) ($daten['ueberschrift'] ?? '')),
            'ebene' => in_array($daten['ebene'] ?? '', ['h2', 'h3', 'keine'], true) ? $daten['ebene'] : 'h2',
            'strich' => empty($daten['strich']) ? 0 : 1,
            'einleitung' => trim((string) ($daten['einleitung'] ?? '')),
            'flaeche' => in_array($daten['flaeche'] ?? '', ['weiss', 'gedaempft', 'sand', 'gelb', 'blau'], true)
                ? $daten['flaeche'] : 'weiss',
            'ikon' => isset(AbschnittController::ikonListe()[$daten['ikon'] ?? '']) ? $daten['ikon'] : '',
            'rahmen' => empty($daten['rahmen']) ? 0 : 1,
            'quelle' => $quelle,
            'kacheln' => Werkzeug::listeSpeichern($daten['kacheln'] ?? [], ['titel']),
            'elternID' => max(0, (int) ($daten['elternID'] ?? 0)),
            'spalten' => in_array($daten['spalten'] ?? '', ['auto', '2', '3', '4'], true)
                ? $daten['spalten'] : 'auto',
            'zeigeBild' => empty($daten['zeigeBild']) ? 0 : 1,
            'zeigeText' => empty($daten['zeigeText']) ? 0 : 1,
            'knopfText' => trim((string) ($daten['knopfText'] ?? '')),
        ]);
    }
}
