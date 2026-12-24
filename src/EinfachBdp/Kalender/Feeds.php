<?php

namespace EinfachBdP\Kalender;

defined('C5_EXECUTE') or die('Access Denied.');

use Concrete\Core\Support\Facade\Application;
use Concrete\Core\Support\Facade\Url;

/**
 * Verwaltung zusätzlicher ICS-Abos (Feeds) mit eigener
 * Kategorieauswahl.
 *
 * Öffentliche Feeds (geheimToken leer) liegen unter
 *   /kalender/abo/{slug}.ics
 * und dürfen im Kalenderblock für das Abo-Fenster freigegeben werden.
 *
 * Geschützte Feeds tragen einen zufälligen 32-Zeichen-Token und sind
 * ausschließlich unter
 *   /kalender/abo/{slug}-{token}.ics
 * erreichbar — etwa für interne Kategorien oder Entwurfsvorschauen.
 */
class Feeds
{
    protected static function db()
    {
        return Application::getFacadeApplication()->make('database')->connection();
    }

    /**
     * Alle Feeds für das Dashboard.
     *
     * @return array[]
     */
    public static function alle()
    {
        try {
            return self::db()->fetchAllAssociative(
                'SELECT * FROM BdPKalenderFeeds ORDER BY titel ASC, feedID ASC'
            );
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Aktive öffentliche Feeds (ohne geheimen Token).
     *
     * @return array[]
     */
    public static function oeffentliche()
    {
        try {
            return self::db()->fetchAllAssociative(
                "SELECT * FROM BdPKalenderFeeds WHERE aktiv = 1 AND geheimToken = '' ORDER BY titel ASC, feedID ASC"
            );
        } catch (\Throwable $e) {
            return [];
        }
    }

    public static function einer($feedID)
    {
        $zeile = self::db()->fetchAssociative(
            'SELECT * FROM BdPKalenderFeeds WHERE feedID = ?',
            [(int) $feedID]
        );

        return $zeile ?: null;
    }

    /**
     * Löst die URL-Kennung aus /kalender/abo/{kennung}.ics auf.
     */
    public static function nachKennung($kennung)
    {
        $kennung = trim((string) $kennung);
        if ($kennung === '') {
            return null;
        }

        $db = self::db();

        // Öffentlicher Feed
        $oeffentlich = $db->fetchAssociative(
            "SELECT * FROM BdPKalenderFeeds WHERE slug = ? AND geheimToken = '' AND aktiv = 1",
            [$kennung]
        );
        if ($oeffentlich) {
            return $oeffentlich;
        }

        // Geschützter Token-Feed: {slug}-{32 hex chars}
        if (preg_match('/^([a-z0-9_-]+)-([a-f0-9]{32})$/', $kennung, $treffer)) {
            $slug = $treffer[1];
            $token = $treffer[2];

            $zeile = $db->fetchAssociative(
                "SELECT * FROM BdPKalenderFeeds WHERE slug = ? AND geheimToken <> '' AND aktiv = 1",
                [$slug]
            );
            if ($zeile && hash_equals((string) $zeile['geheimToken'], $token)) {
                return $zeile;
            }
        }

        return null;
    }

    /**
     * Gültige Kategorie-Handles dieses Feeds.
     *
     * @return string[]
     */
    public static function kategorienListe(array $feed)
    {
        $roh = trim((string) ($feed['kategorien'] ?? ''));
        if ($roh === '') {
            return [];
        }

        $katalog = Kategorien::katalog();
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
     * @throws \InvalidArgumentException
     */
    public static function sichern(array $daten, $feedID = 0)
    {
        $db = self::db();
        $feedID = (int) $feedID;

        $titel = mb_substr(trim((string) ($daten['titel'] ?? '')), 0, 120);
        if ($titel === '') {
            throw new \InvalidArgumentException('Das Kalender-Abo braucht einen Titel.');
        }

        $slugRoh = trim((string) ($daten['slug'] ?? ''));
        $slug = Kategorien::slugifizieren($slugRoh !== '' ? $slugRoh : $titel, 64);

        if ($slug === '' || in_array($slug, ['standard', '__keine__'], true)) {
            throw new \InvalidArgumentException('Bitte ein gültiges URL-Kürzel wählen.');
        }
        if (preg_match('/-[a-f0-9]{32}$/', $slug)) {
            throw new \InvalidArgumentException('Das URL-Kürzel darf nicht auf einen 32-stelligen Hex-Token enden.');
        }

        $kollision = $db->fetchOne(
            'SELECT feedID FROM BdPKalenderFeeds WHERE slug = ? AND feedID <> ?',
            [$slug, $feedID]
        );
        if ($kollision) {
            throw new \InvalidArgumentException('Ein Kalender-Abo mit dem Kürzel „' . $slug . '“ existiert bereits.');
        }

        $kategorien = [];
        foreach ((array) ($daten['kategorien'] ?? []) as $h) {
            $h = (string) $h;
            if (Kategorien::gibt($h) && !in_array($h, $kategorien, true)) {
                $kategorien[] = $h;
            }
        }

        $geschuetzt = !empty($daten['geschuetzt']);
        $alt = $feedID > 0 ? self::einer($feedID) : null;

        if ($geschuetzt) {
            $token = ($alt && $alt['geheimToken'] !== '')
                ? (string) $alt['geheimToken']
                : bin2hex(random_bytes(16));
            $mitEntwuerfen = empty($daten['mitEntwuerfen']) ? 0 : 1;
        } else {
            $token = '';
            $mitEntwuerfen = 0;
        }

        $satz = [
            'slug' => $slug,
            'titel' => $titel,
            'kategorien' => implode(',', $kategorien),
            'geheimToken' => $token,
            'mitEntwuerfen' => $mitEntwuerfen,
            'aktiv' => empty($daten['aktiv']) ? 0 : 1,
        ];

        if ($feedID > 0) {
            if (!$alt) {
                throw new \InvalidArgumentException('Das Kalender-Abo existiert nicht mehr.');
            }
            $db->update('BdPKalenderFeeds', $satz, ['feedID' => $feedID]);

            return $feedID;
        }

        $satz['angelegt'] = date('Y-m-d H:i:s');
        $db->insert('BdPKalenderFeeds', $satz);

        return (int) $db->lastInsertId();
    }

    /**
     * Erzeugt einen neuen 32-Zeichen-Token und macht den alten Link
     * sofort ungültig.
     */
    public static function tokenErneuern($feedID)
    {
        $feed = self::einer($feedID);
        if (!$feed) {
            return '';
        }

        $token = bin2hex(random_bytes(16));
        self::db()->update('BdPKalenderFeeds', [
            'geheimToken' => $token,
        ], ['feedID' => (int) $feedID]);

        return $token;
    }

    public static function loeschen($feedID)
    {
        $feed = self::einer($feedID);
        if (!$feed) {
            return;
        }

        $db = self::db();
        $slug = (string) $feed['slug'];

        // Aus btBdPKalender.aboFeeds entfernen
        $bloecke = $db->fetchAllAssociative('SELECT bID, aboFeeds FROM btBdPKalender');
        foreach ($bloecke as $b) {
            $alt = trim((string) ($b['aboFeeds'] ?? ''));
            if ($alt === '' || $alt === '__keine__') {
                continue;
            }
            $liste = array_values(array_filter(array_map('trim', explode(',', $alt)), static function ($s) use ($slug) {
                return $s !== '' && $s !== $slug;
            }));
            $neu = count($liste) > 0 ? implode(',', $liste) : '__keine__';
            if ($neu !== $alt) {
                $db->update('btBdPKalender', ['aboFeeds' => $neu], ['bID' => (int) $b['bID']]);
            }
        }

        $db->delete('BdPKalenderFeeds', ['feedID' => (int) $feedID]);
    }

    public static function url(array $feed)
    {
        $kennung = $feed['slug'] . ($feed['geheimToken'] !== '' ? '-' . $feed['geheimToken'] : '');

        return (string) Url::to('/kalender/abo/' . $kennung . '.ics');
    }
}
