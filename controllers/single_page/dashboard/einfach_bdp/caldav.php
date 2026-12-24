<?php

namespace Concrete\Package\EinfachBdp\Controller\SinglePage\Dashboard\EinfachBdp;

defined('C5_EXECUTE') or die('Access Denied.');

use Concrete\Core\Page\Controller\DashboardPageController;
use Concrete\Core\Support\Facade\Url;
use EinfachBdP\Kalender\CalDav\Server;
use EinfachBdP\Kalender\CalDav\Zugaenge;
use EinfachBdP\Kalender\Kategorien;

/**
 * Verwaltung von CalDAV-App-Zugängen und Serverdiagnose.
 */
class Caldav extends DashboardPageController
{
    public function view()
    {
        $session = $this->app->make('session');
        $neuesPasswort = $session->get('bdp_caldav_pw_einmal');
        if ($neuesPasswort !== null) {
            $session->remove('bdp_caldav_pw_einmal');
        }

        $this->set('zugaenge', Zugaenge::alle());
        $this->set('kategorien', Kategorien::katalog());
        $this->set('caldavUrl', (string) Url::to('/caldav/'));
        $this->set('bearbeiten', null);
        $this->set('neuesPasswort', $neuesPasswort);
        $this->set('diagnose', null);
    }

    public function bearbeiten($zugangID = 0)
    {
        $this->view();
        $this->set('bearbeiten', Zugaenge::einer($zugangID));
    }

    public function sichern()
    {
        if (!$this->token->validate('bdp_caldav_sichern')) {
            $this->error->add($this->token->getErrorMessage());
        }

        $post = $this->request->request;
        $id = (int) $post->get('zugangID');

        if (!$this->error->has()) {
            try {
                $daten = [
                    'bezeichnung' => (string) $post->get('bezeichnung'),
                    'benutzer' => (string) $post->get('benutzer'),
                    'modus' => (string) $post->get('modus'),
                    'alleKategorien' => (bool) $post->get('alleKategorien'),
                    'kategorien' => (array) $post->get('kategorien', []),
                    'mitEntwuerfen' => (bool) $post->get('mitEntwuerfen'),
                    'aktiv' => (bool) $post->get('aktiv'),
                ];

                if ($id > 0) {
                    Zugaenge::aktualisieren($id, $daten);
                    $this->flash('success', t('CalDAV-Zugang gespeichert.'));
                } else {
                    $neu = Zugaenge::anlegen($daten);
                    $this->app->make('session')->set('bdp_caldav_pw_einmal', [
                        'benutzer' => $neu['benutzer'],
                        'passwort' => $neu['passwort'],
                    ]);
                    $this->flash('success', t('CalDAV-Zugang angelegt. Bitte das einmalig angezeigte App-Passwort jetzt sichern.'));
                }

                $this->redirect('/dashboard/einfach_bdp/caldav');
            } catch (\InvalidArgumentException $e) {
                $this->error->add($e->getMessage());
            }
        }

        $this->view();
        $this->set('bearbeiten', [
            'zugangID' => $id,
            'bezeichnung' => (string) $post->get('bezeichnung'),
            'benutzer' => (string) $post->get('benutzer'),
            'modus' => (string) $post->get('modus'),
            'kategorien' => $post->get('alleKategorien') ? '*' : implode(',', (array) $post->get('kategorien', [])),
            'mitEntwuerfen' => (bool) $post->get('mitEntwuerfen'),
            'aktiv' => (bool) $post->get('aktiv'),
        ]);
    }

    public function passwort_neu($zugangID = 0, $token = '')
    {
        if (!$this->token->validate('bdp_caldav_pw', $token)) {
            $this->flash('error', $this->token->getErrorMessage());
            $this->redirect('/dashboard/einfach_bdp/caldav');
        }

        $z = Zugaenge::einer($zugangID);
        if ($z) {
            $pw = Zugaenge::passwortErneuern($zugangID);
            $this->app->make('session')->set('bdp_caldav_pw_einmal', [
                'benutzer' => $z['benutzer'],
                'passwort' => $pw,
            ]);
            $this->flash('success', t('Neues App-Passwort erzeugt. Das bisherige Passwort ist sofort ungültig.'));
        }

        $this->redirect('/dashboard/einfach_bdp/caldav');
    }

    public function umschalten($zugangID = 0, $aktiv = 0, $token = '')
    {
        if (!$this->token->validate('bdp_caldav_toggle', $token)) {
            $this->flash('error', $this->token->getErrorMessage());
            $this->redirect('/dashboard/einfach_bdp/caldav');
        }

        Zugaenge::aktivSetzen($zugangID, (bool) $aktiv);
        $this->flash('success', $aktiv ? t('Zugang aktiviert.') : t('Zugang gesperrt.'));
        $this->redirect('/dashboard/einfach_bdp/caldav');
    }

    public function loeschen($zugangID = 0, $token = '')
    {
        if (!$this->token->validate('bdp_caldav_loeschen', $token)) {
            $this->flash('error', $this->token->getErrorMessage());
            $this->redirect('/dashboard/einfach_bdp/caldav');
        }

        Zugaenge::loeschen($zugangID);
        $this->flash('success', t('CalDAV-Zugang gelöscht.'));
        $this->redirect('/dashboard/einfach_bdp/caldav');
    }

    public function diagnose()
    {
        if (!$this->token->validate('bdp_caldav_diagnose')) {
            $this->flash('error', $this->token->getErrorMessage());
            $this->redirect('/dashboard/einfach_bdp/caldav');
        }

        $this->view();
        $this->set('diagnose', Server::selbsttest());
    }
}
