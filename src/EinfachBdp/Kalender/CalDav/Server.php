<?php

namespace EinfachBdP\Kalender\CalDav;

defined('C5_EXECUTE') or die('Access Denied.');

use Concrete\Core\Support\Facade\Url;
use EinfachBdP\Kalender\Ausgabe;
use EinfachBdP\Kalender\Kategorien;
use EinfachBdP\Kalender\Speicher;
use EinfachBdP\Telefon\IpDrossel;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Schlanker CalDAV-Server (Lesen & Schreiben) direkt auf Basis von
 * BdPTermine und den bereits mitgelieferten Bibliotheken
 * sabre/vobject und sabre/xml.
 *
 * Struktur:
 *   /.well-known/caldav                                → 301 /caldav/
 *   /caldav/                                           → Root / Principal-Discovery
 *   /caldav/principals/{benutzer}/                     → Principal
 *   /caldav/calendars/{benutzer}/                      → Calendar Home
 *   /caldav/calendars/{benutzer}/{kategorie}/          → Kategorie-Kalender (eigene Farbe)
 *   /caldav/calendars/{benutzer}/{kategorie}/{datei}   → einzelnes VEVENT (.ics)
 */
class Server
{
    const DAV_HEADER = '1, 2, 3, calendar-access';
    const ALLOW_METHODS = 'OPTIONS, GET, HEAD, PUT, DELETE, MOVE, PROPFIND, PROPPATCH, REPORT';

    /** @var Ausgabe */
    protected $ausgabe;

    public function __construct()
    {
        $this->ausgabe = new Ausgabe();
    }

    public function wellKnown()
    {
        return new Response('', 301, [
            'Location' => $this->basisPfad() . '/caldav/',
            'DAV' => self::DAV_HEADER,
        ]);
    }

    public function handle($pfad = '')
    {
        $anfrage = Request::createFromGlobals();
        $methode = strtoupper($anfrage->getMethod());

        if ($methode === 'OPTIONS') {
            return $this->antwort('', 200, [
                'Allow' => self::ALLOW_METHODS,
                'Content-Length' => '0',
            ]);
        }

        // Brute-Force-Schutz je IP (15 Fehlversuche in 15 Minuten)
        $ip = (string) $anfrage->getClientIp();
        $drossel = class_exists(IpDrossel::class) ? new IpDrossel() : null;
        if ($drossel && $ip !== '' && $drossel->istGesperrt($ip, 15, 900)) {
            return $this->antwort('Zu viele fehlgeschlagene Anmeldeversuche. Bitte später erneut versuchen.', 429, [
                'Content-Type' => 'text/plain; charset=utf-8',
            ]);
        }

        $zugang = $this->authentifiziere($anfrage, $drossel, $ip);
        if (!$zugang) {
            $realm = str_replace('"', '', Ausgabe::stammesName()) . ' CalDAV';

            return $this->antwort('Anmeldung erforderlich.', 401, [
                'WWW-Authenticate' => 'Basic realm="' . $realm . '", charset="UTF-8"',
                'Content-Type' => 'text/plain; charset=utf-8',
            ]);
        }

        $pfadInfo = rawurldecode((string) $anfrage->getPathInfo());
        $pos = strpos($pfadInfo, '/caldav');
        $relativ = $pos !== false ? substr($pfadInfo, $pos + 7) : '/' . ltrim((string) $pfad, '/');
        $segmente = array_values(array_filter(explode('/', trim($relativ, '/')), static function ($s) {
            return $s !== '';
        }));

        foreach ($segmente as $s) {
            if ($s === '.' || $s === '..' || strpos($s, '\\') !== false) {
                return $this->antwort('Ungültiger Pfad.', 400);
            }
        }

        $benutzer = (string) $zugang['benutzer'];
        $erlaubteKat = Zugaenge::erlaubteKategorien($zugang);

        // /caldav/
        if (count($segmente) === 0) {
            return $this->handleRoot($anfrage, $methode, $zugang, $erlaubteKat);
        }

        // /caldav/principals/ oder /caldav/principals/{benutzer}/
        if ($segmente[0] === 'principals') {
            if (isset($segmente[1]) && $segmente[1] !== $benutzer) {
                return $this->antwort('Zugriff verweigert.', 403);
            }

            return $this->handlePrincipal($anfrage, $methode, $zugang);
        }

        // /caldav/calendars/{benutzer}[/{kategorie}[/{datei}]]
        if ($segmente[0] === 'calendars') {
            if (count($segmente) === 1) {
                if ($methode === 'PROPFIND') {
                    return $this->multistatus($this->homeAntwort($zugang, $erlaubteKat, '0', Xml::parsePropfind($anfrage->getContent())));
                }

                return $this->antwort('Nicht gefunden.', 404);
            }

            if ($segmente[1] !== $benutzer) {
                return $this->antwort('Zugriff verweigert.', 403);
            }

            if (count($segmente) === 2) {
                return $this->handleHome($anfrage, $methode, $zugang, $erlaubteKat);
            }

            $katHandle = $segmente[2];
            if (!isset($erlaubteKat[$katHandle])) {
                return $this->antwort('Kalender nicht gefunden.', 404);
            }

            if (count($segmente) === 3) {
                return $this->handleCollection($anfrage, $methode, $zugang, $erlaubteKat[$katHandle]);
            }

            if (count($segmente) === 4) {
                return $this->handleEvent($anfrage, $methode, $zugang, $erlaubteKat, $katHandle, $segmente[3]);
            }
        }

        return $this->antwort('Nicht gefunden.', 404);
    }

