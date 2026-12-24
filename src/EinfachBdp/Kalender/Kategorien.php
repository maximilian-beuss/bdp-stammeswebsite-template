<?php

namespace EinfachBdP\Kalender;

defined('C5_EXECUTE') or die('Access Denied.');

use Concrete\Core\Support\Facade\Application;

/**
 * Selbst verwaltete Kategorien des Stammeskalenders.
 *
 * Jeder Termin und jede Planungsidee gehört genau einer Kategorie
 * (Spalte `stufe`). Die vier ursprünglichen BdP-Stufen bleiben für
 * den Eckdaten-Block unverändert in Stufen.php bestehen und werden
 * beim ersten Zugriff einmalig als Startkategorien übernommen.
 */
class Kategorien
{
    const STANDARD_HANDLE = 'alle';

    /** @var array|null */
    protected static $cache = null;

    protected static function db()
    {
        return Application::getFacadeApplication()->make('database')->connection();
    }

    public static function leereCache()
    {
        self::$cache = null;
    }

    /**
     * Legt die vier Startkategorien aus Stufen::katalog() an, falls
     * die Tabelle noch leer ist. Läuft auch sicher, wenn die Tabelle
     * vor dem Paket-Upgrade noch nicht existiert.
     */
    public static function sicherstellen()
    {
        try {
            $db = self::db();
            $anzahl = (int) $db->fetchOne('SELECT COUNT(*) FROM BdPKalenderKategorien');

            if ($anzahl > 0) {
                return;
            }

            $sortierung = 10;
            $jetzt = date('Y-m-d H:i:s');

            foreach (Stufen::katalog() as $handle => $stufe) {
                $db->insert('BdPKalenderKategorien', [
                    'handle' => $handle,
                    'name' => $stufe['name'],
                    'kurz' => $stufe['kurz'],
                    'farbe' => strtoupper($stufe['farbe']),
                    'kontrast' => strtoupper($stufe['kontrast']),
                    'standardIcs' => 1,
                    'sortierung' => $sortierung,
                    'angelegt' => $jetzt,
                ]);
                $sortierung += 10;
            }

            self::leereCache();
        } catch (\Throwable $e) {
            // Tabelle existiert vor dem Upgrade noch nicht; katalog()
            // fällt in diesem Übergangszustand sauber auf Stufen zurück.
        }
    }

    /**
     * Alle Kategorien als assoziatives Array, indiziert nach `handle`.
     *
     * @return array<string, array>
     */
    public static function katalog()
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        self::sicherstellen();

        try {
            $zeilen = self::db()->fetchAllAssociative(
                'SELECT * FROM BdPKalenderKategorien ORDER BY sortierung ASC, name ASC, kategorieID ASC'
            );
        } catch (\Throwable $e) {
            $zeilen = [];
        }

        if (count($zeilen) === 0) {
            $fallback = [];
            $sort = 10;
            foreach (Stufen::katalog() as $handle => $s) {
                $fallback[$handle] = [
                    'kategorieID' => 0,
                    'handle' => $handle,
                    'name' => $s['name'],
                    'kurz' => $s['kurz'],
                    'farbe' => strtoupper($s['farbe']),
                    'kontrast' => strtoupper($s['kontrast']),
                    'standardIcs' => true,
                    'sortierung' => $sort,
                ];
                $sort += 10;
            }
            self::$cache = $fallback;

            return self::$cache;
        }

        $katalog = [];
        foreach ($zeilen as $z) {
            $handle = (string) $z['handle'];
            $katalog[$handle] = [
                'kategorieID' => (int) $z['kategorieID'],
                'handle' => $handle,
                'name' => (string) $z['name'],
                'kurz' => (string) ($z['kurz'] !== '' ? $z['kurz'] : $z['name']),
                'farbe' => self::normalisiereFarbe($z['farbe'], '#0E4278'),
                'kontrast' => self::normalisiereFarbe($z['kontrast'], '#FFFFFF'),
                'standardIcs' => !empty($z['standardIcs']),
                'sortierung' => (int) $z['sortierung'],
            ];
        }

        self::$cache = $katalog;

