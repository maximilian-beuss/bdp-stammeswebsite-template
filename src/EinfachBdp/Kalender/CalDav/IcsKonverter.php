<?php

namespace EinfachBdP\Kalender\CalDav;

defined('C5_EXECUTE') or die('Access Denied.');

use Sabre\VObject\DateTimeParser;
use Sabre\VObject\Reader;

/**
 * Konvertiert eine eingehende iCalendar-Ressource (CalDAV PUT) in das
 * Feldformat von EinfachBdP\Kalender\Speicher::sichern().
 *
 * Nutzt das bereits in concrete/vendor mitgelieferte sabre/vobject.
 */
class IcsKonverter
{
    /**
     * @param string     $rohIcs
     * @param string     $kategorieHandle
     * @param string     $dateiname
     * @param bool       $darfEntwuerfe
     * @param array|null $vorhanden
     *
     * @return array
     *
     * @throws \InvalidArgumentException
     */
    public static function ausIcs($rohIcs, $kategorieHandle, $dateiname, $darfEntwuerfe = false, ?array $vorhanden = null)
    {
        $rohIcs = (string) $rohIcs;
        if (trim($rohIcs) === '') {
            throw new \InvalidArgumentException('Leerer Kalendereintrag.');
        }

        try {
            $vcal = Reader::read($rohIcs, Reader::OPTION_FORGIVING);
        } catch (\Throwable $e) {
            throw new \InvalidArgumentException('Ungültiges iCalendar-Format: ' . $e->getMessage());
        }

        $vevent = $vcal->VEVENT ?? null;
        if (!$vevent || !isset($vevent->DTSTART)) {
            throw new \InvalidArgumentException('Die Datei enthält kein gültiges VEVENT mit DTSTART.');
        }

        $tz = new \DateTimeZone('Europe/Berlin');
        $ganztaegig = !$vevent->DTSTART->hasTime();

        if ($ganztaegig) {
            $vonDt = $vevent->DTSTART->getDateTime($tz);
            $vonTag = $vonDt->format('Y-m-d');

            if (isset($vevent->DTEND)) {
                $bisDt = $vevent->DTEND->getDateTime($tz)->modify('-1 day');
                $bisTag = $bisDt->format('Y-m-d');
                if ($bisTag < $vonTag) {
                    $bisTag = $vonTag;
                }
            } elseif (isset($vevent->DURATION)) {
                $intervall = DateTimeParser::parseDuration((string) $vevent->DURATION);
                $bisDt = $vonDt->add($intervall)->modify('-1 day');
                $bisTag = $bisDt->format('Y-m-d');
                if ($bisTag < $vonTag) {
                    $bisTag = $vonTag;
                }
            } else {
                $bisTag = $vonTag;
            }

            $beginn = $vonTag . ' 00:00:00';
            $ende = $bisTag . ' 23:59:00';
        } else {
            $vonDt = $vevent->DTSTART->getDateTime($tz)->setTimezone($tz);

            if (isset($vevent->DTEND)) {
                $bisDt = $vevent->DTEND->getDateTime($tz)->setTimezone($tz);
            } elseif (isset($vevent->DURATION)) {
                $intervall = DateTimeParser::parseDuration((string) $vevent->DURATION);
                $bisDt = $vonDt->add($intervall);
            } else {
                $bisDt = $vonDt;
            }

            if ($bisDt < $vonDt) {
                $bisDt = $vonDt;
            }

            $beginn = $vonDt->format('Y-m-d H:i:s');
            $ende = $bisDt->format('Y-m-d H:i:s');
        }

        $uid = trim((string) ($vevent->UID ?? ''));
        if ($uid === '') {
            $uid = preg_replace('/\.ics$/i', '', (string) $dateiname);
        }

        $titel = trim((string) ($vevent->SUMMARY ?? ''));
        if ($titel === '') {
            $titel = 'Termin';
        }

        $ort = trim((string) ($vevent->LOCATION ?? ''));
        $link = trim((string) ($vevent->URL ?? ''));
        $beschreibung = trim((string) ($vevent->DESCRIPTION ?? ''));

        // Ausgabe::einTermin() hängt "\n" . $link an DESCRIPTION an.
        // Beim Rückschreiben wieder abziehen, damit sich der Link nicht
        // bei jedem Bearbeiten im Client verdoppelt.
        if ($link !== '') {
            $anhang = "\n" . $link;
            if ($beschreibung === $link) {
                $beschreibung = '';
            } elseif (substr($beschreibung, -strlen($anhang)) === $anhang) {
                $beschreibung = trim(substr($beschreibung, 0, -strlen($anhang)));
            }
        }

        $status = strtoupper(trim((string) ($vevent->STATUS ?? '')));
        if ($status === 'TENTATIVE' && $darfEntwuerfe) {
            $entwurf = 1;
        } elseif ($status === 'CONFIRMED') {
            $entwurf = 0;
        } elseif ($vorhanden && !empty($vorhanden['entwurf']) && $status === '') {
            $entwurf = 1;
        } else {
            $entwurf = 0;
        }

        return [
            'titel' => $titel,
            'beginn' => $beginn,
            'ende' => $ende,
            'ganztaegig' => $ganztaegig ? 1 : 0,
            'stufe' => (string) $kategorieHandle,
            'ort' => $ort,
            'beschreibung' => $beschreibung,
            'link' => $link,
            'uid' => $uid,
            'caldavDatei' => (string) $dateiname,
            'entwurf' => $entwurf,
        ];
    }
}