    /* ---------------------------------------------------------------
       Ebenen-Handler
       --------------------------------------------------------------- */

    protected function handleRoot(Request $anfrage, $methode, array $zugang, array $erlaubteKat)
    {
        $benutzer = (string) $zugang['benutzer'];
        $principalHref = $this->href('/principals/' . $benutzer . '/');
        $stamm = Ausgabe::stammesName();

        if ($methode === 'PROPFIND') {
            $pf = Xml::parsePropfind($anfrage->getContent());
            $alle = [
                '{' . Xml::NS_DAV . '}resourcetype' => [['name' => '{' . Xml::NS_DAV . '}collection', 'value' => null]],
                '{' . Xml::NS_DAV . '}current-user-principal' => [['name' => '{' . Xml::NS_DAV . '}href', 'value' => $principalHref]],
                '{' . Xml::NS_DAV . '}principal-URL' => [['name' => '{' . Xml::NS_DAV . '}href', 'value' => $principalHref]],
                '{' . Xml::NS_DAV . '}displayname' => $stamm . ' CalDAV',
            ];
            $auswahl = Xml::waehleProps($alle, $pf['modus'], $pf['props']);

            return $this->multistatus([
                [
                    'href' => $this->href('/'),
                    'gefunden' => $auswahl['gefunden'],
                    'fehlt' => $auswahl['fehlt'],
                ],
            ]);
        }

        if ($methode === 'GET' || $methode === 'HEAD') {
            $text = $stamm . " — CalDAV\n"
                . "Zugang: " . $zugang['bezeichnung'] . " (" . $benutzer . ")\n"
                . "Modus: " . (Zugaenge::darfSchreiben($zugang) ? 'Lesen & Schreiben' : 'Nur Lesen') . "\n"
                . "Kalender:\n";
            foreach ($erlaubteKat as $k) {
                $text .= "  - " . $k['name'] . ": " . $this->href('/calendars/' . $benutzer . '/' . $k['handle'] . '/') . "\n";
            }

            return $this->antwort($methode === 'HEAD' ? '' : $text, 200, [
                'Content-Type' => 'text/plain; charset=utf-8',
            ]);
        }

        return $this->methodeNichtErlaubt();
    }

    protected function handlePrincipal(Request $anfrage, $methode, array $zugang)
    {
        $benutzer = (string) $zugang['benutzer'];
        $principalHref = $this->href('/principals/' . $benutzer . '/');
        $homeHref = $this->href('/calendars/' . $benutzer . '/');

        if ($methode === 'PROPFIND') {
            $pf = Xml::parsePropfind($anfrage->getContent());
            $alle = [
                '{' . Xml::NS_DAV . '}resourcetype' => [
                    ['name' => '{' . Xml::NS_DAV . '}collection', 'value' => null],
                    ['name' => '{' . Xml::NS_DAV . '}principal', 'value' => null],
                ],
                '{' . Xml::NS_DAV . '}displayname' => (string) $zugang['bezeichnung'],
                '{' . Xml::NS_DAV . '}current-user-principal' => [['name' => '{' . Xml::NS_DAV . '}href', 'value' => $principalHref]],
                '{' . Xml::NS_DAV . '}principal-URL' => [['name' => '{' . Xml::NS_DAV . '}href', 'value' => $principalHref]],
                '{' . Xml::NS_CALDAV . '}calendar-home-set' => [['name' => '{' . Xml::NS_DAV . '}href', 'value' => $homeHref]],
                '{' . Xml::NS_CALDAV . '}calendar-user-address-set' => [
                    ['name' => '{' . Xml::NS_DAV . '}href', 'value' => $principalHref],
                ],
                '{' . Xml::NS_DAV . '}supported-report-set' => $this->supportedReportSet(),
            ];
            $auswahl = Xml::waehleProps($alle, $pf['modus'], $pf['props']);

            return $this->multistatus([
                [
                    'href' => $principalHref,
                    'gefunden' => $auswahl['gefunden'],
                    'fehlt' => $auswahl['fehlt'],
                ],
            ]);
        }

        if ($methode === 'REPORT') {
            return $this->multistatus([]);
        }

        return $this->methodeNichtErlaubt();
    }

