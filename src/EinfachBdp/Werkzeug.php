<?php

namespace EinfachBdP;

defined('C5_EXECUTE') or die('Access Denied.');

/**
 * Kleinkram, den mehrere Blöcke brauchen.
 */
class Werkzeug
{
    /**
     * Katalog der CD-Ikons (Kürzel → Name), gruppiert nach Themen.
     * Liegt zentral hier statt in einem Block-Controller, damit alle
     * Blöcke per Autoloading darauf zugreifen können.
     */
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

    /** Alle Ikonkürzel in einer flachen Liste. */
    public static function ikonListe(): array
    {
        $alle = [];
        foreach (self::IKONS as $gruppe) {
            foreach ($gruppe as $kuerzel => $name) {
                $alle[$kuerzel] = $name;
            }
        }

        return $alle;
    }

    /**
     * Liest eine als JSON abgelegte Liste aus einem Blockfeld.
     *
     * Gibt immer ein Array zurück, auch wenn das Feld leer, kaputt oder
     * gar kein Array ist. Ein Blockview darf an einem verunglückten
     * JSON nicht sterben — im schlimmsten Fall zeigt er nichts.
     */
    public static function liste($json)
    {
        if (!is_string($json) || trim($json) === '') {
            return [];
        }

        $daten = json_decode($json, true);

        return is_array($daten) ? array_values($daten) : [];
    }

