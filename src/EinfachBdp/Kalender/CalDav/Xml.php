<?php

namespace EinfachBdP\Kalender\CalDav;

defined('C5_EXECUTE') or die('Access Denied.');

use Sabre\Xml\Service as XmlService;

/**
 * XML-Helfer für WebDAV / CalDAV (PROPFIND, PROPPATCH, REPORT,
 * 207 Multi-Status).
 *
 * Parsen erfolgt über DOMDocument mit deaktivierter Entitäten-Auflösung
 * (XXE-Schutz); Serialisierung über das mitgelieferte sabre/xml.
 */
class Xml
{
    const NS_DAV = 'DAV:';
    const NS_CALDAV = 'urn:ietf:params:xml:ns:caldav';
    const NS_CS = 'http://calendarserver.org/ns/';
    const NS_ICAL = 'http://apple.com/ns/ical/';

    const NAMESPACES = [
        self::NS_DAV => 'd',
        self::NS_CALDAV => 'cal',
        self::NS_CS => 'cs',
        self::NS_ICAL => 'ical',
    ];

    /**
     * Lädt einen XML-Rumpf sicher als DOMDocument.
     *
     * @return \DOMDocument|null
     */
    protected static function ladeDom($xmlBody)
    {
        $xmlBody = trim((string) $xmlBody);
        if ($xmlBody === '') {
            return null;
        }

        // XXE-Prävention: keine DTDs / externen Entitäten erlauben
        if (stripos($xmlBody, '<!DOCTYPE') !== false || stripos($xmlBody, '<!ENTITY') !== false) {
            return null;
        }

        $dom = new \DOMDocument('1.0', 'UTF-8');
        $vorher = libxml_use_internal_errors(true);
        $ok = $dom->loadXML($xmlBody, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($vorher);

        return $ok ? $dom : null;
    }

    /**
     * @return array{modus:string,props:array<string,bool>}
     */
    public static function parsePropfind($xmlBody)
    {
        $dom = self::ladeDom($xmlBody);
        if (!$dom || !$dom->documentElement) {
            return ['modus' => 'allprop', 'props' => []];
        }

        $modus = 'allprop';
        $props = [];

        foreach ($dom->documentElement->childNodes as $kind) {
            if (!($kind instanceof \DOMElement)) {
                continue;
            }
            if ($kind->localName === 'propname') {
                return ['modus' => 'propname', 'props' => []];
            }
            if ($kind->localName === 'allprop') {
                $modus = 'allprop';
            } elseif ($kind->localName === 'prop') {
                $modus = 'prop';
                foreach ($kind->childNodes as $prop) {
                    if ($prop instanceof \DOMElement) {
                        $props['{' . $prop->namespaceURI . '}' . $prop->localName] = true;
                    }
                }
            }
        }

        return ['modus' => $modus, 'props' => $props];
    }

    /**
     * @return array<string, string>
     */
    public static function parseProppatch($xmlBody)
    {
        $dom = self::ladeDom($xmlBody);
        if (!$dom || !$dom->documentElement) {
            return [];
        }

        $ergebnis = [];
        foreach ($dom->documentElement->childNodes as $aktion) {
            if (!($aktion instanceof \DOMElement)) {
                continue;
            }
            if ($aktion->localName !== 'set' && $aktion->localName !== 'remove') {
                continue;
            }
            foreach ($aktion->childNodes as $propWrap) {
                if (!($propWrap instanceof \DOMElement) || $propWrap->localName !== 'prop') {
                    continue;
                }
                foreach ($propWrap->childNodes as $prop) {
                    if ($prop instanceof \DOMElement) {
                        $ergebnis['{' . $prop->namespaceURI . '}' . $prop->localName] = trim((string) $prop->textContent);
                    }
                }
            }
        }

        return $ergebnis;
    }

    /**
     * @return array{typ:string,modus:string,props:array<string,bool>,hrefs:string[],von:string|null,bis:string|null}
     */
    public static function parseReport($xmlBody)
    {
        $ergebnis = [
            'typ' => 'other',
            'modus' => 'prop',
            'props' => [],
            'hrefs' => [],
            'von' => null,
            'bis' => null,
        ];

        $dom = self::ladeDom($xmlBody);
        if (!$dom || !$dom->documentElement) {
            return $ergebnis;
        }

        $wurzel = $dom->documentElement;
        if ($wurzel->localName === 'calendar-multiget') {
            $ergebnis['typ'] = 'calendar-multiget';
        } elseif ($wurzel->localName === 'calendar-query') {
            $ergebnis['typ'] = 'calendar-query';
        }

        foreach ($wurzel->childNodes as $kind) {
            if (!($kind instanceof \DOMElement)) {
                continue;
            }
            if ($kind->localName === 'allprop') {
                $ergebnis['modus'] = 'allprop';
            } elseif ($kind->localName === 'prop') {
                foreach ($kind->childNodes as $prop) {
                    if ($prop instanceof \DOMElement) {
                        $ergebnis['props']['{' . $prop->namespaceURI . '}' . $prop->localName] = true;
                    }
                }
            } elseif ($kind->localName === 'href') {
                $href = trim((string) $kind->textContent);
                if ($href !== '') {
                    $ergebnis['hrefs'][] = $href;
                }
            }
        }

        if ($ergebnis['typ'] === 'calendar-query') {
            $zeitraeume = $dom->getElementsByTagNameNS(self::NS_CALDAV, 'time-range');
            if ($zeitraeume->length > 0) {
                $tr = $zeitraeume->item(0);
                if ($tr instanceof \DOMElement) {
                    $ergebnis['von'] = self::parseCalDavZeit($tr->getAttribute('start'));
                    $ergebnis['bis'] = self::parseCalDavZeit($tr->getAttribute('end'));
                }
            }
        }

        return $ergebnis;
    }

    protected static function parseCalDavZeit($wert)
    {
        $wert = trim((string) $wert);
        if (!preg_match('/^(\d{4})(\d{2})(\d{2})T(\d{2})(\d{2})(\d{2})(Z?)$/', $wert, $m)) {
            return null;
        }

        $tzBerlin = new \DateTimeZone('Europe/Berlin');
        $tzQuelle = $m[7] === 'Z' ? new \DateTimeZone('UTC') : $tzBerlin;
        $dt = new \DateTimeImmutable(
            $m[1] . '-' . $m[2] . '-' . $m[3] . ' ' . $m[4] . ':' . $m[5] . ':' . $m[6],
            $tzQuelle
        );

        return $dt->setTimezone($tzBerlin)->format('Y-m-d H:i:s');
    }

    /**
     * Erzeugt einen vollständigen 207 Multi-Status-XML-String.
     */
    public static function multistatus(array $antworten)
    {
        $service = new XmlService();
        $service->namespaceMap = self::NAMESPACES;

        $kinder = [];
        foreach ($antworten as $a) {
            $resp = [
                [
                    'name' => '{' . self::NS_DAV . '}href',
                    'value' => (string) $a['href'],
                ],
            ];

            if (!empty($a['status'])) {
                $resp[] = [
                    'name' => '{' . self::NS_DAV . '}status',
                    'value' => (string) $a['status'],
                ];
            }

            if (!empty($a['gefunden'])) {
                $propListe = [];
                foreach ($a['gefunden'] as $clark => $wert) {
                    $propListe[] = [
                        'name' => $clark,
                        'value' => $wert,
                    ];
                }
                $resp[] = [
                    'name' => '{' . self::NS_DAV . '}propstat',
                    'value' => [
                        ['name' => '{' . self::NS_DAV . '}prop', 'value' => $propListe],
                        ['name' => '{' . self::NS_DAV . '}status', 'value' => 'HTTP/1.1 200 OK'],
                    ],
                ];
            }

            if (!empty($a['fehlt'])) {
                $fehlListe = [];
                foreach ($a['fehlt'] as $clark) {
                    $fehlListe[] = ['name' => $clark, 'value' => null];
                }
                $resp[] = [
                    'name' => '{' . self::NS_DAV . '}propstat',
                    'value' => [
                        ['name' => '{' . self::NS_DAV . '}prop', 'value' => $fehlListe],
                        ['name' => '{' . self::NS_DAV . '}status', 'value' => 'HTTP/1.1 404 Not Found'],
                    ],
                ];
            }

            $kinder[] = [
                'name' => '{' . self::NS_DAV . '}response',
                'value' => $resp,
            ];
        }

        return $service->write('{' . self::NS_DAV . '}multistatus', $kinder);
    }

    /**
     * Filtert die verfügbaren Eigenschaften einer Ressource anhand
     * der PROPFIND-/REPORT-Anfrage.
     *
     * @return array{gefunden:array<string,mixed>,fehlt:string[]}
     */
    public static function waehleProps(array $alle, $modus, array $angefragt)
    {
        if ($modus === 'allprop' || ($modus === 'prop' && count($angefragt) === 0)) {
            return ['gefunden' => $alle, 'fehlt' => []];
        }

        if ($modus === 'propname') {
            $leer = [];
            foreach (array_keys($alle) as $clark) {
                $leer[$clark] = null;
            }

            return ['gefunden' => $leer, 'fehlt' => []];
        }

        $gefunden = [];
        $fehlt = [];
        foreach (array_keys($angefragt) as $clark) {
            if (array_key_exists($clark, $alle)) {
                $gefunden[$clark] = $alle[$clark];
            } else {
                $fehlt[] = $clark;
            }
        }

        return ['gefunden' => $gefunden, 'fehlt' => $fehlt];
    }
}