    protected function handleHome(Request $anfrage, $methode, array $zugang, array $erlaubteKat)
    {
        $benutzer = (string) $zugang['benutzer'];
        $homeHref = $this->href('/calendars/' . $benutzer . '/');

        if ($methode === 'PROPFIND') {
            $depth = strtolower(trim((string) $anfrage->headers->get('Depth', '1')));
            $pf = Xml::parsePropfind($anfrage->getContent());

            return $this->multistatus($this->homeAntwort($zugang, $erlaubteKat, $depth, $pf));
        }

        if ($methode === 'PROPPATCH') {
            return $this->bestaetigeProppatch($homeHref, $anfrage->getContent());
        }

        if ($methode === 'MKCALENDAR' || $methode === 'MKCOL') {
            return $this->antwort('Kategorien werden im ConcreteCMS-Dashboard angelegt.', 403);
        }

        if ($methode === 'GET' || $methode === 'HEAD') {
            $text = "Kalender von " . $zugang['bezeichnung'] . ":\n";
            foreach ($erlaubteKat as $k) {
                $text .= "  - " . $k['name'] . ": " . $this->href('/calendars/' . $benutzer . '/' . $k['handle'] . '/') . "\n";
            }

            return $this->antwort($methode === 'HEAD' ? '' : $text, 200, [
                'Content-Type' => 'text/plain; charset=utf-8',
            ]);
        }

        return $this->methodeNichtErlaubt();
    }

    protected function homeAntwort(array $zugang, array $erlaubteKat, $depth, array $pf)
    {
        $benutzer = (string) $zugang['benutzer'];
        $principalHref = $this->href('/principals/' . $benutzer . '/');
        $homeHref = $this->href('/calendars/' . $benutzer . '/');

        $homeProps = [
            '{' . Xml::NS_DAV . '}resourcetype' => [['name' => '{' . Xml::NS_DAV . '}collection', 'value' => null]],
            '{' . Xml::NS_DAV . '}displayname' => 'Kalender',
            '{' . Xml::NS_DAV . '}current-user-principal' => [['name' => '{' . Xml::NS_DAV . '}href', 'value' => $principalHref]],
            '{' . Xml::NS_DAV . '}current-user-privilege-set' => $this->privilegeSet(Zugaenge::darfSchreiben($zugang)),
            '{' . Xml::NS_DAV . '}supported-report-set' => $this->supportedReportSet(),
        ];
        $auswahl = Xml::waehleProps($homeProps, $pf['modus'], $pf['props']);

        $antworten = [
            [
                'href' => $homeHref,
                'gefunden' => $auswahl['gefunden'],
                'fehlt' => $auswahl['fehlt'],
            ],
        ];

        if ($depth !== '0') {
            foreach ($erlaubteKat as $kat) {
                $termine = Speicher::fuerKategorie($kat['handle'], !empty($zugang['mitEntwuerfen']));
                $colProps = $this->collectionProps($zugang, $kat, $termine);
                $colAuswahl = Xml::waehleProps($colProps, $pf['modus'], $pf['props']);
                $antworten[] = [
                    'href' => $this->href('/calendars/' . $benutzer . '/' . $kat['handle'] . '/'),
                    'gefunden' => $colAuswahl['gefunden'],
                    'fehlt' => $colAuswahl['fehlt'],
                ];
            }
        }

        return $antworten;
    }

    protected function handleCollection(Request $anfrage, $methode, array $zugang, array $kat)
    {
        $benutzer = (string) $zugang['benutzer'];
        $katHandle = (string) $kat['handle'];
        $colHref = $this->href('/calendars/' . $benutzer . '/' . $katHandle . '/');
        $mitEntwuerfen = !empty($zugang['mitEntwuerfen']);

        if ($methode === 'PROPFIND') {
            $depth = strtolower(trim((string) $anfrage->headers->get('Depth', '1')));
            $pf = Xml::parsePropfind($anfrage->getContent());
            $termine = Speicher::fuerKategorie($katHandle, $mitEntwuerfen);

            $colAuswahl = Xml::waehleProps($this->collectionProps($zugang, $kat, $termine), $pf['modus'], $pf['props']);
            $antworten = [
                [
                    'href' => $colHref,
                    'gefunden' => $colAuswahl['gefunden'],
                    'fehlt' => $colAuswahl['fehlt'],
                ],
            ];

            if ($depth !== '0') {
                $brauchtDaten = $pf['modus'] === 'prop' && isset($pf['props']['{' . Xml::NS_CALDAV . '}calendar-data']);
                foreach ($termine as $t) {
                    $datei = Speicher::dateiname($t);
                    $evProps = $this->eventProps($t, $brauchtDaten);
                    $evAuswahl = Xml::waehleProps($evProps, $pf['modus'], $pf['props']);
                    $antworten[] = [
                        'href' => $this->href('/calendars/' . $benutzer . '/' . $katHandle . '/' . $datei),
                        'gefunden' => $evAuswahl['gefunden'],
                        'fehlt' => $evAuswahl['fehlt'],
                    ];
                }
            }

            return $this->multistatus($antworten);
        }

        if ($methode === 'PROPPATCH') {
            return $this->bestaetigeProppatch($colHref, $anfrage->getContent());
        }

        if ($methode === 'REPORT') {
            return $this->handleReport($anfrage, $zugang, $kat);
        }

        if ($methode === 'GET' || $methode === 'HEAD') {
            $termine = Speicher::fuerKategorie($katHandle, $mitEntwuerfen);
            $text = $this->ausgabe->baueKalender($termine, $kat['name'], $kat['farbe']);
            $etag = '"' . Speicher::ctag($katHandle, $termine) . '"';

            return $this->antwort($methode === 'HEAD' ? '' : $text, 200, [
                'Content-Type' => 'text/calendar; charset=utf-8',
                'ETag' => $etag,
                'Content-Disposition' => 'inline; filename="' . $katHandle . '.ics"',
            ]);
        }

        return $this->methodeNichtErlaubt();
    }

