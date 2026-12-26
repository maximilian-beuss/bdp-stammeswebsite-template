<?php

namespace Concrete\Package\EinfachBdp\Block\BdPAbschnitt;

defined('C5_EXECUTE') or die('Access Denied.');

use Concrete\Core\Block\BlockController;
use Concrete\Core\Editor\LinkAbstractor;
use Concrete\Core\Page\Page;
use EinfachBdP\Platzhalter;
use EinfachBdP\Werkzeug;

/**
 * Ein Abschnitt: Überschrift, optionaler Einleitungstext, Fließtext,
 * Bild und optionale Aktionsknöpfe.
 *
 * Mit aktiviertem „Seitenrahmen“ bringt der Abschnitt seine eigene
 * volle Sektion samt .container mit und eignet sich damit direkt für
 * vollflächige Bereiche wie die Startseite — ganz ohne eigenes HTML.
 */
class Controller extends BlockController
{
    protected $btTable = 'btBdPAbschnitt';
    protected $btInterfaceWidth = 740;
    protected $btInterfaceHeight = 640;
    protected $btCacheBlockRecord = true;
    protected $btCacheBlockOutput = false;
    protected $btDefaultSet = 'einfach_bdp';

    const IKONS = [
        'unterwegs' => [
            'kompass' => 'Kompass',
            'karte' => 'Karte',
            'rucksack' => 'Rucksack',
            'angekommen' => 'Angekommen',
            'pfeile' => 'Pfeile',
        ],
        'lager' => [
            'kohte' => 'Kohte',
            'feuer' => 'Feuer',
            'feuerkreis' => 'Feuerkreis',
            'kessel' => 'Kessel',
            'lampe' => 'Lampe',
            'flasche' => 'Flasche',
            'koschi' => 'Kochgeschirr',
        ],
        'stamm' => [
            'halstuch' => 'Halstuch',
            'girlande' => 'Girlande',
            'affe' => 'Affe (Rucksackrolle)',
            'blatt' => 'Blatt',
            'wald' => 'Wald',
        ],
        'zeichen' => [
            'ausrufezeichen' => 'Ausrufezeichen',
            'instagram' => 'Instagram',
        ],
    ];

    const KNOPF_STILE = [
        'btn' => 'Blau (Standard)',
        'btn--gelb' => 'Gelb',
        'btn--hell' => 'Weiß',
        'btn--linie' => 'Umriss',
    ];

    /** Alle Ikonkürzel in einer flachen Liste. */
    public static function ikonListe()
    {
        $alle = [];
        foreach (self::IKONS as $gruppe) {
            foreach ($gruppe as $kuerzel => $name) {
                $alle[$kuerzel] = $name;
            }
        }

        return $alle;
    }

    public function getBlockTypeName()
    {
        return t('Abschnitt');
    }

    public function getBlockTypeDescription()
    {
        return t('Überschrift, Einleitung, Text, optionales Bild und Aktionsknöpfe als Abschnitt, wahlweise auf farbiger Fläche.');
    }

    public function add()
    {
        $seite = Page::getCurrentPage();
        $istStart = is_object($seite) && !$seite->isError() && $seite->isHomePage();

        $this->set('ueberschrift', '');
        $this->set('ebene', 'h2');
        $this->set('strich', 1);
        $this->set('einleitung', '');
        $this->set('text', '');
        $this->set('knoepfe', '[]');
        $this->set('rahmen', $istStart ? 1 : 0);
        $this->set('flaeche', 'weiss');
        $this->set('ikon', '');
        $this->set('ankerName', '');
        $this->set('bildfID', 0);
        $this->set('bildText', '');
        $this->set('bildStil', 'kein');
        $this->maskeVorbereiten('');
    }

    public function edit()
    {
        $this->maskeVorbereiten(LinkAbstractor::translateFromEditMode($this->text));
    }

    protected function maskeVorbereiten($text)
    {
        $this->set('textFuerEditor', $text);
        $this->set('bildDatei', Werkzeug::datei($this->bildfID));
        $this->set('ikonGruppen', self::IKONS);
        $this->set('knopfListe', Werkzeug::liste($this->knoepfe ?? '[]'));
        $this->set('knopfStile', self::KNOPF_STILE);
        $this->set('strich', $this->strich === null ? 1 : (int) $this->strich);
        $this->set('rahmen', (int) ($this->rahmen ?? 0));
    }