    /**
     * Schreibt eine Liste zurück. Leere Zeilen fliegen raus, damit ein
     * versehentlich hinzugefügtes und nicht ausgefülltes Feld nicht als
     * Geisterelement in der Ausgabe landet.
     */
    public static function listeSpeichern($werte, array $pflichtfelder = [])
    {
        if (is_string($werte)) {
            $werte = json_decode($werte, true);
        }
        if (!is_array($werte)) {
            return '[]';
        }

        $sauber = [];
        foreach ($werte as $zeile) {
            if (!is_array($zeile)) {
                continue;
            }

            $leer = true;
            foreach ($pflichtfelder ?: array_keys($zeile) as $feld) {
                if (isset($zeile[$feld]) && trim((string) $zeile[$feld]) !== '') {
                    $leer = false;
                    break;
                }
            }
            if (!$leer) {
                $sauber[] = $zeile;
            }
        }

        return json_encode($sauber, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Wert aus einer Listenzeile holen, ohne bei fehlendem Schlüssel zu
     * meckern.
     */
    public static function feld(array $zeile, $name, $ersatz = '')
    {
        return isset($zeile[$name]) ? (string) $zeile[$name] : $ersatz;
    }

    /**
     * Löst ein Linkziel aus einem Blockfeld auf.
     *
     * Warum das nötig ist: Ein Feld wie „Knopf: Ziel“ enthält oft einen
     * seiteninternen Verweis. Ihn als fertigen Pfad zu speichern geht
     * schief, sobald die Installation in einem Unterverzeichnis liegt
     * oder die Seite verschoben wird. Concrete kennt dafür Platzhalter:
     *
     *   {CCM:BASE_URL}/pfad   Basispfad der Installation davor
     *   {CCM:CID_42}          Link auf die Seite mit der ID 42
     *   {CCM:FID_7}           Link auf eine Datei
     *
     * LinkAbstractor löst sie beim Ausliefern auf. Steht kein
     * Platzhalter drin, wird nichts angefasst — externe Adressen,
     * mailto: und tel: bleiben unverändert.
     */
    public static function link($ziel)
    {
        $ziel = (string) $ziel;

        if ($ziel === '' || strpos($ziel, '{CCM:') === false) {
            return $ziel;
        }

        return \Concrete\Core\Editor\LinkAbstractor::translateFrom($ziel);
    }

    /**
     * Wandelt eine Datei-ID in eine URL. Gibt '' zurück, wenn die Datei
     * gelöscht wurde — das passiert im Dateimanager schneller, als man
     * denkt, und darf keine kaputten <img> hinterlassen.
     */
    public static function bildUrl($fID)
    {
        $fID = (int) $fID;
        if ($fID < 1) {
            return '';
        }

        $datei = \Concrete\Core\File\File::getByID($fID);
        if (!is_object($datei)) {
            return '';
        }

        $version = $datei->getApprovedVersion();

        return is_object($version) ? (string) $version->getURL() : '';
    }

    /**
     * Gibt die URL des hochgeladenen Stammeslogos aus dem globalen Bereich
     * „Kopfzeile“ zurück — oder $fallback, falls kein eigenes Logo gewählt ist.
     */
    public static function stammeslogoUrl($fallback = '')
    {
        $stack = \Concrete\Core\Page\Stack\Stack::getByName('Kopfzeile');
        if (is_object($stack) && !$stack->isError()) {
            foreach ($stack->getBlocks(STACKS_AREA_NAME) as $bl) {
                if ($bl->getBlockTypeHandle() === 'bdp_kopfzeile') {
                    $ctrl = $bl->getController();
                    $url = self::bildUrl((int) ($ctrl->logoDateifID ?? 0));
                    if ($url !== '') {
                        return $url;
                    }
                    break;
                }
            }
        }

        return (string) $fallback;
    }

    /**
     * Datei-Objekt zur ID, oder null. Für Blöcke, die neben der URL auch
     * Maße oder den Titel brauchen.
     */
    public static function datei($fID)
    {
        $fID = (int) $fID;
        if ($fID < 1) {
            return null;
        }

        $datei = \Concrete\Core\File\File::getByID($fID);
        if (!is_object($datei)) {
            return null;
        }

        $version = $datei->getApprovedVersion();

        return is_object($version) ? $version : null;
    }

    /**
     * Formatiert ein Datum auf Deutsch („15. Oktober 2026").
     *
     * Akzeptiert ein DateTimeInterface oder einen Datums-String.
     * Gibt ['text' => '15. Oktober 2026', 'iso' => '2026-10-15', 'ts' => 1792015200]
     * zurück, oder leere Werte, wenn kein gültiges Datum vorliegt.
     */
    public static function datumDeutsch($wert)
    {
        $ts = 0;

        if ($wert instanceof \DateTimeInterface) {
            $ts = $wert->getTimestamp();
        } elseif (is_string($wert) && trim($wert) !== '') {
            $parsed = strtotime($wert);
            if ($parsed !== false) {
                $ts = $parsed;
            }
        }

        if ($ts <= 0) {
            return ['text' => '', 'iso' => '', 'ts' => 0];
        }

        $monate = [
            1 => 'Januar', 2 => 'Februar', 3 => 'März', 4 => 'April',
            5 => 'Mai', 6 => 'Juni', 7 => 'Juli', 8 => 'August',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Dezember',
        ];

        $tag = (int) date('j', $ts);
        $monat = $monate[(int) date('n', $ts)] ?? '';
        $jahr = date('Y', $ts);

        return [
            'text' => $tag . '. ' . $monat . ' ' . $jahr,
            'iso' => date('Y-m-d', $ts),
            'ts' => $ts,
        ];
    }

    /**
     * Liest die Berichts-/Kacheldaten einer Seite aus.
     *
     * Unterstützt sowohl die Berichts-Attribute (berichtsdatum,
     * kurzbeschreibung, Vorschaubild) als auch die normalen
     * Seiten-Attribute (seiten_bild, cDescription, gruppe_stufe).
     */
    public static function berichtDaten(\Concrete\Core\Page\Page $seite)
    {
        $bild = $seite->getAttribute('Vorschaubild');
        if (!is_object($bild)) {
            $bild = $seite->getAttribute('vorschaubild');
        }
        if (!is_object($bild)) {
            $bild = $seite->getAttribute('seiten_bild');
        }
        if (!is_object($bild)) {
            $bild = $seite->getAttribute('thumbnail');
        }

        $bildUrl = '';
        if (is_object($bild)) {
            if (method_exists($bild, 'getURL')) {
                $bildUrl = (string) $bild->getURL();
            } elseif (method_exists($bild, 'getApprovedVersion')) {
                $v = $bild->getApprovedVersion();
                if (is_object($v)) {
                    $bildUrl = (string) $v->getURL();
                }
            }
        }

        $text = trim((string) $seite->getAttribute('kurzbeschreibung'));
        if ($text === '') {
            $text = trim((string) $seite->getCollectionDescription());
        }

        $rohDatum = $seite->getAttribute('berichtsdatum');
        if (!$rohDatum && $seite->getPageTypeHandle() === 'bericht') {
            $rohDatum = $seite->getCollectionDatePublic();
        }
        $datum = self::datumDeutsch($rohDatum);

        $etikett = trim((string) $seite->getAttribute('gruppe_stufe'));
        if ($etikett === '' && $datum['text'] !== '') {
            $etikett = $datum['text'];
        }

        return [
            'titel' => (string) $seite->getCollectionName(),
            'text' => $text,
            'ziel' => (string) $seite->getCollectionLink(),
            'bild' => $bildUrl,
            'etikett' => $etikett,
            'datum' => $datum['text'],
            'datumIso' => $datum['iso'],
            'zeitstempel' => $datum['ts'] > 0 ? $datum['ts'] : (int) strtotime((string) $seite->getCollectionDatePublic()),
        ];
    }

    /**
     * Holt alle veröffentlichten Berichte (Seitentyp „bericht"),
     * absteigend nach Berichtsdatum sortiert.
     *
     * @param int $limit 0 = alle
     * @return array Liste aus berichtDaten()-Arrays
     */
    public static function berichte($limit = 0)
    {
        $liste = new \Concrete\Core\Page\PageList();
        $liste->filterByPageTypeHandle('bericht');
        $liste->filterByExcludePageList(false);

        $eintraege = [];

        foreach ($liste->getResults() as $seite) {
            if (!is_object($seite) || $seite->isError() || $seite->isSystemPage()) {
                continue;
            }
            $eintraege[] = self::berichtDaten($seite);
        }

        usort($eintraege, static function (array $a, array $b) {
            return $b['zeitstempel'] <=> $a['zeitstempel'];
        });

        if ($limit > 0) {
            return array_slice($eintraege, 0, $limit);
        }

        return $eintraege;
    }

    /**
     * Gibt den eingestellten Standard-Farbschema-Modus zurück.
     * Mögliche Werte: 'auto' (Gerätestandard), 'hell', 'dunkel'.
     */
    public static function farbschemaModus(): string
    {
        $config = \Concrete\Core\Support\Facade\Application::getFacadeApplication()->make('config');
        $modus = (string) $config->get('einfach_bdp.farbschema.modus', 'auto');

        return in_array($modus, ['auto', 'hell', 'dunkel'], true) ? $modus : 'auto';
    }

    /**
     * Ob Besucher*innen das Farbschema selbstständig überschreiben dürfen.
     */
    public static function farbschemaNutzerWechselAktiv(): bool
    {
        $config = \Concrete\Core\Support\Facade\Application::getFacadeApplication()->make('config');

        return (bool) $config->get('einfach_bdp.farbschema.nutzer_wechsel', true);
    }

    /**
     * Ob der überschreibende Dunkelmodus-Umschalter in der Fußzeile
     * angezeigt werden soll.
     */
    public static function farbschemaUmschalterAktiv(): bool
    {
        if (!self::farbschemaNutzerWechselAktiv()) {
            return false;
        }
        $config = \Concrete\Core\Support\Facade\Application::getFacadeApplication()->make('config');

        return (bool) $config->get('einfach_bdp.farbschema.umschalter', true);
    }

    /**
     * Ob das kompakte Sonne/Mond/Gerät-Symbol oben rechts in der
     * Kopfzeile (Topbar) angezeigt werden soll.
     */
    public static function farbschemaKopfUmschalterAktiv(): bool
    {
        if (!self::farbschemaNutzerWechselAktiv()) {
            return false;
        }
        $config = \Concrete\Core\Support\Facade\Application::getFacadeApplication()->make('config');

        return (bool) $config->get('einfach_bdp.farbschema.kopf_umschalter', true);
    }

    /**
     * HTML des animierten Sonne/Mond/Gerät-Umschalters für die Topbar.
     */
    public static function farbschemaKopfUmschalterHtml(): string
    {
        if (!self::farbschemaKopfUmschalterAktiv()) {
            return '';
        }

        $titel = h(t('Farbschema umschalten'));

        return '<button type="button" class="bdp-farbknopf" data-farbschema-zyklus aria-label="' . $titel . '" title="' . $titel . '">'
            . '<span class="bdp-farbknopf__rahmen" aria-hidden="true">'
            . '<svg class="bdp-farbknopf__ikon" data-farbicon="auto" viewBox="0 0 24 24" width="15" height="15" focusable="false">'
            . '<path d="M4 6a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-5v2h3v2H8v-2h3v-2H6a2 2 0 0 1-2-2V6zm2 0v9h12V6H6z"/>'
            . '</svg>'
            . '<svg class="bdp-farbknopf__ikon" data-farbicon="hell" viewBox="0 0 24 24" width="15" height="15" focusable="false">'
            . '<path d="M12 7a5 5 0 1 1 0 10 5 5 0 0 1 0-10zm0-5h2v3h-2V2zm0 17h2v3h-2v-3zM2 11h3v2H2v-2zm17 0h3v2h-3v-2zM4.22 5.64l1.42-1.42 2.12 2.12-1.42 1.42-2.12-2.12zm12.02 12.02 1.42-1.42 2.12 2.12-1.42 1.42-2.12-2.12zM18.36 4.22l1.42 1.42-2.12 2.12-1.42-1.42 2.12-2.12zM6.34 16.24l1.42 1.42-2.12 2.12-1.42-1.42 2.12-2.12z"/>'
            . '</svg>'
            . '<svg class="bdp-farbknopf__ikon" data-farbicon="dunkel" viewBox="0 0 24 24" width="15" height="15" focusable="false">'
            . '<path d="M14.75 2.04A10 10 0 1 0 21.96 14.75 8 8 0 0 1 14.75 2.04z"/>'
            . '</svg>'
            . '</span>'
            . '</button>';
    }

    /**
     * HTML des kompakten Dunkelmodus-Umschalters für die Fußzeile.
     */
    public static function farbschemaUmschalterHtml(): string
    {
        if (!self::farbschemaUmschalterAktiv()) {
            return '';
        }

        $label = h(t('Farbschema wählen'));
        $tAuto = h(t('Auto'));
        $tHell = h(t('Hell'));
        $tDunkel = h(t('Dunkel'));
        $aAuto = h(t('Gerätestandard verwenden'));
        $aHell = h(t('Helles Design verwenden'));
        $aDunkel = h(t('Dunkles Design verwenden'));

        return '<div class="bdp-farbwahl" role="group" aria-label="' . $label . '" data-farbschema-umschalter>'
            . '<button type="button" class="bdp-farbwahl__knopf" data-farbschema-wahl="auto" aria-pressed="true" title="' . $aAuto . '">'
            . '<svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true" focusable="false">'
            . '<path d="M4 6a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-5v2h3v2H8v-2h3v-2H6a2 2 0 0 1-2-2V6zm2 0v9h12V6H6z"/>'
            . '</svg><span>' . $tAuto . '</span></button>'
            . '<button type="button" class="bdp-farbwahl__knopf" data-farbschema-wahl="hell" aria-pressed="false" title="' . $aHell . '">'
            . '<svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true" focusable="false">'
            . '<path d="M12 7a5 5 0 1 1 0 10 5 5 0 0 1 0-10zm0-5h2v3h-2V2zm0 17h2v3h-2v-3zM2 11h3v2H2v-2zm17 0h3v2h-3v-2zM4.22 5.64l1.42-1.42 2.12 2.12-1.42 1.42-2.12-2.12zm12.02 12.02 1.42-1.42 2.12 2.12-1.42 1.42-2.12-2.12zM18.36 4.22l1.42 1.42-2.12 2.12-1.42-1.42 2.12-2.12zM6.34 16.24l1.42 1.42-2.12 2.12-1.42-1.42 2.12-2.12z"/>'
            . '</svg><span>' . $tHell . '</span></button>'
            . '<button type="button" class="bdp-farbwahl__knopf" data-farbschema-wahl="dunkel" aria-pressed="false" title="' . $aDunkel . '">'
            . '<svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true" focusable="false">'
            . '<path d="M14.75 2.04A10 10 0 1 0 21.96 14.75 8 8 0 0 1 14.75 2.04z"/>'
            . '</svg><span>' . $tDunkel . '</span></button>'
            . '</div>';
    }
}
