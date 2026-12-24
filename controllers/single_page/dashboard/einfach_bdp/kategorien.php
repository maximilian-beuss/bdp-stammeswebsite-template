<?php

namespace Concrete\Package\EinfachBdp\Controller\SinglePage\Dashboard\EinfachBdp;

defined('C5_EXECUTE') or die('Access Denied.');

use Concrete\Core\Page\Controller\DashboardPageController;
use Concrete\Core\Support\Facade\Url;
use EinfachBdP\Kalender\Feeds;

/**
 * Verwaltung von Kalender-Kategorien, Standard-ICS-Auswahl und
 * zusätzlichen ICS-Abos (Feeds).
 */
class Kategorien extends DashboardPageController
{
    public function view()
    {
        $this->set('kategorien', \EinfachBdP\Kalender\Kategorien::katalog());
        $this->set('terminZahlen', \EinfachBdP\Kalender\Kategorien::terminZahlen());
        $this->set('feeds', Feeds::alle());
        $this->set('standardIcsUrl', (string) Url::to('/kalender/termine.ics'));
        $this->set('bearbeitenKat', null);
        $this->set('bearbeitenFeed', null);
    }

    public function kategorie_bearbeiten($kategorieID = 0)
    {
        $this->view();
        $this->set('bearbeitenKat', \EinfachBdP\Kalender\Kategorien::einerNachId($kategorieID));
    }

    public function kategorie_sichern()
    {
        if (!$this->token->validate('bdp_kategorie_sichern')) {
            $this->error->add($this->token->getErrorMessage());
        }

        $post = $this->request->request;
        $id = (int) $post->get('kategorieID');

        if (!$this->error->has()) {
            try {
                \EinfachBdP\Kalender\Kategorien::sichern([
                    'name' => (string) $post->get('name'),
                    'kurz' => (string) $post->get('kurz'),
                    'handle' => (string) $post->get('handle'),
                    'farbe' => (string) $post->get('farbe'),
                    'kontrast' => $post->get('kontrastAuto') ? 'AUTO' : (string) $post->get('kontrast'),
                    'sortierung' => $post->get('sortierung'),
                    'standardIcs' => (bool) $post->get('standardIcs'),
                ], $id);

                $this->flash('success', $id > 0 ? t('Kategorie aktualisiert.') : t('Kategorie angelegt.'));
                $this->redirect('/dashboard/einfach_bdp/kategorien');
            } catch (\InvalidArgumentException $e) {
                $this->error->add($e->getMessage());
            }
        }

        $this->view();
        $this->set('bearbeitenKat', $post->all());
    }

    public function standard_ics()
    {
        if (!$this->token->validate('bdp_standard_ics')) {
            $this->flash('error', $this->token->getErrorMessage());
            $this->redirect('/dashboard/einfach_bdp/kategorien');
        }

        $handles = (array) $this->request->request->get('standardIcsHandles', []);
        \EinfachBdP\Kalender\Kategorien::standardIcsAktualisieren($handles);
        $this->flash('success', t('Auswahl für das Standard-ICS-Abo gespeichert.'));
        $this->redirect('/dashboard/einfach_bdp/kategorien');
    }

    public function kategorie_loeschen()
    {
        if (!$this->token->validate('bdp_kategorie_loeschen')) {
            $this->flash('error', $this->token->getErrorMessage());
            $this->redirect('/dashboard/einfach_bdp/kategorien');
        }

        $post = $this->request->request;
        try {
            \EinfachBdP\Kalender\Kategorien::loeschen(
                (int) $post->get('kategorieID'),
                (string) $post->get('ersatzHandle')
            );
            $this->flash('success', t('Kategorie gelöscht und betroffene Termine neu zugeordnet.'));
        } catch (\InvalidArgumentException $e) {
            $this->flash('error', $e->getMessage());
        }

        $this->redirect('/dashboard/einfach_bdp/kategorien');
    }

    /* ---------------------------------------------------------------
       Zusätzliche ICS-Abos (Feeds)
       --------------------------------------------------------------- */

    public function feed_bearbeiten($feedID = 0)
    {
        $this->view();
        $this->set('bearbeitenFeed', Feeds::einer($feedID));
    }

    public function feed_sichern()
    {
        if (!$this->token->validate('bdp_feed_sichern')) {
            $this->error->add($this->token->getErrorMessage());
        }

        $post = $this->request->request;
        $id = (int) $post->get('feedID');

        if (!$this->error->has()) {
            try {
                Feeds::sichern([
                    'titel' => (string) $post->get('feedTitel'),
                    'slug' => (string) $post->get('feedSlug'),
                    'kategorien' => (array) $post->get('feedKategorien', []),
                    'geschuetzt' => $post->get('feedSichtbarkeit') === 'token',
                    'mitEntwuerfen' => (bool) $post->get('feedMitEntwuerfen'),
                    'aktiv' => (bool) $post->get('feedAktiv'),
                ], $id);

                $this->flash('success', $id > 0 ? t('Kalender-Abo aktualisiert.') : t('Kalender-Abo angelegt.'));
                $this->redirect('/dashboard/einfach_bdp/kategorien');
            } catch (\InvalidArgumentException $e) {
                $this->error->add($e->getMessage());
            }
        }

        $this->view();
        $this->set('bearbeitenFeed', [
            'feedID' => $id,
            'titel' => (string) $post->get('feedTitel'),
            'slug' => (string) $post->get('feedSlug'),
            'kategorien' => implode(',', (array) $post->get('feedKategorien', [])),
            'geheimToken' => $post->get('feedSichtbarkeit') === 'token' ? 'neu' : '',
            'mitEntwuerfen' => (bool) $post->get('feedMitEntwuerfen'),
            'aktiv' => (bool) $post->get('feedAktiv'),
        ]);
    }

    public function feed_token($feedID = 0, $token = '')
    {
        if (!$this->token->validate('bdp_feed_token', $token)) {
            $this->flash('error', $this->token->getErrorMessage());
            $this->redirect('/dashboard/einfach_bdp/kategorien');
        }

        Feeds::tokenErneuern($feedID);
        $this->flash('success', t('Neuer Geheim-Token erzeugt. Der bisherige Link ist ab sofort ungültig.'));
        $this->redirect('/dashboard/einfach_bdp/kategorien');
    }

    public function feed_loeschen($feedID = 0, $token = '')
    {
        if (!$this->token->validate('bdp_feed_loeschen', $token)) {
            $this->flash('error', $this->token->getErrorMessage());
            $this->redirect('/dashboard/einfach_bdp/kategorien');
        }

        Feeds::loeschen($feedID);
        $this->flash('success', t('Kalender-Abo gelöscht.'));
        $this->redirect('/dashboard/einfach_bdp/kategorien');
    }
}