    public function view()
    {
        $seite = Page::getCurrentPage();

        $this->set('ueberschriftText', Platzhalter::ersetze($this->ueberschrift, $seite));
        $this->set('einleitungText', trim((string) ($this->einleitung ?? '')));
        $this->set('textHtml', LinkAbstractor::translateFrom($this->text));
        $this->set('strich', $this->strich === null ? 1 : (int) $this->strich);
        $this->set('rahmen', (int) ($this->rahmen ?? 0));

        $knoepfe = [];
        foreach (Werkzeug::liste($this->knoepfe ?? '[]') as $k) {
            $label = trim(Werkzeug::feld($k, 'text'));
            $ziel = Werkzeug::link(trim(Werkzeug::feld($k, 'ziel')));
            if ($label === '' || $ziel === '') {
                continue;
            }
            $stil = Werkzeug::feld($k, 'stil', 'btn');
            if (!isset(self::KNOPF_STILE[$stil])) {
                $stil = 'btn';
            }
            $knoepfe[] = [
                'text' => $label,
                'ziel' => $ziel,
                'stil' => $stil,
            ];
        }
        $this->set('knopfListe', $knoepfe);

        $datei = Werkzeug::datei($this->bildfID);

        $this->set('bildUrl', $datei ? (string) $datei->getURL() : '');
        $this->set('bildBreite', $datei ? (int) $datei->getAttribute('width') : 0);
        $this->set('bildHoehe', $datei ? (int) $datei->getAttribute('height') : 0);

        $themeObj = is_object($seite) && !$seite->isError() ? $seite->getCollectionThemeObject() : null;
        $themePfad = is_object($themeObj) ? $themeObj->getThemeURL() : DIR_REL . '/packages/einfach_bdp/themes/einfach_bdp';
        $ikon = (string) $this->ikon;
        $this->set('ikonUrl', isset(self::ikonListe()[$ikon])
            ? $themePfad . '/images/ikons/blau/' . $ikon . '.svg'
            : '');
    }

    public function getSearchableContent()
    {
        return trim($this->ueberschrift . ' ' . (string) ($this->einleitung ?? '') . ' ' . strip_tags((string) $this->text));
    }

    public function save($daten)
    {
        $anker = strtolower(trim((string) ($daten['ankerName'] ?? '')));
        $anker = preg_replace('/[^a-z0-9\-]/', '-', $anker);
        $anker = trim(preg_replace('/-+/', '-', $anker), '-');

        $knoepfeRoh = [];
        foreach ((array) ($daten['knoepfe'] ?? []) as $k) {
            if (!is_array($k)) {
                continue;
            }
            $stil = (string) ($k['stil'] ?? 'btn');
            if (!isset(self::KNOPF_STILE[$stil])) {
                $stil = 'btn';
            }
            $knoepfeRoh[] = [
                'text' => trim((string) ($k['text'] ?? '')),
                'ziel' => trim((string) ($k['ziel'] ?? '')),
                'stil' => $stil,
            ];
        }

        parent::save([
            'ueberschrift' => trim((string) ($daten['ueberschrift'] ?? '')),
            'ebene' => in_array($daten['ebene'] ?? '', ['h2', 'h3', 'keine'], true) ? $daten['ebene'] : 'h2',
            'strich' => empty($daten['strich']) ? 0 : 1,
            'einleitung' => trim((string) ($daten['einleitung'] ?? '')),
            'text' => LinkAbstractor::translateTo((string) ($daten['text'] ?? '')),
            'knoepfe' => Werkzeug::listeSpeichern($knoepfeRoh, ['text', 'ziel']),
            'rahmen' => empty($daten['rahmen']) ? 0 : 1,
            'flaeche' => in_array($daten['flaeche'] ?? '', ['weiss', 'gedaempft', 'sand', 'gelb', 'blau'], true)
                ? $daten['flaeche'] : 'weiss',
            'ikon' => isset(self::ikonListe()[$daten['ikon'] ?? '']) ? $daten['ikon'] : '',
            'ankerName' => mb_substr($anker, 0, 80),
            'bildfID' => (int) ($daten['bildfID'] ?? 0),
            'bildText' => trim((string) ($daten['bildText'] ?? '')),
            'bildStil' => in_array($daten['bildStil'] ?? '', ['kein', 'links', 'rechts', 'oben', 'unten'], true)
                ? $daten['bildStil'] : 'kein',
        ]);
    }
}
