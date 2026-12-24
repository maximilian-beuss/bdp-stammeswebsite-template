<?php

namespace EinfachBdP\Kalender;

defined('C5_EXECUTE') or die('Access Denied.');

use Concrete\Core\Support\Facade\Application;
use Symfony\Component\HttpFoundation\Request;

/**
 * Lesen und Schreiben der Termine.
 *
 * Der Überschneidungstest lautet immer beginn <= bis AND ende >= von.
 * Damit erwischt er auch Termine, die vor dem Zeitraum anfangen und
 * nach ihm aufhören — ein Sommerlager, das über den Monatswechsel
 * läuft, muss in beiden Monaten auftauchen.
 */
class Speicher
{
    protected static function db()
    {
        return Application::getFacadeApplication()->make('database')->connection();
    }

    protected static function uidDomain()
    {
        try {
            $host = strtolower(trim((string) Request::createFromGlobals()->getHost()));
            $host = preg_replace('/[^a-z0-9.-]/', '', $host);
            if ($host !== '' && $host !== 'localhost' && $host !== '127.0.0.1') {
                return $host;
            }
        } catch (\Throwable $e) {
            // ignorieren
        }

        return 'stammeskalender.local';
    }

    /**
     * Termine, die den Zeitraum berühren.
     *
     * @param string $von            Y-m-d
     * @param string $bis            Y-m-d
     * @param array  $stufen         Kategorie-Handles
     * @param bool   $mitEntwuerfen
     * @param bool   $leerHeisstAlle false = leere Liste liefert []
     */
    public static function zeitraum($von, $bis, array $stufen = [], $mitEntwuerfen = false, $leerHeisstAlle = true)
    {
        $stufen = array_values(array_filter($stufen, ['\EinfachBdP\Kalender\Kategorien', 'gibt']));

        if (!$leerHeisstAlle && count($stufen) === 0) {
            return [];
        }

        $sql = 'SELECT * FROM BdPTermine WHERE beginn <= ? AND ende >= ?'
            . ($mitEntwuerfen ? '' : ' AND entwurf = 0');
        $werte = [$bis . ' 23:59:59', $von . ' 00:00:00'];

        if (count($stufen) > 0) {
            $sql .= ' AND stufe IN (' . implode(',', array_fill(0, count($stufen), '?')) . ')';
            $werte = array_merge($werte, $stufen);
        }

        $sql .= ' ORDER BY beginn ASC, titel ASC';

        return self::db()->fetchAllAssociative($sql, $werte);
    }

    /**
     * Alle Termine ab einem Stichtag. Für die iCal-Feeds und die
     * Terminliste.
     *
     * @param string     $stichtag
     * @param int        $grenze
     * @param array|null $kategorien     null = keine Einschränkung; [] = keine Termine
     * @param bool       $mitEntwuerfen
     */
    public static function ab($stichtag, $grenze = 500, ?array $kategorien = null, $mitEntwuerfen = false)
    {
        $sql = 'SELECT * FROM BdPTermine WHERE ende >= ?'
            . ($mitEntwuerfen ? '' : ' AND entwurf = 0');
        $werte = [$stichtag . ' 00:00:00'];

        if ($kategorien !== null) {
            $kategorien = array_values(array_filter($kategorien, ['\EinfachBdP\Kalender\Kategorien', 'gibt']));
            if (count($kategorien) === 0) {
                return [];
            }
            $sql .= ' AND stufe IN (' . implode(',', array_fill(0, count($kategorien), '?')) . ')';
            $werte = array_merge($werte, $kategorien);
        }

        $sql .= ' ORDER BY beginn ASC LIMIT ' . (int) $grenze;

        return self::db()->fetchAllAssociative($sql, $werte);
    }

    /**
     * Alle Termine einer einzelnen Kategorie (für CalDAV-Collections).
     *
     * @return array[]
     */
    public static function fuerKategorie($kategorieHandle, $mitEntwuerfen = false, $vonZeit = null, $bisZeit = null)
    {
        $sql = 'SELECT * FROM BdPTermine WHERE stufe = ?'
            . ($mitEntwuerfen ? '' : ' AND entwurf = 0');
        $werte = [(string) $kategorieHandle];

        if ($vonZeit !== null && $bisZeit !== null) {
            $sql .= ' AND beginn <= ? AND ende >= ?';
            $werte[] = (string) $bisZeit;
            $werte[] = (string) $vonZeit;
        } elseif ($vonZeit !== null) {
            $sql .= ' AND ende >= ?';
            $werte[] = (string) $vonZeit;
        } elseif ($bisZeit !== null) {
            $sql .= ' AND beginn <= ?';
            $werte[] = (string) $bisZeit;
        }

        $sql .= ' ORDER BY beginn ASC, terminID ASC';

        return self::db()->fetchAllAssociative($sql, $werte);
    }