    protected function handleReport(Request $anfrage, array $zugang, array $kat)
    {
        $benutzer = (string) $zugang['benutzer'];
        $katHandle = (string) $kat['handle'];
        $mitEntwuerfen = !empty($zugang['mitEntwuerfen']);
        $rep = Xml::parseReport($anfrage->getContent());

        if ($rep['typ'] === 'calendar-multiget') {
            $alle = Speicher::fuerKategorie($katHandle, $mitEntwuerfen);
            $nachDatei = [];
            foreach ($alle as $t) {
                $d = Speicher::dateiname($t);
                $nachDatei[$d] = $t;
                if (!empty($t['caldavDatei'])) {
                    $nachDatei[(string) $t['caldavDatei']] = $t;
                }
            }

            $antworten = [];
            $brauchtDaten = $rep['modus'] === 'allprop' || isset($rep['props']['{' . Xml::NS_CALDAV . '}calendar-data']);

            foreach ($rep['hrefs'] as $href) {
                $datei = rawurldecode(basename(parse_url($href, PHP_URL_PATH) ?: $href));
                if (!isset($nachDatei[$datei])) {
                    $antworten[] = [
                        'href' => $href,
                        'status' => 'HTTP/1.1 404 Not Found',
                    ];
                    continue;
                }

                $t = $nachDatei[$datei];
                $evAuswahl = Xml::waehleProps($this->eventProps($t, $brauchtDaten), $rep['modus'], $rep['props']);
                $antworten[] = [
                    'href' => $this->href('/calendars/' . $benutzer . '/' . $katHandle . '/' . Speicher::dateiname($t)),
                    'gefunden' => $evAuswahl['gefunden'],
                    'fehlt' => $evAuswahl['fehlt'],
                ];
            }

            return $this->multistatus($antworten);
        }

        if ($rep['typ'] === 'calendar-query') {
            $termine = Speicher::fuerKategorie($katHandle, $mitEntwuerfen, $rep['von'], $rep['bis']);
            $brauchtDaten = $rep['modus'] === 'allprop' || isset($rep['props']['{' . Xml::NS_CALDAV . '}calendar-data']);

            $antworten = [];
            foreach ($termine as $t) {
                $datei = Speicher::dateiname($t);
                $evAuswahl = Xml::waehleProps($this->eventProps($t, $brauchtDaten), $rep['modus'], $rep['props']);
                $antworten[] = [
                    'href' => $this->href('/calendars/' . $benutzer . '/' . $katHandle . '/' . $datei),
                    'gefunden' => $evAuswahl['gefunden'],
                    'fehlt' => $evAuswahl['fehlt'],
                ];
            }

            return $this->multistatus($antworten);
        }

        return $this->multistatus([]);
    }

