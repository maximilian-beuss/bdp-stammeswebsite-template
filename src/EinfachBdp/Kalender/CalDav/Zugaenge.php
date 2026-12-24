<?php

namespace EinfachBdP\Kalender\CalDav;

defined('C5_EXECUTE') or die('Access Denied.');

use Concrete\Core\Support\Facade\Application;
use EinfachBdP\Kalender\Kategorien;

/**
 * Verwaltung dedizierter CalDAV-App-Zugänge.
 *
 * Getrennt von den ConcreteCMS-Adminpasswörtern: Jeder Zugang hat ein
 * eigenes, zufällig erzeugtes Passwort (nur als Hash gespeichert),
 * eigene Rechte (nur_lesen | schreiben) und eine wählbare Liste
 * erlaubter Kategorien ('*' = alle, auch künftige).
 */
class Zugaenge
{
    const ALPHABET = 'abcdefghijkmnopqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    protected static function db()
    {
        return Application::getFacadeApplication()->make('database')->connection();
    }

    public static function alle()
    {
        try {
            return self::db()->fetchAllAssociative(
                'SELECT * FROM BdPKalenderZugaenge ORDER BY bezeichnung ASC, zugangID ASC'
            );
        } catch (\Throwable $e) {
            return [];
        }
    }

    public static function einer($zugangID)
    {
        $zeile = self::db()->fetchAssociative(
            'SELECT * FROM BdPKalenderZugaenge WHERE zugangID = ?',
            [(int) $zugangID]
        );

        return $zeile ?: null;
    }

    public static function nachBenutzer($benutzer)
    {
        $zeile = self::db()->fetchAssociative(
            'SELECT * FROM BdPKalenderZugaenge WHERE benutzer = ?',
            [(string) $benutzer]
        );

        return $zeile ?: null;
    }

    public static function erzeugePasswort()
    {
        $len = strlen(self::ALPHABET);
        $gruppen = [];

        for ($g = 0; $g < 6; ++$g) {
            $teil = '';
            for ($i = 0; $i < 4; ++$i) {
                $teil .= self::ALPHABET[random_int(0, $len - 1)];
            }
            $gruppen[] = $teil;
        }

        return implode('-', $gruppen);
    }

    /**
     * Legt einen neuen CalDAV-Zugang an und gibt ID + einmaliges
     * Klartext-Passwort zurück.
     *
     * @return array{zugangID:int,passwort:string,benutzer:string}
     *
     * @throws \InvalidArgumentException
     */
    public static function anlegen(array $daten)
    {
        $db = self::db();

        $bezeichnung = mb_substr(trim((string) ($daten['bezeichnung'] ?? '')), 0, 120);
        if ($bezeichnung === '') {
            throw new \InvalidArgumentException('Der Zugang braucht eine Bezeichnung (z. B. „iPhone & Mac“).');
        }

        $benutzerRoh = trim((string) ($daten['benutzer'] ?? ''));
        $benutzer = Kategorien::slugifizieren($benutzerRoh !== '' ? $benutzerRoh : $bezeichnung, 64);
        if ($benutzer === '') {
            throw new \InvalidArgumentException('Bitte einen gültigen Benutzernamen angeben.');
        }

        if (self::nachBenutzer($benutzer)) {
            throw new \InvalidArgumentException('Der Benutzername „' . $benutzer . '“ ist bereits vergeben.');
        }

        $modus = ($daten['modus'] ?? 'schreiben') === 'nur_lesen' ? 'nur_lesen' : 'schreiben';
        $kategorien = self::serialisiereKategorien($daten);
        $passwort = self::erzeugePasswort();

        $db->insert('BdPKalenderZugaenge', [
            'benutzer' => $benutzer,
            'passwortHash' => password_hash($passwort, PASSWORD_DEFAULT),
            'bezeichnung' => $bezeichnung,
            'modus' => $modus,
            'kategorien' => $kategorien,
            'mitEntwuerfen' => empty($daten['mitEntwuerfen']) ? 0 : 1,
            'aktiv' => isset($daten['aktiv']) ? (empty($daten['aktiv']) ? 0 : 1) : 1,
            'zuletztGenutzt' => null,
            'angelegt' => date('Y-m-d H:i:s'),
        ]);

        return [
            'zugangID' => (int) $db->lastInsertId(),
            'benutzer' => $benutzer,
            'passwort' => $passwort,
        ];
    }

