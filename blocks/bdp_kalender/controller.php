<?php

namespace Concrete\Package\EinfachBdp\Block\BdPKalender;

defined('C5_EXECUTE') or die('Access Denied.');

use Concrete\Core\Block\BlockController;
use Concrete\Core\Support\Facade\Url;
use EinfachBdP\Kalender\Feeds;
use EinfachBdP\Kalender\Kategorien;
use EinfachBdP\Kalender\Speicher;

/**
 * Der Stammeskalender.
 *
 * Der Block bestimmt verbindlich (serverseitig), welche Kategorien
 * auf dieser Seite öffentlich sichtbar sind und welche ICS-Abos im
 * Abo-Dialog angeboten werden.
 */
class Controller extends BlockController
{
    protected $btTable = 'btBdPKalender';
    protected $btInterfaceWidth = 680;
    protected $btInterfaceHeight = 640;
    protected $btCacheBlockRecord = true;
    protected $btCacheBlockOutput = false;
    protected $btDefaultSet = 'einfach_bdp';

    public function getBlockTypeName()
    {
        return t('Kalender');
    }

    public function getBlockTypeDescription()
    {
        return t('Stammeskalender mit Monats-, Halbjahres-, Jahres- und Listenansicht, eigenen Kategorien und wählbaren ICS-Abos.');
    }

    public function add()
    {
        $katalog = Kategorien::katalog();
        $this->set('ansicht', 'monat');
        $this->set('stufen', '');
        $this->set('aboFeeds', 'standard');
        $this->set('zeigeFrei', 1);
        $this->set('zeigeAbo', 1);
        $this->set('zeigeUmschalter', 1);
        $this->set('sechseckAktiviert', 0);
        $this->set('stufenKatalog', $katalog);
        $this->set('gewaehlteStufen', array_keys($katalog));
        $this->set('oeffentlicheFeeds', Feeds::oeffentliche());
        $this->set('gewaehlteFeeds', ['standard']);
    }

    public function edit()
    {
        $this->set('stufenKatalog', Kategorien::katalog());
        $this->set('gewaehlteStufen', Kategorien::blockHandles($this->stufen ?? ''));
        $this->set('oeffentlicheFeeds', Feeds::oeffentliche());
        $this->set('gewaehlteFeeds', $this->feedsAlsListe());
        $this->set('sechseckAktiviert', (int) $this->sechseckAktiviert);
    }

    protected function feedsAlsListe()
    {
        $roh = trim((string) ($this->aboFeeds ?? ''));
        if ($roh === '__keine__') {
            return [];
        }
        if ($roh === '') {
            return ['standard'];
        }

        return array_values(array_filter(array_map('trim', explode(',', $roh)), static function ($s) {
            return $s !== '';
        }));
    }

    public function view()
    {
        $katalog = Kategorien::katalog();
        $gewaehlteStufen = Kategorien::blockHandles($this->stufen ?? '');
        $sichtbarerKatalog = array_intersect_key($katalog, array_flip($gewaehlteStufen));

        $von = date('Y-01-01', strtotime('-1 year'));
        $bis = date('Y-12-31', strtotime('+1 year'));

        // leerHeisstAlle = false: wenn der Admin nichts angekreuzt hat,
        // bleibt der Block leer und zeigt keine fremden Kategorien.
        $termine = Speicher::zeitraum($von, $bis, $gewaehlteStufen, false, false);

        $aboListe = $this->baueAboListe();
        $basisIcal = count($aboListe) > 0 ? $aboListe[0]['icalUrl'] : (string) Url::to('/kalender/termine.ics');

        $this->set('termine', $termine);
        $this->set('kommend', $this->kommende($termine));
        $this->set('stufenKatalog', $sichtbarerKatalog);
        $this->set('gewaehlteStufen', $gewaehlteStufen);
        $this->set('datenUrl', (string) Url::to('/kalender/daten') . '?bID=' . (int) $this->bID);
        $this->set('icalUrl', $basisIcal);
        $this->set('aboListe', $aboListe);
        $this->set('sechseckAktiviert', (int) $this->sechseckAktiviert);
    }

    protected function baueAboListe()
    {
        $gewaehlt = $this->feedsAlsListe();
        if (count($gewaehlt) === 0) {
            return [];
        }

        $oeffentlichNachSlug = [];
        foreach (Feeds::oeffentliche() as $f) {
            $oeffentlichNachSlug[(string) $f['slug']] = $f;
        }

        $liste = [];
        foreach ($gewaehlt as $schluessel) {
            if ($schluessel === 'standard') {
                $url = (string) Url::to('/kalender/termine.ics');
                $liste[] = $this->aboEintrag('standard', t('Stammeskalender (Standard-Abo)'), $url);
            } elseif (isset($oeffentlichNachSlug[$schluessel])) {
                $f = $oeffentlichNachSlug[$schluessel];
                $url = Feeds::url($f);
                $liste[] = $this->aboEintrag($schluessel, (string) $f['titel'], $url);
            }
        }

        return $liste;
    }

    protected function aboEintrag($key, $titel, $icalUrl)
    {
        return [
            'key' => $key,
            'titel' => $titel,
            'icalUrl' => $icalUrl,
            'webcalUrl' => preg_replace('#^https?://#i', 'webcal://', $icalUrl),
            'googleUrl' => 'https://calendar.google.com/calendar/r?cid=' . rawurlencode($icalUrl),
        ];
    }

    protected function kommende(array $termine)
    {
        $grenze = date('Y-m-d', strtotime('-1 month'));
        $raus = [];

        foreach ($termine as $t) {
            if (substr($t['ende'], 0, 10) >= $grenze) {
                $raus[] = $t;
            }
        }

        return $raus;
    }

    public function save($daten)
    {
        $stufen = [];
        foreach ((array) ($daten['stufen'] ?? []) as $s) {
            $s = (string) $s;
            if (Kategorien::gibt($s) && !in_array($s, $stufen, true)) {
                $stufen[] = $s;
            }
        }

        // Bewusst NIE zu '' zusammenfallen lassen, damit neu angelegte
        // Kategorien verborgen bleiben, bis sie hier explizit aktiviert werden.
        $stufenWert = count($stufen) > 0 ? implode(',', $stufen) : '__keine__';

        $erlaubteFeedSlugs = ['standard' => true];
        foreach (Feeds::oeffentliche() as $f) {
            $erlaubteFeedSlugs[(string) $f['slug']] = true;
        }

        $feeds = [];
        foreach ((array) ($daten['aboFeeds'] ?? []) as $slug) {
            $slug = (string) $slug;
            if (isset($erlaubteFeedSlugs[$slug]) && !in_array($slug, $feeds, true)) {
                $feeds[] = $slug;
            }
        }
        $feedsWert = count($feeds) > 0 ? implode(',', $feeds) : '__keine__';

        parent::save([
            'ansicht' => in_array($daten['ansicht'] ?? '', ['monat', 'halbjahr', 'jahr', 'liste'], true)
                ? $daten['ansicht'] : 'monat',
            'stufen' => $stufenWert,
            'aboFeeds' => $feedsWert,
            'zeigeFrei' => empty($daten['zeigeFrei']) ? 0 : 1,
            'zeigeAbo' => empty($daten['zeigeAbo']) ? 0 : 1,
            'zeigeUmschalter' => empty($daten['zeigeUmschalter']) ? 0 : 1,
            'sechseckAktiviert' => empty($daten['sechseckAktiviert']) ? 0 : 1,
        ]);
    }
}