    public static function alle($mitEntwuerfen = true)
    {
        return self::db()->fetchAllAssociative(
            'SELECT * FROM BdPTermine'
            . ($mitEntwuerfen ? '' : ' WHERE entwurf = 0')
            . ' ORDER BY beginn ASC'
        );
    }

    /**
     * Alle Termine eines Jahres, Entwürfe eingeschlossen. Für den
     * Jahresplan.
     */
    public static function jahr($jahr)
    {
        $jahr = (int) $jahr;

        return self::db()->fetchAllAssociative(
            'SELECT * FROM BdPTermine
              WHERE beginn <= ? AND ende >= ?
              ORDER BY beginn ASC, titel ASC',
            [$jahr . '-12-31 23:59:59', $jahr . '-01-01 00:00:00']
        );
    }

    /**
     * Verschiebt einen Termin, ohne seine Dauer zu ändern.
     */
    public static function verschieben($terminID, $neuerTag)
    {
        $termin = self::einer($terminID);

        if (!$termin || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $neuerTag)) {
            return false;
        }

        $alterBeginn = strtotime($termin['beginn']);
        $altesEnde = strtotime($termin['ende']);
        $dauer = max(0, (int) floor(($altesEnde - $alterBeginn) / 86400));

        $neuesEnde = date('Y-m-d', strtotime('+' . $dauer . ' days', strtotime($neuerTag)));

        self::db()->executeStatement(
            'UPDATE BdPTermine
                SET beginn = ?, ende = ?, geaendert = ?, sequenz = COALESCE(sequenz, 0) + 1
              WHERE terminID = ?',
            [
                $neuerTag . ' ' . substr($termin['beginn'], 11),
                $neuesEnde . ' ' . substr($termin['ende'], 11),
                date('Y-m-d H:i:s'),
                (int) $terminID,
            ]
        );