    /**
     * Aktualisiert Bezeichnung, Rechte und Kategorien eines Zugangs.
     * Benutzername und Passwort bleiben unverändert.
     *
     * @throws \InvalidArgumentException
     */
    public static function aktualisieren($zugangID, array $daten)
    {
        $zugangID = (int) $zugangID;
        $alt = self::einer($zugangID);
        if (!$alt) {
            throw new \InvalidArgumentException('Der Zugang existiert nicht mehr.');
        }

        $bezeichnung = mb_substr(trim((string) ($daten['bezeichnung'] ?? '')), 0, 120);
        if ($bezeichnung === '') {
            throw new \InvalidArgumentException('Der Zugang braucht eine Bezeichnung.');
        }

        $modus = ($daten['modus'] ?? 'schreiben') === 'nur_lesen' ? 'nur_lesen' : 'schreiben';

        self::db()->update('BdPKalenderZugaenge', [
            'bezeichnung' => $bezeichnung,
            'modus' => $modus,
            'kategorien' => self::serialisiereKategorien($daten),
            'mitEntwuerfen' => empty($daten['mitEntwuerfen']) ? 0 : 1,
            'aktiv' => empty($daten['aktiv']) ? 0 : 1,
        ], ['zugangID' => $zugangID]);
    }

    public static function aktivSetzen($zugangID, $aktiv)
    {
        self::db()->update('BdPKalenderZugaenge', [
            'aktiv' => $aktiv ? 1 : 0,
        ], ['zugangID' => (int) $zugangID]);
    }

    public static function passwortErneuern($zugangID)
    {
        $alt = self::einer($zugangID);
        if (!$alt) {
            return '';
        }

        $passwort = self::erzeugePasswort();
        self::db()->update('BdPKalenderZugaenge', [
            'passwortHash' => password_hash($passwort, PASSWORD_DEFAULT),
        ], ['zugangID' => (int) $zugangID]);

        return $passwort;
    }

    public static function loeschen($zugangID)
    {
        self::db()->delete('BdPKalenderZugaenge', ['zugangID' => (int) $zugangID]);
    }

    /**
     * Prüft Benutzername + App-Passwort für HTTP Basic Auth.
     */
    public static function authentifizieren($benutzer, $passwort)
    {
        $benutzer = trim((string) $benutzer);
        $passwort = (string) $passwort;

        if ($benutzer === '' || $passwort === '') {
            return null;
        }

        $zeile = self::db()->fetchAssociative(
            'SELECT * FROM BdPKalenderZugaenge WHERE benutzer = ? AND aktiv = 1',
            [$benutzer]
        );
        if (!$zeile || !password_verify($passwort, (string) $zeile['passwortHash'])) {
            return null;
        }

        // Zeitstempel maximal einmal pro Minute aktualisieren, damit
        // parallele CalDAV-Anfragen keine unnötige Schreiblast erzeugen.
        $zuletzt = !empty($zeile['zuletztGenutzt']) ? strtotime((string) $zeile['zuletztGenutzt']) : 0;
        if (time() - $zuletzt >= 60) {
            self::db()->update('BdPKalenderZugaenge', [
                'zuletztGenutzt' => date('Y-m-d H:i:s'),
            ], ['zugangID' => (int) $zeile['zugangID']]);
        }

        return $zeile;
    }

    /**
     * Alle Kategorien, die dieser Zugang sehen (und ggf. schreiben) darf.
     *
     * @return array<string, array>
     */
    public static function erlaubteKategorien(array $zugang)
    {
        $katalog = Kategorien::katalog();
        $roh = trim((string) ($zugang['kategorien'] ?? ''));

        if ($roh === '*') {
            return $katalog;
        }
        if ($roh === '') {
            return [];
        }

        $erlaubt = [];
        foreach (explode(',', $roh) as $teil) {
            $teil = trim($teil);
            if ($teil !== '' && isset($katalog[$teil])) {
                $erlaubt[$teil] = $katalog[$teil];
            }
        }

        return $erlaubt;
    }

    public static function darfSchreiben(array $zugang)
    {
        return ($zugang['modus'] ?? '') === 'schreiben';
    }

    protected static function serialisiereKategorien(array $daten)
    {
        if (!empty($daten['alleKategorien']) || ($daten['kategorien'] ?? '') === '*') {
            return '*';
        }

        $katalog = Kategorien::katalog();
        $liste = [];
        foreach ((array) ($daten['kategorien'] ?? []) as $h) {
            $h = (string) $h;
            if (isset($katalog[$h]) && !in_array($h, $liste, true)) {
                $liste[] = $h;
            }
        }

        return implode(',', $liste);
    }
}