    protected function handleEvent(Request $anfrage, $methode, array $zugang, array $erlaubteKat, $katHandle, $datei)
    {
        $benutzer = (string) $zugang['benutzer'];
        $mitEntwuerfen = !empty($zugang['mitEntwuerfen']);

        if ($methode === 'GET' || $methode === 'HEAD') {
            $termin = Speicher::findeInKategorieNachDatei($katHandle, $datei, $mitEntwuerfen);
            if (!$termin) {
                return $this->antwort('Termin nicht gefunden.', 404);
            }

            $etag = Speicher::etag($termin);
            $ifNoneMatch = (string) $anfrage->headers->get('If-None-Match', '');
            if ($ifNoneMatch !== '' && $this->etagPasst($ifNoneMatch, $etag)) {
                return $this->antwort('', 304, ['ETag' => $etag]);
            }

            $text = $this->ausgabe->baueEinzelTermin($termin);
            $lastMod = !empty($termin['geaendert'])
                ? gmdate('D, d M Y H:i:s \G\M\T', strtotime((string) $termin['geaendert']))
                : gmdate('D, d M Y H:i:s \G\M\T', strtotime((string) $termin['beginn']));

            return $this->antwort($methode === 'HEAD' ? '' : $text, 200, [
                'Content-Type' => 'text/calendar; charset=utf-8; component=VEVENT',
                'ETag' => $etag,
                'Last-Modified' => $lastMod,
                'Content-Length' => (string) strlen($text),
            ]);
        }

        if ($methode === 'PUT') {
            if (!Zugaenge::darfSchreiben($zugang)) {
                return $this->antwort('Dieser Zugang besitzt nur Leserechte.', 403);
            }

            $vorhandenInKat = Speicher::findeInKategorieNachDatei($katHandle, $datei, true);

            try {
                $daten = IcsKonverter::ausIcs($anfrage->getContent(), $katHandle, $datei, $mitEntwuerfen, $vorhandenInKat);
            } catch (\InvalidArgumentException $e) {
                return $this->antwort($e->getMessage(), 400);
            }

            $ziel = $vorhandenInKat;
            if (!$ziel) {
                $nachUid = Speicher::findeNachUid($daten['uid']);
                if ($nachUid) {
                    if (!isset($erlaubteKat[$nachUid['stufe']])) {
                        return $this->antwort('UID gehört bereits zu einer Kategorie ohne Schreibrecht.', 403);
                    }
                    $ziel = $nachUid;
                }
            }

            $ifNoneMatch = trim((string) $anfrage->headers->get('If-None-Match', ''));
            if ($ifNoneMatch === '*' && $vorhandenInKat !== null) {
                return $this->antwort('Ressource existiert bereits.', 412);
            }

            $ifMatch = trim((string) $anfrage->headers->get('If-Match', ''));
            if ($ifMatch !== '') {
                if (!$vorhandenInKat || !$this->etagPasst($ifMatch, Speicher::etag($vorhandenInKat))) {
                    return $this->antwort('Versionskonflikt (ETag stimmt nicht überein).', 412);
                }
            }

            $daten['stufe'] = $katHandle;
            $daten['caldavDatei'] = $datei;

            $neueId = Speicher::sichern($daten, $ziel ? (int) $ziel['terminID'] : 0);
            $gespeichert = Speicher::einer($neueId);
            $etag = $gespeichert ? Speicher::etag($gespeichert) : '';

            $status = $vorhandenInKat ? 204 : 201;

            return $this->antwort('', $status, $etag !== '' ? ['ETag' => $etag] : []);
        }

        if ($methode === 'DELETE') {
            if (!Zugaenge::darfSchreiben($zugang)) {
                return $this->antwort('Dieser Zugang besitzt nur Leserechte.', 403);
            }

            $vorhanden = Speicher::findeInKategorieNachDatei($katHandle, $datei, true);
            if (!$vorhanden) {
                return $this->antwort('Termin nicht gefunden.', 404);
            }

            $ifMatch = trim((string) $anfrage->headers->get('If-Match', ''));
            if ($ifMatch !== '' && !$this->etagPasst($ifMatch, Speicher::etag($vorhanden))) {
                return $this->antwort('Versionskonflikt (ETag stimmt nicht überein).', 412);
            }

            Speicher::loeschen((int) $vorhanden['terminID']);

            return $this->antwort('', 204);
        }

        if ($methode === 'MOVE') {
            if (!Zugaenge::darfSchreiben($zugang)) {
                return $this->antwort('Dieser Zugang besitzt nur Leserechte.', 403);
            }

            $vorhanden = Speicher::findeInKategorieNachDatei($katHandle, $datei, true);
            if (!$vorhanden) {
                return $this->antwort('Termin nicht gefunden.', 404);
            }

            $zielHeader = trim((string) $anfrage->headers->get('Destination', ''));
            $zielPfad = rawurldecode((string) parse_url($zielHeader, PHP_URL_PATH));
            $pos = strpos($zielPfad, '/caldav/calendars/');
            if ($pos === false) {
                return $this->antwort('Ungültiges MOVE-Ziel.', 400);
            }

            $zielSeg = array_values(array_filter(explode('/', trim(substr($zielPfad, $pos + 18), '/')), static function ($s) {
                return $s !== '';
            }));
            if (count($zielSeg) !== 3 || $zielSeg[0] !== $benutzer || !isset($erlaubteKat[$zielSeg[1]])) {
                return $this->antwort('Zugriff auf MOVE-Ziel verweigert.', 403);
            }

            $zielKat = $zielSeg[1];
            $zielDatei = $zielSeg[2];
            $overwrite = strtoupper(trim((string) $anfrage->headers->get('Overwrite', 'T'))) !== 'F';
            $zielExistiert = Speicher::findeInKategorieNachDatei($zielKat, $zielDatei, true);

            if ($zielExistiert && (int) $zielExistiert['terminID'] !== (int) $vorhanden['terminID']) {
                if (!$overwrite) {
                    return $this->antwort('Ziel existiert bereits.', 412);
                }
                Speicher::loeschen((int) $zielExistiert['terminID']);
            }

            $daten = $vorhanden;
            $daten['stufe'] = $zielKat;
            $daten['caldavDatei'] = $zielDatei;
            Speicher::sichern($daten, (int) $vorhanden['terminID']);

            $gespeichert = Speicher::einer((int) $vorhanden['terminID']);

            return $this->antwort('', $zielExistiert ? 204 : 201, $gespeichert ? ['ETag' => Speicher::etag($gespeichert)] : []);
        }

        if ($methode === 'PROPFIND') {
            $termin = Speicher::findeInKategorieNachDatei($katHandle, $datei, $mitEntwuerfen);
            if (!$termin) {
                return $this->antwort('Termin nicht gefunden.', 404);
            }
            $pf = Xml::parsePropfind($anfrage->getContent());
            $brauchtDaten = $pf['modus'] === 'prop' && isset($pf['props']['{' . Xml::NS_CALDAV . '}calendar-data']);
            $auswahl = Xml::waehleProps($this->eventProps($termin, $brauchtDaten), $pf['modus'], $pf['props']);

            return $this->multistatus([
                [
                    'href' => $this->href('/calendars/' . $benutzer . '/' . $katHandle . '/' . Speicher::dateiname($termin)),
                    'gefunden' => $auswahl['gefunden'],
                    'fehlt' => $auswahl['fehlt'],
                ],
            ]);
        }

        return $this->methodeNichtErlaubt();
    }

