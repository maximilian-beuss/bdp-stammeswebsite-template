<?php

namespace EinfachBdP\Kalender;

defined('C5_EXECUTE') or die('Access Denied.');

use Concrete\Core\Block\Block;
use Concrete\Core\Page\Page;
use Concrete\Core\Permission\Checker;
use Concrete\Core\Support\Facade\Application;
use Concrete\Core\Support\Facade\Config;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Die Ausgabewege des Kalenders.
 *
 *   /kalender/termine.ics          Standard-ICS-Abo (Kategorien mit standardIcs=1)
 *   /kalender/abo/{kennung}.ics    Eigene öffentliche oder geschützte ICS-Abos
 *   /kalender/daten?bID=…          JSON für den jeweiligen Kalenderblock
 *                                  (filtert serverseitig streng nach Block-Einstellung)
 */
class Ausgabe
{
    public static function stammesName()
    {
        try {
            $app = Application::getFacadeApplication();
            $site = $app->make('site')->getSite();
            if (is_object($site)) {
                $name = trim((string) $site->getSiteName());
                if ($name !== '' && strtolower($name) !== 'concrete') {
                    return $name;
                }
            }
        } catch (\Throwable $e) {
            // Fallback auf Config
        }

        $name = trim((string) Config::get('concrete.site', 'Stammeskalender'));

        return $name !== '' ? $name : 'Stammeskalender';
    }

    /* ---------------------------------------------------------------
       iCal-Routen
       --------------------------------------------------------------- */

    public function ical()
    {
        $handles = Kategorien::standardIcsHandles();
        $termine = Speicher::ab(date('Y-m-d', strtotime('-2 years')), 2000, $handles, false);

        $stamm = self::stammesName();
        $text = $this->baueKalender($termine, $stamm);
        $etag = '"' . sha1($text) . '"';
        $dateiname = (Kategorien::slugifizieren($stamm, 64) ?: 'stammeskalender') . '.ics';

        $anfrage = Request::createFromGlobals();
        $headers = [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'inline; filename="' . $dateiname . '"',
            'Cache-Control' => 'public, max-age=900',
            'ETag' => $etag,
        ];

        if ($this->ifNoneMatchPasst((string) $anfrage->headers->get('If-None-Match', ''), $etag)) {
            return new Response('', 304, $headers);
        }

        return new Response($text, 200, $headers);
    }

    public function abo($kennung = '')
    {
        $feed = Feeds::nachKennung((string) $kennung);
        if (!$feed) {
            return new Response('Kalender-Abo nicht gefunden.', 404, [
                'Content-Type' => 'text/plain; charset=utf-8',
            ]);
        }

        $handles = Feeds::kategorienListe($feed);
        $istGeheim = ((string) $feed['geheimToken']) !== '';
        $mitEntwuerfen = $istGeheim && !empty($feed['mitEntwuerfen']);

        $termine = Speicher::ab(date('Y-m-d', strtotime('-2 years')), 2000, $handles, $mitEntwuerfen);
        $farbe = count($handles) === 1 ? Kategorien::farbe($handles[0]) : '';
        $titel = trim((string) $feed['titel']) !== '' ? (string) $feed['titel'] : self::stammesName();

        $text = $this->baueKalender($termine, $titel, $farbe);
        $dateiname = preg_replace('/[^a-z0-9_-]/i', '-', (string) $feed['slug']) . '.ics';

        $headers = [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'inline; filename="' . $dateiname . '"',
        ];

        if ($istGeheim) {
            $headers['Cache-Control'] = 'private, no-store, max-age=0';
            $headers['X-Robots-Tag'] = 'noindex, nofollow';

            return new Response($text, 200, $headers);
        }

        $etag = '"' . sha1($text) . '"';
        $headers['Cache-Control'] = 'public, max-age=900';
        $headers['ETag'] = $etag;

        $anfrage = Request::createFromGlobals();
        if ($this->ifNoneMatchPasst((string) $anfrage->headers->get('If-None-Match', ''), $etag)) {
            return new Response('', 304, $headers);
        }

        return new Response($text, 200, $headers);
    }

    /* ---------------------------------------------------------------
       iCal-Erzeugung (auch vom CalDAV-Server genutzt)
       --------------------------------------------------------------- */

    /**
     * Baut eine vollständige VCALENDAR-Datei aus mehreren Terminen.
     */
    public function baueKalender(array $termine, $kalenderName = '', $farbe = '')
    {
        if ($kalenderName === '') {
            $kalenderName = self::stammesName();
        }
        $prodStamm = str_replace('/', '-', self::stammesName());

        $zeilen = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//' . $prodStamm . '//Stammeskalender//DE',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'NAME:' . $this->maskieren($kalenderName),
            'X-WR-CALNAME:' . $this->maskieren($kalenderName),
            'X-WR-TIMEZONE:Europe/Berlin',
            'REFRESH-INTERVAL;VALUE=DURATION:PT1H',
            'X-PUBLISHED-TTL:PT1H',
        ];

