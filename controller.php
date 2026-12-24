<?php

namespace Concrete\Package\EinfachBdp;

defined('C5_EXECUTE') or die('Access Denied.');

use Concrete\Core\Asset\Asset;
use Concrete\Core\Asset\AssetList;
use Concrete\Core\Block\BlockType\BlockType;
use Concrete\Core\Block\BlockType\Set as BlockTypeSet;
use Concrete\Core\Package\Package;
use Concrete\Core\Page\Page;
use Concrete\Core\Page\Single as SinglePage;
use Concrete\Core\Page\Theme\Theme as PageTheme;
use Concrete\Core\Routing\RouterInterface;
use Concrete\Core\Support\Facade\Application;
use Concrete\Core\User\Group\Group;
use EinfachBdP\Kalender\Kategorien;

/**
 * Paket „einfachBdP“ — Theme und Redaktionswerkzeuge für BdP-Ortsgruppen.
 *
 * Ablage der Daten
 * ----------------
 * Wiederholbare Listen (Hero-Folien, Antragsschritte, Produkte,
 * Galeriebilder, Telefonnummern) liegen als JSON in einer Spalte des
 * jeweiligen Blocks. Das spart je Block eine Kindtabelle, und da die
 * Listen nur im Block selbst gelesen werden, gibt es nichts, was man
 * über SQL suchen müsste.
 *
 * Termine sind die Ausnahme: sie stehen in einer eigenen Tabelle
 * (BdPTermine). Sie werden von mehreren Stellen gelesen — vom
 * Kalenderblock, von den iCal-Abos, vom CalDAV-Server und von den
 * Dashboard-Masken — und müssen nach Datum sortierbar sein.
 */
class Controller extends Package
{
    protected $pkgHandle = 'einfach_bdp';
    protected $appVersionRequired = '9.0.0';
    protected $pkgVersion = '2.0.1';
    protected $pkgAutoloaderRegistries = [
        'src/EinfachBdp' => '\EinfachBdP',
    ];

    /**
     * Blocktypen des Pakets in der Reihenfolge, in der sie im
     * Hinzufügen-Menü stehen sollen.
     */
    const BLOCKTYPEN = [
        'bdp_kopfzeile',
        'bdp_seitenkopf',
        'bdp_hero',
        'bdp_fotostrecke',
        'bdp_abschnitt',
        'bdp_bild',
        'bdp_video',
        'bdp_kacheln',
        'bdp_eckdaten',
        'bdp_dateien',
        'bdp_glossar',
        'bdp_galerie',
        'bdp_kalender',
        'bdp_karte',
        'bdp_einwilligung',
        'bdp_konto',
        'bdp_aufnahme',
        'bdp_kaemmerei',
        'bdp_telefon',
        'bdp_fuss',
    ];

    public function getPackageName()
    {
        return t('einfachBdP');
    }

    public function getPackageDescription()
    {
        return t('Theme, Blöcke und Werkzeuge für BdP-Ortsgruppen: Seitenkopf, Hero, Galerie, Kalender mit eigenen Kategorien/ICS-Abos/CalDAV, Aufnahmeantrag, Kämmerei und Telefonnummern.');
    }

    public function install()
    {
        $paket = parent::install();
        $this->installiereInhalte($paket);
    }

    public function upgrade()
    {
        parent::upgrade();
        $this->installiereInhalte($this->getPackageEntity());
    }

    /**
     * Theme, Blocktypen, Dashboard-Seiten, Startkategorien und Migrationen.
     * Wird auch beim Upgrade durchlaufen, damit neu hinzugekommene Blöcke
     * und Dashboard-Seiten ohne Neuinstallation erscheinen.
     */
    protected function installiereInhalte($paket)
    {
        $theme = PageTheme::getByHandle('einfach_bdp');
        if (!is_object($theme)) {
            PageTheme::add('einfach_bdp', $paket);
        }

        $satz = BlockTypeSet::getByHandle('einfach_bdp');
        if (!is_object($satz)) {
            $satz = BlockTypeSet::add('einfach_bdp', t('einfachBdP'), $paket);
        }

        foreach (self::BLOCKTYPEN as $handle) {
            $bt = BlockType::getByHandle($handle);
            if (!is_object($bt)) {
                $bt = BlockType::installBlockType($handle, $paket);
            }
            if (is_object($bt) && is_object($satz)) {
                $satz->addBlockType($bt);
            }
        }

        $admins = Group::getByID(ADMIN_GROUP_ID);

        $this->einzelseite($paket, '/dashboard/einfach_bdp', t('einfachBdP'), t('Termine und Einstellungen'), $admins);
        $this->einzelseite($paket, '/dashboard/einfach_bdp/stamm', t('Stamm'), t('Stammesname, Ort, Logo und Topbar-Links'), $admins);
        $this->einzelseite($paket, '/dashboard/einfach_bdp/termine', t('Termine'), t('Termine des Stammeskalenders pflegen'), $admins);
        $this->einzelseite($paket, '/dashboard/einfach_bdp/planung', t('Jahresplanung'), t('Termine eines Jahres per Ziehen anordnen'), $admins);
        $this->einzelseite($paket, '/dashboard/einfach_bdp/kategorien', t('Kategorien & ICS-Abos'), t('Eigene Kategorien, Standard-ICS und zusätzliche Kalender-Abos verwalten'), $admins);
        $this->einzelseite($paket, '/dashboard/einfach_bdp/caldav', t('CalDAV-Zugänge'), t('App-Zugänge und Serverdiagnose für den CalDAV-Abgleich'), $admins);

        Kategorien::sicherstellen();
        $this->migriereKalenderBloecke();
    }