    /* ---------------------------------------------------------------
       Property-Bausteine
       --------------------------------------------------------------- */

    protected function collectionProps(array $zugang, array $kat, array $termine)
    {
        $benutzer = (string) $zugang['benutzer'];
        $principalHref = $this->href('/principals/' . $benutzer . '/');
        $ctag = Speicher::ctag($kat['handle'], $termine);
        $stamm = Ausgabe::stammesName();
        $prodStamm = str_replace('/', '-', $stamm);
        $tzKal = "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//" . $prodStamm . "//Stammeskalender//DE\r\n"
            . implode("\r\n", $this->ausgabe->zeitzone())
            . "\r\nEND:VCALENDAR\r\n";

        return [
            '{' . Xml::NS_DAV . '}resourcetype' => [
                ['name' => '{' . Xml::NS_DAV . '}collection', 'value' => null],
                ['name' => '{' . Xml::NS_CALDAV . '}calendar', 'value' => null],
            ],
            '{' . Xml::NS_DAV . '}displayname' => (string) $kat['name'],
            '{' . Xml::NS_CALDAV . '}calendar-description' => $stamm . ' – ' . (string) $kat['name'],
            '{' . Xml::NS_ICAL . '}calendar-color' => (string) $kat['farbe'] . 'FF',
            '{' . Xml::NS_CALDAV . '}calendar-timezone' => $tzKal,
            '{' . Xml::NS_CALDAV . '}supported-calendar-component-set' => [
                ['name' => '{' . Xml::NS_CALDAV . '}comp', 'attributes' => ['name' => 'VEVENT'], 'value' => null],
            ],
            '{' . Xml::NS_DAV . '}supported-report-set' => $this->supportedReportSet(),
            '{' . Xml::NS_CS . '}getctag' => $ctag,
            '{' . Xml::NS_DAV . '}sync-token' => 'urn:einfachbdp:sync:' . $ctag,
            '{' . Xml::NS_DAV . '}current-user-principal' => [['name' => '{' . Xml::NS_DAV . '}href', 'value' => $principalHref]],
            '{' . Xml::NS_DAV . '}owner' => [['name' => '{' . Xml::NS_DAV . '}href', 'value' => $principalHref]],
            '{' . Xml::NS_DAV . '}current-user-privilege-set' => $this->privilegeSet(Zugaenge::darfSchreiben($zugang)),
            '{' . Xml::NS_DAV . '}getcontenttype' => 'text/calendar; charset=utf-8',
        ];
    }