        return true;
    }

    public static function entwurfSetzen($terminID, $entwurf)
    {
        self::db()->executeStatement(
            'UPDATE BdPTermine
                SET entwurf = ?, geaendert = ?, sequenz = COALESCE(sequenz, 0) + 1
              WHERE terminID = ?',
            [
                $entwurf ? 1 : 0,
                date('Y-m-d H:i:s'),
                (int) $terminID,
            ]
        );
    }

    public static function kategorieSetzen($terminID, $stufe)
    {
        $termin = self::einer($terminID);
        if (!$termin || !Kategorien::gibt($stufe)) {
            return false;
        }

        self::db()->executeStatement(
            'UPDATE BdPTermine
                SET stufe = ?, geaendert = ?, sequenz = COALESCE(sequenz, 0) + 1
              WHERE terminID = ?',
            [
                (string) $stufe,
                date('Y-m-d H:i:s'),
                (int) $terminID,
            ]
        );

        return true;
    }

    public static function einer($terminID)
    {
        $zeile = self::db()->fetchAssociative(
            'SELECT * FROM BdPTermine WHERE terminID = ?',
            [(int) $terminID]
        );

        return $zeile ?: null;
    }

    /* ---------------------------------------------------------------
       ICS- & CalDAV-Kennungen
       --------------------------------------------------------------- */

    public static function vollUid(array $t)
    {
        $uid = trim((string) ($t['uid'] ?? ''));
        $domain = self::uidDomain();

        if ($uid === '') {
            return 't' . (int) $t['terminID'] . '@' . $domain;
        }
        if (strpos($uid, '@') === false && preg_match('/^[a-f0-9]{24}$/', $uid)) {
            return $uid . '@' . $domain;
        }

        return $uid;
    }

    public static function dateiname(array $t)
    {
        $datei = trim((string) ($t['caldavDatei'] ?? ''));
        if ($datei !== '') {
            return $datei;
        }

        $basis = trim((string) ($t['uid'] ?? ''));
        if ($basis === '') {
            $basis = 't' . (int) $t['terminID'];
        }

        return preg_replace('/[^A-Za-z0-9._@-]/', '_', $basis) . '.ics';
    }

    public static function etag(array $t)
    {
        return '"' . sha1(
            (int) $t['terminID']
            . ':' . (string) ($t['uid'] ?? '')
            . ':' . (string) ($t['stufe'] ?? '')
            . ':' . (string) ($t['geaendert'] ?? '')
            . ':' . (int) ($t['sequenz'] ?? 0)
            . ':' . (int) ($t['entwurf'] ?? 0)
        ) . '"';
    }

    public static function ctag($kategorieHandle, array $termine)
    {
        return sha1(
            (string) $kategorieHandle . '|' . implode(';', array_map(static function (array $t) {
                return (int) $t['terminID']
                    . ':' . (string) ($t['geaendert'] ?? '')
                    . ':' . (int) ($t['sequenz'] ?? 0)
                    . ':' . (int) ($t['entwurf'] ?? 0);
            }, $termine))
        );
    }

    public static function findeInKategorieNachDatei($kategorieHandle, $dateiname, $mitEntwuerfen = true)
    {
        $dateiname = (string) $dateiname;
        foreach (self::fuerKategorie($kategorieHandle, $mitEntwuerfen) as $t) {
            if (($t['caldavDatei'] ?? '') === $dateiname || self::dateiname($t) === $dateiname) {
                return $t;
            }
        }

        return null;
    }

    public static function findeNachUid($uid)
    {
        $uid = trim((string) $uid);
        if ($uid === '') {
            return null;
        }

        $db = self::db();
        $zeile = $db->fetchAssociative('SELECT * FROM BdPTermine WHERE uid = ?', [$uid]);
        if ($zeile) {
            return $zeile;
        }

        $atPos = strpos($uid, '@');
        if ($atPos !== false) {
            $kurz = substr($uid, 0, $atPos);
            $zeile = $db->fetchAssociative('SELECT * FROM BdPTermine WHERE uid = ?', [$kurz]);
            if ($zeile) {
                return $zeile;
            }
            if (preg_match('/^[vt](\d+)$/', $kurz, $m)) {
                $zeile = $db->fetchAssociative('SELECT * FROM BdPTermine WHERE terminID = ?', [(int) $m[1]]);
                if ($zeile) {
                    return $zeile;
                }
            }
        }

        return null;
    }

    /**
     * Anlegen oder ändern. Gibt die ID zurück.
     */
    public static function sichern(array $daten, $terminID = 0)
    {
        $db = self::db();

        $stufe = (string) ($daten['stufe'] ?? '');
        $satz = [
            'titel' => mb_substr(trim((string) ($daten['titel'] ?? '')), 0, 255),
            'beginn' => (string) ($daten['beginn'] ?? ''),
            'ende' => (string) ($daten['ende'] ?? ''),
            'ganztaegig' => empty($daten['ganztaegig']) ? 0 : 1,
            'stufe' => Kategorien::gibt($stufe) ? $stufe : Kategorien::standardHandle(),
            'ort' => mb_substr(trim((string) ($daten['ort'] ?? '')), 0, 255),
            'beschreibung' => (string) ($daten['beschreibung'] ?? ''),
            'link' => mb_substr(trim((string) ($daten['link'] ?? '')), 0, 512),
            'geaendert' => date('Y-m-d H:i:s'),
            'entwurf' => empty($daten['entwurf']) ? 0 : 1,
        ];

        // Ein Termin ohne Ende endet an seinem Anfang.
        if ($satz['ende'] === '' || $satz['ende'] < $satz['beginn']) {
            $satz['ende'] = $satz['beginn'];
        }

        $terminID = (int) $terminID;
        if ($terminID > 0) {
            $alt = self::einer($terminID);
            $satz['sequenz'] = ((int) ($alt['sequenz'] ?? 0)) + 1;

            if (array_key_exists('caldavDatei', $daten)) {
                $satz['caldavDatei'] = mb_substr(trim((string) $daten['caldavDatei']), 0, 190);
            }
            if (array_key_exists('uid', $daten) && trim((string) $daten['uid']) !== '') {
                $satz['uid'] = mb_substr(trim((string) $daten['uid']), 0, 190);
            }

            $db->update('BdPTermine', $satz, ['terminID' => $terminID]);

            return $terminID;
        }

        $eigeneUid = trim((string) ($daten['uid'] ?? ''));
        $satz['uid'] = $eigeneUid !== '' ? mb_substr($eigeneUid, 0, 190) : bin2hex(random_bytes(12));
        $satz['caldavDatei'] = mb_substr(trim((string) ($daten['caldavDatei'] ?? '')), 0, 190);
        $satz['sequenz'] = 0;

        $db->insert('BdPTermine', $satz);

        return (int) $db->lastInsertId();
    }

    public static function loeschen($terminID)
    {
        self::db()->delete('BdPTermine', ['terminID' => (int) $terminID]);
    }

    /* ---------------------------------------------------------------
       Ideenspeicher der Jahresplanung
       --------------------------------------------------------------- */

    public static function ideen()
    {
        return self::db()->fetchAllAssociative(
            'SELECT * FROM BdPPlanungsideen ORDER BY sortierung ASC, ideeID ASC'
        );
    }

    public static function idee($ideeID)
    {
        $zeile = self::db()->fetchAssociative(
            'SELECT * FROM BdPPlanungsideen WHERE ideeID = ?',
            [(int) $ideeID]
        );

        return $zeile ?: null;
    }

    public static function ideeSichern(array $daten, $ideeID = 0)
    {
        $db = self::db();
        $stufe = (string) ($daten['stufe'] ?? '');

        $satz = [
            'titel' => mb_substr(trim((string) ($daten['titel'] ?? '')), 0, 255),
            'tage' => max(1, min(365, (int) ($daten['tage'] ?? 1))),
            'stufe' => Kategorien::gibt($stufe) ? $stufe : Kategorien::standardHandle(),
            'notiz' => (string) ($daten['notiz'] ?? ''),
        ];

        $ideeID = (int) $ideeID;

        if ($ideeID > 0) {
            $db->update('BdPPlanungsideen', $satz, ['ideeID' => $ideeID]);

            return $ideeID;
        }

        $satz['angelegt'] = date('Y-m-d H:i:s');
        $satz['sortierung'] = (int) $db->fetchOne(
            'SELECT COALESCE(MAX(sortierung), 0) + 1 FROM BdPPlanungsideen'
        );

        $db->insert('BdPPlanungsideen', $satz);

        return (int) $db->lastInsertId();
    }

    public static function ideeLoeschen($ideeID)
    {
        self::db()->delete('BdPPlanungsideen', ['ideeID' => (int) $ideeID]);
    }

    public static function ideeAblegen($ideeID, $tag)
    {
        $idee = self::idee($ideeID);

        if (!$idee || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tag)) {
            return false;
        }

        $ende = date('Y-m-d', strtotime('+' . ((int) $idee['tage'] - 1) . ' days', strtotime($tag)));

        $terminID = self::sichern([
            'titel' => $idee['titel'],
            'beginn' => $tag . ' 00:00:00',
            'ende' => $ende . ' 23:59:00',
            'ganztaegig' => 1,
            'stufe' => $idee['stufe'],
            'ort' => '',
            'beschreibung' => $idee['notiz'],
            'link' => '',
            'entwurf' => 1,
        ]);

        self::ideeLoeschen($ideeID);

        return $terminID;
    }

    public static function zurueckInDenSpeicher($terminID)
    {
        $termin = self::einer($terminID);

        if (!$termin) {
            return false;
        }

        $tage = max(1, (int) floor(
            (strtotime($termin['ende']) - strtotime($termin['beginn'])) / 86400
        ) + 1);

        self::ideeSichern([
            'titel' => $termin['titel'],
            'tage' => $tage,
            'stufe' => $termin['stufe'],
            'notiz' => $termin['beschreibung'],
        ]);

        self::loeschen($terminID);

        return true;
    }

    /* ---------------------------------------------------------------
       Freie Tage: Feiertage und Schulferien
       --------------------------------------------------------------- */

    public static function freieTage($von, $bis)
    {
        return self::db()->fetchAllAssociative(
            'SELECT * FROM BdPKalenderfrei WHERE beginn <= ? AND ende >= ? ORDER BY beginn ASC',
            [$bis, $von]
        );
    }

    public static function freiSetzen($titel, $von, $bis, $art, $quelle = 'hand')
    {
        $db = self::db();

        $vorhanden = $db->fetchOne(
            'SELECT freiID FROM BdPKalenderfrei WHERE titel = ? AND beginn = ?',
            [$titel, $von]
        );
        if ($vorhanden) {
            return (int) $vorhanden;
        }

        $db->insert('BdPKalenderfrei', [
            'titel' => $titel,
            'beginn' => $von,
            'ende' => $bis,
            'art' => $art === 'ferien' ? 'ferien' : 'feiertag',
            'quelle' => in_array($quelle, ['api', 'gerechnet', 'hand'], true) ? $quelle : 'hand',
            'land' => '',
        ]);

        return (int) $db->lastInsertId();
    }

    public static function gerechneteLoeschen($jahr)
    {
        return (int) self::db()->executeStatement(
            "DELETE FROM BdPKalenderfrei WHERE quelle = 'gerechnet' AND YEAR(beginn) = ?",
            [(int) $jahr]
        );
    }

    public static function freiLeeren($jahr)
    {
        self::db()->executeStatement(
            'DELETE FROM BdPKalenderfrei WHERE YEAR(beginn) = ?',
            [(int) $jahr]
        );
    }
}