    /**
     * Bestehende Kalenderblöcke auf explizite Auswahl umstellen,
     * damit später neu angelegte Kategorien niemals ungefragt auf
     * öffentlichen Seiten erscheinen.
     */
    protected function migriereKalenderBloecke()
    {
        try {
            $db = Application::getFacadeApplication()->make('database')->connection();
            $db->executeStatement(
                "UPDATE btBdPKalender
                    SET stufen = 'woelflinge,pfadfinder,ranger,alle'
                  WHERE stufen IS NULL OR TRIM(stufen) = ''"
            );
            $db->executeStatement(
                "UPDATE btBdPKalender
                    SET aboFeeds = 'standard'
                  WHERE aboFeeds IS NULL OR TRIM(aboFeeds) = ''"
            );
        } catch (\Throwable $e) {
            // Spalte oder Tabelle wird beim Upgrade ggf. erst angelegt.
        }
    }

    protected function einzelseite($paket, $pfad, $name, $beschreibung, $admins = null)
    {
        $seite = Page::getByPath($pfad);

        if (!is_object($seite) || $seite->isError()) {
            $seite = SinglePage::add($pfad, $paket);
        }

        if (is_object($seite) && !$seite->isError()) {
            $seite->update(['cName' => $name, 'cDescription' => $beschreibung]);
            if (is_object($admins)) {
                $seite->assignPermissions($admins, ['view_page']);
            }
        }

        return $seite;
    }

    /**
     * Routen für ICS-Abos, JSON-Daten, CalDAV und Telefon-Freigabe.
     */
    public function on_start()
    {
        /** @var RouterInterface $router */
        $router = $this->app->make(RouterInterface::class);
        $router->get('/kalender/termine.ics', '\EinfachBdP\Kalender\Ausgabe::ical');
        $router->get('/kalender/abo/{kennung}.ics', '\EinfachBdP\Kalender\Ausgabe::abo')
            ->setRequirements(['kennung' => '[a-zA-Z0-9_-]+']);
        $router->get('/kalender/daten', '\EinfachBdP\Kalender\Ausgabe::daten');

        // CalDAV-Auto-Discovery & WebDAV-Endpunkte (alle HTTP-Methoden inkl. PROPFIND/REPORT/MOVE)
        $router->get('/.well-known/caldav', '\EinfachBdP\Kalender\CalDav\Server::wellKnown')
            ->setMethods([]);
        $router->all('/caldav', '\EinfachBdP\Kalender\CalDav\Server::handle')
            ->setMethods([]);
        $router->all('/caldav/{pfad}', '\EinfachBdP\Kalender\CalDav\Server::handle')
            ->setRequirements(['pfad' => '.+'])
            ->setMethods([]);

        $router->get('/telefon/konfig', '\EinfachBdP\Telefon\Endpunkt::konfig');
        $router->post('/telefon/pruefen', '\EinfachBdP\Telefon\Endpunkt::pruefen');
        $router->get('/telefon/nummern', '\EinfachBdP\Telefon\Endpunkt::nummern');

        $this->videoAssets();
    }

    /**
     * Plyr, Einwilligung und GiroCode-Skripte als Assets anmelden.
     */
    protected function videoAssets()
    {
        $liste = AssetList::getInstance();
        $einstellungen = [
            'version' => '3.7.8',
            'position' => Asset::ASSET_POSITION_FOOTER,
            'minify' => false,
            'combine' => false,
        ];

        $liste->register('css', 'einfach_bdp/plyr', 'css/plyr.css', [
            'version' => '3.7.8',
            'position' => Asset::ASSET_POSITION_HEADER,
            'minify' => false,
            'combine' => false,
        ], $this);

        $liste->register('javascript', 'einfach_bdp/plyr', 'js/plyr.js', $einstellungen, $this);
        $liste->register('javascript', 'einfach_bdp/video', 'js/video.js', [
            'version' => '1.0',
            'position' => Asset::ASSET_POSITION_FOOTER,
            'minify' => false,
            'combine' => false,
        ], $this);

        $liste->register('javascript', 'einfach_bdp/einwilligung', 'js/einwilligung.js', [
            'version' => '1.0',
            'position' => Asset::ASSET_POSITION_FOOTER,
            'minify' => false,
            'combine' => false,
        ], $this);

        $liste->register('javascript', 'einfach_bdp/konto', 'js/konto.js', [
            'version' => '1.0',
            'position' => Asset::ASSET_POSITION_FOOTER,
            'minify' => false,
            'combine' => false,
        ], $this);
    }
}