        if ($farbe !== '' && preg_match('/^#[0-9A-F]{6}$/i', $farbe)) {
            $farbe = strtoupper($farbe);
            $zeilen[] = 'COLOR:' . $farbe;
            $zeilen[] = 'X-APPLE-CALENDAR-COLOR:' . $farbe;
        }

        $zeilen = array_merge($zeilen, $this->zeitzone());

        foreach ($termine as $t) {
            $zeilen = array_merge($zeilen, $this->einTermin($t));
        }

        $zeilen[] = 'END:VCALENDAR';

        return $this->ausgabeText($zeilen);
    }

    /**
     * Baut eine eigenständige VCALENDAR-Ressource für genau einen
     * Termin (für CalDAV GET / REPORT).
     */
    public function baueEinzelTermin(array $t)
    {
        $prodStamm = str_replace('/', '-', self::stammesName());
        $zeilen = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//' . $prodStamm . '//Stammeskalender//DE',
            'CALSCALE:GREGORIAN',
        ];

        if (empty($t['ganztaegig'])) {
            $zeilen = array_merge($zeilen, $this->zeitzone());
        }

        $zeilen = array_merge($zeilen, $this->einTermin($t));
        $zeilen[] = 'END:VCALENDAR';

        return $this->ausgabeText($zeilen);
    }

    protected function ausgabeText(array $zeilen)
    {
        $text = '';
        foreach ($zeilen as $zeile) {
            $text .= $this->falten($zeile) . "\r\n";
        }

        return $text;
    }

    /**
     * Ein VEVENT.
     *
     * Ganztägige Termine bekommen VALUE=DATE. DTEND ist bei iCal
     * ausschließend: ein eintägiger Termin am 3. endet am 4.
     */
    protected function einTermin(array $t)
    {
        $ganztags = !empty($t['ganztaegig']);
        $beginn = strtotime($t['beginn']);
        $ende = strtotime($t['ende']);
        $stempelBasis = !empty($t['geaendert']) ? strtotime($t['geaendert']) : $beginn;

        $zeilen = ['BEGIN:VEVENT'];
        $zeilen[] = 'UID:' . Speicher::vollUid($t);
        $zeilen[] = 'DTSTAMP:' . gmdate('Ymd\THis\Z', $stempelBasis);
        $zeilen[] = 'SEQUENCE:' . (int) ($t['sequenz'] ?? 0);

        if ($ganztags) {
            $zeilen[] = 'DTSTART;VALUE=DATE:' . date('Ymd', $beginn);
            $zeilen[] = 'DTEND;VALUE=DATE:' . date('Ymd', strtotime('+1 day', $ende));
        } else {
            $zeilen[] = 'DTSTART;TZID=Europe/Berlin:' . date('Ymd\THis', $beginn);
            $zeilen[] = 'DTEND;TZID=Europe/Berlin:' . date('Ymd\THis', $ende);
        }

        $zeilen[] = 'SUMMARY:' . $this->maskieren($t['titel']);

        $beschreibung = trim((string) $t['beschreibung']);
        if ($t['link'] !== '') {
            $zeilen[] = 'URL:' . $this->maskieren($t['link']);
            $beschreibung = trim($beschreibung . "\n" . $t['link']);
        }
        if ($beschreibung !== '') {
            $zeilen[] = 'DESCRIPTION:' . $this->maskieren($beschreibung);
        }
        if ($t['ort'] !== '') {
            $zeilen[] = 'LOCATION:' . $this->maskieren($t['ort']);
        }

        $zeilen[] = 'CATEGORIES:' . $this->maskieren(Kategorien::name($t['stufe']));
        $zeilen[] = 'COLOR:' . Kategorien::farbe($t['stufe']);
        $zeilen[] = 'STATUS:' . (!empty($t['entwurf']) ? 'TENTATIVE' : 'CONFIRMED');
        if (!empty($t['geaendert'])) {
            $zeilen[] = 'LAST-MODIFIED:' . gmdate('Ymd\THis\Z', strtotime($t['geaendert']));
        }
        $zeilen[] = 'END:VEVENT';

        return $zeilen;
    }

    /**
     * VTIMEZONE für Europe/Berlin.
     */
    public function zeitzone()
    {
        return [
            'BEGIN:VTIMEZONE',
            'TZID:Europe/Berlin',
            'BEGIN:DAYLIGHT',
            'TZOFFSETFROM:+0100',
            'TZOFFSETTO:+0200',
            'TZNAME:CEST',
            'DTSTART:19700329T020000',
            'RRULE:FREQ=YEARLY;BYMONTH=3;BYDAY=-1SU',
            'END:DAYLIGHT',
            'BEGIN:STANDARD',
            'TZOFFSETFROM:+0200',
            'TZOFFSETTO:+0100',
            'TZNAME:CET',
            'DTSTART:19701025T030000',
            'RRULE:FREQ=YEARLY;BYMONTH=10;BYDAY=-1SU',
            'END:STANDARD',
            'END:VTIMEZONE',
        ];
    }

    protected function maskieren($text)
    {
        $text = strip_tags((string) $text);
        $text = str_replace('\\', '\\\\', $text);
        $text = str_replace([';', ','], ['\\;', '\\,'], $text);
        $text = preg_replace('/\r\n|\r|\n/', '\\n', $text);

        return $text;
    }

    protected function falten($zeile)
    {
        if (strlen($zeile) <= 74) {
            return $zeile;
        }

        $teile = [];
        $aktuell = '';
        $laenge = 0;
        $grenze = 73;

        foreach (preg_split('//u', $zeile, -1, PREG_SPLIT_NO_EMPTY) as $zeichen) {
            $breite = strlen($zeichen);
            if ($laenge + $breite > $grenze) {
                $teile[] = $aktuell;
                $aktuell = '';
                $laenge = 0;
                $grenze = 73;
            }
            $aktuell .= $zeichen;
            $laenge += $breite;
        }
        $teile[] = $aktuell;

        return implode("\r\n ", $teile);
    }

    protected function ifNoneMatchPasst($header, $etag)
    {
        $header = trim($header);
        if ($header === '') {
            return false;
        }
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

    /* ---------------------------------------------------------------
       JSON für die Ansichten (streng nach Block-Einstellung)
       --------------------------------------------------------------- */

    public function daten()
    {
        $anfrage = Request::createFromGlobals();

        $bID = (int) $anfrage->query->get('bID');
        if ($bID <= 0) {
            return $this->jsonFehler('Blockkennung fehlt.', 400);
        }

        $db = Application::getFacadeApplication()->make('database')->connection();
        $blockDaten = $db->fetchAssociative(
            'SELECT bID, stufen FROM btBdPKalender WHERE bID = ?',
            [$bID]
        );
        if (!$blockDaten) {
            return $this->jsonFehler('Kalenderblock nicht gefunden.', 404);
        }

        // Sicherstellen, dass der Besucher die Seite sehen darf, auf
        // der dieser Kalenderblock liegt.
        if (!$this->darfBlockSehen($db, $bID)) {
            return $this->jsonFehler('Zugriff verweigert.', 403);
        }

        $erlaubteHandles = Kategorien::blockHandles($blockDaten['stufen'] ?? '');
        $katalog = array_intersect_key(Kategorien::katalog(), array_flip($erlaubteHandles));

        $von = $this->datumOderNull($anfrage->query->get('von')) ?: date('Y-01-01');
        $bis = $this->datumOderNull($anfrage->query->get('bis')) ?: date('Y-12-31');

        if (strtotime($bis) - strtotime($von) > 25 * 366 * 86400) {
            $bis = date('Y-m-d', strtotime($von . ' +25 years'));
        }

        $termine = [];
        foreach (Speicher::zeitraum($von, $bis, $erlaubteHandles, false, false) as $t) {
            $termine[] = [
                'id' => (int) $t['terminID'],
                'titel' => $t['titel'],
                'beginn' => $t['beginn'],
                'ende' => $t['ende'],
                'ganztaegig' => (bool) $t['ganztaegig'],
                'stufe' => $t['stufe'],
                'ort' => $t['ort'],
                'beschreibung' => $t['beschreibung'],
                'link' => $t['link'],
            ];
        }

        $frei = [];
        foreach (Speicher::freieTage($von, $bis) as $f) {
            $frei[] = [
                'titel' => $f['titel'],
                'beginn' => $f['beginn'],
                'ende' => $f['ende'],
                'art' => $f['art'],
            ];
        }

        return new Response(
            json_encode([
                'ok' => true,
                'von' => $von,
                'bis' => $bis,
                'stufen' => $katalog,
                'termine' => $termine,
                'frei' => $frei,
            ], JSON_UNESCAPED_UNICODE),
            200,
            ['Content-Type' => 'application/json; charset=utf-8']
        );
    }

    protected function darfBlockSehen($db, $bID)
    {
        $platzierung = $db->fetchAssociative(
            'SELECT cvb.cID, cv.cvIsApproved
               FROM CollectionVersionBlocks cvb
               INNER JOIN CollectionVersions cv
                       ON cv.cID = cvb.cID AND cv.cvID = cvb.cvID
              WHERE cvb.bID = ?
              ORDER BY cv.cvIsApproved DESC, cv.cvID DESC
              LIMIT 1',
            [(int) $bID]
        );

        if (!$platzierung) {
            $block = Block::getByID((int) $bID);

            return is_object($block) && !$block->isError();
        }

        $seite = Page::getByID((int) $platzierung['cID']);
        if (!is_object($seite) || $seite->isError()) {
            return false;
        }

        $cp = new Checker($seite);
        if (!$cp->canViewPage()) {
            return false;
        }

        // Unfreigegebene Block-Entwürfe nur für Redakteur*innen
        if (empty($platzierung['cvIsApproved']) && !$cp->canEditPageContents()) {
            return false;
        }

        return true;
    }

    protected function jsonFehler($meldung, $status)
    {
        return new Response(
            json_encode(['ok' => false, 'meldung' => (string) $meldung], JSON_UNESCAPED_UNICODE),
            (int) $status,
            ['Content-Type' => 'application/json; charset=utf-8']
        );
    }

    protected function datumOderNull($wert)
    {
        $wert = (string) $wert;

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $wert) ? $wert : null;
    }
}