    protected function eventProps(array $t, $mitDaten = false)
    {
        $ts = !empty($t['geaendert']) ? strtotime((string) $t['geaendert']) : strtotime((string) $t['beginn']);
        $props = [
            '{' . Xml::NS_DAV . '}getetag' => Speicher::etag($t),
            '{' . Xml::NS_DAV . '}getcontenttype' => 'text/calendar; charset=utf-8; component=VEVENT',
            '{' . Xml::NS_DAV . '}getlastmodified' => gmdate('D, d M Y H:i:s \G\M\T', $ts),
        ];

        if ($mitDaten) {
            $ics = $this->ausgabe->baueEinzelTermin($t);
            $props['{' . Xml::NS_CALDAV . '}calendar-data'] = $ics;
            $props['{' . Xml::NS_DAV . '}getcontentlength'] = (string) strlen($ics);
        }

        return $props;
    }

    protected function supportedReportSet()
    {
        return [
            [
                'name' => '{' . Xml::NS_DAV . '}supported-report',
                'value' => [
                    ['name' => '{' . Xml::NS_DAV . '}report', 'value' => [
                        ['name' => '{' . Xml::NS_CALDAV . '}calendar-multiget', 'value' => null],
                    ]],
                ],
            ],
            [
                'name' => '{' . Xml::NS_DAV . '}supported-report',
                'value' => [
                    ['name' => '{' . Xml::NS_DAV . '}report', 'value' => [
                        ['name' => '{' . Xml::NS_CALDAV . '}calendar-query', 'value' => null],
                    ]],
                ],
            ],
        ];
    }

    protected function privilegeSet($schreiben)
    {
        $liste = [
            ['name' => '{' . Xml::NS_DAV . '}privilege', 'value' => [['name' => '{' . Xml::NS_DAV . '}read', 'value' => null]]],
            ['name' => '{' . Xml::NS_DAV . '}privilege', 'value' => [['name' => '{' . Xml::NS_DAV . '}read-current-user-privilege-set', 'value' => null]]],
        ];

        if ($schreiben) {
            $liste[] = ['name' => '{' . Xml::NS_DAV . '}privilege', 'value' => [['name' => '{' . Xml::NS_DAV . '}write', 'value' => null]]];
            $liste[] = ['name' => '{' . Xml::NS_DAV . '}privilege', 'value' => [['name' => '{' . Xml::NS_DAV . '}write-content', 'value' => null]]];
            $liste[] = ['name' => '{' . Xml::NS_DAV . '}privilege', 'value' => [['name' => '{' . Xml::NS_DAV . '}bind', 'value' => null]]];
            $liste[] = ['name' => '{' . Xml::NS_DAV . '}privilege', 'value' => [['name' => '{' . Xml::NS_DAV . '}unbind', 'value' => null]]];
        }

        return $liste;
    }

    protected function bestaetigeProppatch($href, $xmlBody)
    {
        $props = Xml::parseProppatch($xmlBody);
        $gefunden = [];
        foreach (array_keys($props) as $clark) {
            $gefunden[$clark] = null;
        }

        return $this->multistatus([
            [
                'href' => $href,
                'gefunden' => $gefunden,
                'fehlt' => [],
            ],
        ]);
    }

    /* ---------------------------------------------------------------
       Authentifizierung & Antworten
       --------------------------------------------------------------- */

    protected function authentifiziere(Request $anfrage, $drossel, $ip)
    {
        $benutzer = (string) $anfrage->server->get('PHP_AUTH_USER', '');
        $passwort = (string) $anfrage->server->get('PHP_AUTH_PW', '');

        if ($benutzer === '') {
            $header = (string) $anfrage->headers->get('Authorization', '');
            if ($header === '') {
                $header = (string) $anfrage->server->get('HTTP_AUTHORIZATION', '');
            }
            if ($header === '') {
                $header = (string) $anfrage->server->get('REDIRECT_HTTP_AUTHORIZATION', '');
            }
            if ($header === '' && function_exists('getallheaders')) {
                $alle = getallheaders();
                $header = (string) ($alle['Authorization'] ?? $alle['authorization'] ?? '');
            }

            if (preg_match('/^Basic\s+(.+)$/i', $header, $m)) {
                $decoded = base64_decode(trim($m[1]), true);
                if ($decoded !== false && strpos($decoded, ':') !== false) {
                    list($benutzer, $passwort) = explode(':', $decoded, 2);
                }
            }
        }

        if ($benutzer === '' && $passwort === '') {
            return null;
        }

        $zugang = Zugaenge::authentifizieren($benutzer, $passwort);
        if (!$zugang && $drossel && $ip !== '') {
            $drossel->zaehlen($ip, 900);
        }

        return $zugang;
    }

    protected function etagPasst($header, $etag)
    {
        $header = trim((string) $header);
        if ($header === '*') {
            return true;
        }

        foreach (explode(',', $header) as $teil) {
            $teil = trim($teil);
            if (strpos($teil, 'W/') === 0) {
                $teil = substr($teil, 2);
            }
            if ($teil === $etag) {
                return true;
            }
        }

        return false;
    }

    protected function basisPfad()
    {
        return defined('DIR_REL') ? rtrim((string) DIR_REL, '/') : '';
    }