        return self::$cache;
    }

    public static function einerNachId($kategorieID)
    {
        $kategorieID = (int) $kategorieID;
        if ($kategorieID <= 0) {
            return null;
        }

        foreach (self::katalog() as $k) {
            if ($k['kategorieID'] === $kategorieID) {
                return $k;
            }
        }

        return null;
    }

    public static function gibt($handle)
    {
        return array_key_exists((string) $handle, self::katalog());
    }

    public static function standardHandle()
    {
        $katalog = self::katalog();
        if (isset($katalog[self::STANDARD_HANDLE])) {
            return self::STANDARD_HANDLE;
        }

        $schluessel = array_keys($katalog);

        return count($schluessel) > 0 ? (string) $schluessel[0] : self::STANDARD_HANDLE;
    }

    public static function eine($handle)
    {
        $katalog = self::katalog();
        $handle = (string) $handle;

        if (isset($katalog[$handle])) {
            return $katalog[$handle];
        }

        $standard = self::standardHandle();
        if (isset($katalog[$standard])) {
            return $katalog[$standard];
        }

        return [
            'kategorieID' => 0,
            'handle' => 'alle',
            'name' => 'Alle und Interessierte',
            'kurz' => 'Alle',
            'farbe' => '#006C55',
            'kontrast' => '#FFFFFF',
            'standardIcs' => true,
            'sortierung' => 0,
        ];
    }

    public static function farbe($handle)
    {
        return self::eine($handle)['farbe'];
    }

    public static function kontrast($handle)
    {
        return self::eine($handle)['kontrast'];
    }

    public static function name($handle)
    {
        return self::eine($handle)['name'];
    }

    /**
     * Handles, die im Standard-ICS-Abo (/kalender/termine.ics) landen.
     *
     * @return string[]
     */
    public static function standardIcsHandles()
    {
        $raus = [];
        foreach (self::katalog() as $handle => $k) {
            if (!empty($k['standardIcs'])) {
                $raus[] = $handle;
            }
        }

        return $raus;
    }

    /**
     * Setzt die Auswahl für das Standard-ICS-Abo auf genau die
     * übergebenen Handles.
     */
    public static function standardIcsAktualisieren(array $handles)
    {
        $db = self::db();
        $katalog = self::katalog();
        $gewaehlt = [];
        foreach ($handles as $h) {
            $h = (string) $h;
            if (isset($katalog[$h])) {
                $gewaehlt[$h] = true;
            }
        }

        foreach ($katalog as $handle => $k) {
            $db->update(
                'BdPKalenderKategorien',
                ['standardIcs' => isset($gewaehlt[$handle]) ? 1 : 0],
                ['kategorieID' => (int) $k['kategorieID']]
            );
        }

        self::leereCache();
    }

    /**
     * Löst die in btBdPKalender.stufen gespeicherte Admin-Auswahl
     * auf gültige Kategorie-Handles auf.
     *
     * '__keine__' bedeutet ausdrücklich: nichts sichtbar.
     * '' (unmigrierte Alt-Zeile) fällt auf standardIcsHandles() zurück.
     *
     * @return string[]
     */
    public static function blockHandles($roh)
    {
        $roh = trim((string) $roh);

        if ($roh === '__keine__') {
            return [];
        }

        if ($roh === '') {
            return self::standardIcsHandles();
        }

        $katalog = self::katalog();
        $raus = [];
        foreach (explode(',', $roh) as $teil) {
            $teil = trim($teil);
            if ($teil !== '' && isset($katalog[$teil]) && !in_array($teil, $raus, true)) {
                $raus[] = $teil;
            }
        }

        return $raus;
    }

    /**
     * Erzeugt einen URL- und CalDAV-tauglichen Handle/Slug.
     */
    public static function slugifizieren($text, $max = 48)
    {
        $text = (string) $text;
        $text = str_replace(
            ['ä', 'Ä', 'ö', 'Ö', 'ü', 'Ü', 'ß'],
            ['ae', 'ae', 'oe', 'oe', 'ue', 'ue', 'ss'],
            $text
        );
        $text = strtolower($text);
        $text = preg_replace('/[^a-z0-9]+/', '-', $text);
        $text = trim((string) $text, '-');

        if ($max > 0 && strlen($text) > $max) {
            $text = rtrim(substr($text, 0, $max), '-');
        }

        return $text;
    }

    /**
     * Normalisiert einen Hex-Farbwert auf #RRGGBB.
     */
    public static function normalisiereFarbe($wert, $ersatz = '#0E4278')
    {
        $wert = strtoupper(trim((string) $wert));
        if (preg_match('/^#[0-9A-F]{6}$/', $wert)) {
            return $wert;
        }
        if (preg_match('/^[0-9A-F]{6}$/', $wert)) {
            return '#' . $wert;
        }

        return strtoupper($ersatz);
    }

    /**
     * Berechnet eine barrierearme Textfarbe für die gegebene
     * Hintergrundfarbe (bevorzugt BdP-Dunkelblau #0E4278 auf hellen
     * Flächen wie Wölflingsgelb).
     */
    public static function kontrastFuer($hex)
    {
        $hex = self::normalisiereFarbe($hex, '#0E4278');
        $lumBg = self::luminanz($hex);

        $blau = '#0E4278';
        $weiss = '#FFFFFF';
        $dunkel = '#111827';

        $kBlau = self::kontrastVerhaeltnis($lumBg, self::luminanz($blau));
        $kWeiss = self::kontrastVerhaeltnis($lumBg, self::luminanz($weiss));
        $kDunkel = self::kontrastVerhaeltnis($lumBg, self::luminanz($dunkel));

        if ($kBlau >= 4.5 && $kBlau > $kWeiss) {
            return $blau;
        }

        return $kWeiss >= $kDunkel ? $weiss : $dunkel;
    }

    protected static function luminanz($hex)
    {
        $hex = ltrim($hex, '#');
        $r = hexdec(substr($hex, 0, 2)) / 255;
        $g = hexdec(substr($hex, 2, 2)) / 255;
        $b = hexdec(substr($hex, 4, 2)) / 255;

        $lin = static function ($c) {
            return $c <= 0.03928 ? ($c / 12.92) : pow(($c + 0.055) / 1.055, 2.4);
        };

        return 0.2126 * $lin($r) + 0.7152 * $lin($g) + 0.0722 * $lin($b);
    }

    protected static function kontrastVerhaeltnis($l1, $l2)
    {
        $hell = max($l1, $l2);
        $dunkel = min($l1, $l2);

        return ($hell + 0.05) / ($dunkel + 0.05);
    }

    /**
     * Legt eine Kategorie an oder aktualisiert sie.
     *
     * Bei vorhandenen Kategorien bleibt der Handle unverändert, damit
     * bestehende Termine, Blockfilter, Feeds und CalDAV-Adressen stabil
     * bleiben.
     *
     * @throws \InvalidArgumentException
     */
    public static function sichern(array $daten, $kategorieID = 0)
    {
        $db = self::db();
        $kategorieID = (int) $kategorieID;

        $name = mb_substr(trim((string) ($daten['name'] ?? '')), 0, 120);
        if ($name === '') {
            throw new \InvalidArgumentException('Die Kategorie braucht einen Namen.');
        }

        $kurz = mb_substr(trim((string) ($daten['kurz'] ?? '')), 0, 48);
        if ($kurz === '') {
            $kurz = mb_substr($name, 0, 48);
        }

        $farbe = self::normalisiereFarbe($daten['farbe'] ?? '#0E4278', '');
        if ($farbe === '') {
            throw new \InvalidArgumentException('Bitte eine gültige Hex-Farbe im Format #RRGGBB angeben.');
        }

        $kontrastRoh = trim((string) ($daten['kontrast'] ?? ''));
        if ($kontrastRoh !== '' && strtoupper($kontrastRoh) !== 'AUTO') {
            $kontrast = self::normalisiereFarbe($kontrastRoh, '');
            if ($kontrast === '') {
                throw new \InvalidArgumentException('Bitte eine gültige Kontrastfarbe im Format #RRGGBB angeben oder leer lassen.');
            }
        } else {
            $kontrast = self::kontrastFuer($farbe);
        }

        $satz = [
            'name' => $name,
            'kurz' => $kurz,
            'farbe' => $farbe,
            'kontrast' => $kontrast,
            'standardIcs' => empty($daten['standardIcs']) ? 0 : 1,
            'sortierung' => (int) ($daten['sortierung'] ?? 0),
        ];

        if ($kategorieID > 0) {
            $vorhanden = self::einerNachId($kategorieID);
            if (!$vorhanden) {
                throw new \InvalidArgumentException('Die Kategorie existiert nicht mehr.');
            }

            $db->update('BdPKalenderKategorien', $satz, ['kategorieID' => $kategorieID]);
            self::leereCache();

            return $kategorieID;
        }

        $handleBasis = trim((string) ($daten['handle'] ?? ''));
        $handle = self::slugifizieren($handleBasis !== '' ? $handleBasis : $name, 48);

        if ($handle === '' || in_array($handle, ['__keine__', 'standard'], true)) {
            throw new \InvalidArgumentException('Bitte ein gültiges Kürzel (nur Kleinbuchstaben, Ziffern und Bindestriche) wählen.');
        }

        $existiert = $db->fetchOne(
            'SELECT kategorieID FROM BdPKalenderKategorien WHERE handle = ?',
            [$handle]
        );
        if ($existiert) {
            throw new \InvalidArgumentException('Eine Kategorie mit dem Kürzel „' . $handle . '“ existiert bereits.');
        }

        $satz['handle'] = $handle;
        $satz['angelegt'] = date('Y-m-d H:i:s');
        if (!isset($daten['sortierung']) || $daten['sortierung'] === '') {
            $satz['sortierung'] = (int) $db->fetchOne(
                'SELECT COALESCE(MAX(sortierung), 0) + 10 FROM BdPKalenderKategorien'
            );
        }

        $db->insert('BdPKalenderKategorien', $satz);
        self::leereCache();

        return (int) $db->lastInsertId();
    }

    /**
     * Löscht eine Kategorie und weist betroffene Termine und Ideen
     * einer Ersatzkategorie zu. Bereinigt außerdem Blockfilter, Feeds
     * und CalDAV-Zugänge.
     *
     * @throws \InvalidArgumentException
     */
    public static function loeschen($kategorieID, $ersatzHandle)
    {
        $katalog = self::katalog();
        if (count($katalog) <= 1) {
            throw new \InvalidArgumentException('Es muss mindestens eine Kategorie erhalten bleiben.');
        }

        $ziel = self::einerNachId($kategorieID);
        if (!$ziel) {
            throw new \InvalidArgumentException('Die Kategorie existiert nicht mehr.');
        }

        $ersatzHandle = (string) $ersatzHandle;
        if (!isset($katalog[$ersatzHandle]) || $ersatzHandle === $ziel['handle']) {
            throw new \InvalidArgumentException('Bitte eine gültige Ersatzkategorie wählen.');
        }

        $db = self::db();
        $alterHandle = $ziel['handle'];

        $db->executeStatement(
            'UPDATE BdPTermine SET stufe = ?, sequenz = COALESCE(sequenz, 0) + 1, geaendert = ? WHERE stufe = ?',
            [$ersatzHandle, date('Y-m-d H:i:s'), $alterHandle]
        );
        $db->executeStatement(
            'UPDATE BdPPlanungsideen SET stufe = ? WHERE stufe = ?',
            [$ersatzHandle, $alterHandle]
        );

        // Kalenderblöcke bereinigen
        $bloecke = $db->fetchAllAssociative('SELECT bID, stufen FROM btBdPKalender');
        foreach ($bloecke as $b) {
            $alt = trim((string) ($b['stufen'] ?? ''));
            if ($alt === '' || $alt === '__keine__') {
                continue;
            }
            $liste = array_values(array_filter(array_map('trim', explode(',', $alt)), static function ($h) use ($alterHandle) {
                return $h !== '' && $h !== $alterHandle;
            }));
            $neu = count($liste) > 0 ? implode(',', $liste) : '__keine__';
            if ($neu !== $alt) {
                $db->update('btBdPKalender', ['stufen' => $neu], ['bID' => (int) $b['bID']]);
            }
        }

        // Feeds bereinigen
        try {
            $feeds = $db->fetchAllAssociative('SELECT feedID, kategorien FROM BdPKalenderFeeds');
            foreach ($feeds as $f) {
                $alt = trim((string) ($f['kategorien'] ?? ''));
                if ($alt === '') {
                    continue;
                }
                $liste = array_values(array_filter(array_map('trim', explode(',', $alt)), static function ($h) use ($alterHandle) {
                    return $h !== '' && $h !== $alterHandle;
                }));
                $neu = implode(',', $liste);
                if ($neu !== $alt) {
                    $db->update('BdPKalenderFeeds', ['kategorien' => $neu], ['feedID' => (int) $f['feedID']]);
                }
            }
        } catch (\Throwable $e) {
            // ignorieren, falls Tabelle noch nicht vorhanden
        }

        // CalDAV-Zugänge bereinigen ('*' bleibt unverändert)
        try {
            $zugaenge = $db->fetchAllAssociative('SELECT zugangID, kategorien FROM BdPKalenderZugaenge');
            foreach ($zugaenge as $z) {
                $alt = trim((string) ($z['kategorien'] ?? ''));
                if ($alt === '' || $alt === '*') {
                    continue;
                }
                $liste = array_values(array_filter(array_map('trim', explode(',', $alt)), static function ($h) use ($alterHandle) {
                    return $h !== '' && $h !== $alterHandle;
                }));
                $neu = implode(',', $liste);
                if ($neu !== $alt) {
                    $db->update('BdPKalenderZugaenge', ['kategorien' => $neu], ['zugangID' => (int) $z['zugangID']]);
                }
            }
        } catch (\Throwable $e) {
            // ignorieren, falls Tabelle noch nicht vorhanden
        }

        $db->delete('BdPKalenderKategorien', ['kategorieID' => (int) $ziel['kategorieID']]);
        self::leereCache();
    }

    /**
     * Anzahl der Termine je Kategorie-Handle.
     *
     * @return array<string, int>
     */
    public static function terminZahlen()
    {
        $zeilen = self::db()->fetchAllAssociative(
            'SELECT stufe, COUNT(*) AS anzahl FROM BdPTermine GROUP BY stufe'
        );

        $zahlen = [];
        foreach ($zeilen as $z) {
            $zahlen[(string) $z['stufe']] = (int) $z['anzahl'];
        }

        return $zahlen;
    }
}