    protected function href($relativ)
    {
        return $this->basisPfad() . '/caldav' . $relativ;
    }

    protected function multistatus(array $antworten)
    {
        $xml = Xml::multistatus($antworten);

        return $this->antwort($xml, 207, [
            'Content-Type' => 'application/xml; charset=utf-8',
        ]);
    }

    protected function methodeNichtErlaubt()
    {
        return $this->antwort('Methode nicht erlaubt.', 405, [
            'Allow' => self::ALLOW_METHODS,
        ]);
    }

    protected function antwort($inhalt, $status = 200, array $headers = [])
    {
        $headers['DAV'] = self::DAV_HEADER;
        $headers['MS-Author-Via'] = 'DAV';

        return new Response($inhalt, (int) $status, $headers);
    }

    /* ---------------------------------------------------------------
       1-Klick-Selbstdiagnose für das Dashboard
       --------------------------------------------------------------- */

    /**
     * Prüft die lokale CalDAV-Bereitschaft (Bibliotheken, .htaccess,
     * Kategorien, Zugänge sowie optionale HTTP-Loopback-Tests).
     *
     * @return array<int, array{name:string,ok:bool,detail:string}>
     */
    public static function selbsttest()
    {
        $checks = [];

        $checks[] = [
            'name' => 'Bibliotheken (sabre/vobject & sabre/xml)',
            'ok' => class_exists('\Sabre\VObject\Reader') && class_exists('\Sabre\Xml\Service'),
            'detail' => class_exists('\Sabre\VObject\Reader') && class_exists('\Sabre\Xml\Service')
                ? 'Beide Bibliotheken sind im CMS-Kern verfügbar.'
                : 'Fehlende Sabre-Klasse in concrete/vendor/sabre/.',
        ];

        $htaccessPfad = (defined('DIR_BASE') ? DIR_BASE : dirname(__DIR__, 6)) . '/.htaccess';
        $htaccess = is_file($htaccessPfad) ? (string) file_get_contents($htaccessPfad) : '';
        $checks[] = [
            'name' => '.htaccess: /.well-known/ freigegeben',
            'ok' => strpos($htaccess, 'well-known') !== false,
            'detail' => strpos($htaccess, 'well-known') !== false
                ? 'Ausnahme für /.well-known/ ist vorhanden.'
                : 'Bitte /.well-known/ in .htaccess freigeben.',
        ];
        $checks[] = [
            'name' => '.htaccess: Authorization-Header weiterreichen',
            'ok' => strpos($htaccess, 'HTTP_AUTHORIZATION') !== false,
            'detail' => strpos($htaccess, 'HTTP_AUTHORIZATION') !== false
                ? 'HTTP_AUTHORIZATION wird an PHP durchgereicht.'
                : 'RewriteRule für HTTP_AUTHORIZATION fehlt in .htaccess.',
        ];

        $katZahl = count(Kategorien::katalog());
        $checks[] = [
            'name' => 'Kalender-Kategorien',
            'ok' => $katZahl > 0,
            'detail' => $katZahl . ' Kategorie(n) als CalDAV-Unterkalender verfügbar.',
        ];

        $aktiveZugaenge = 0;
        foreach (Zugaenge::alle() as $z) {
            if (!empty($z['aktiv'])) {
                ++$aktiveZugaenge;
            }
        }
        $checks[] = [
            'name' => 'Aktive CalDAV-Zugänge',
            'ok' => $aktiveZugaenge > 0,
            'detail' => $aktiveZugaenge . ' aktive(r) App-Zugang/-Zugänge eingerichtet.',
        ];

        $basisUrl = (string) Url::to('/caldav/');
        if (function_exists('curl_init') && $basisUrl !== '') {
            $ch = curl_init($basisUrl);
            curl_setopt_array($ch, [
                CURLOPT_CUSTOMREQUEST => 'OPTIONS',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HEADER => true,
                CURLOPT_NOBODY => false,
                CURLOPT_TIMEOUT => 4,
                CURLOPT_CONNECTTIMEOUT => 2,
                CURLOPT_SSL_VERIFYPEER => false,
            ]);
            $antwort = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            $fehler = curl_error($ch);
            curl_close($ch);

            $hatDav = is_string($antwort) && stripos($antwort, 'calendar-access') !== false;
            $checks[] = [
                'name' => 'Loopback OPTIONS ' . $basisUrl,
                'ok' => $code === 200 && $hatDav,
                'detail' => $fehler !== ''
                    ? 'Loopback nicht erreichbar (' . $fehler . ') — im Container normal, wenn der Server sich nicht selbst über die öffentliche URL erreicht.'
                    : 'HTTP ' . $code . ($hatDav ? ', DAV: calendar-access gemeldet.' : ', aber DAV-Header fehlt.'),
            ];
        }

        return $checks;
    }
}
