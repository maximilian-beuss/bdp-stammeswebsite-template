<?php

namespace Concrete\Package\EinfachBdp\Controller\SinglePage\Dashboard\EinfachBdp;

defined('C5_EXECUTE') or die('Access Denied.');

use Concrete\Core\Page\Controller\DashboardPageController;
use Concrete\Core\Page\Stack\Stack;
use EinfachBdP\Werkzeug;

/**
 * Stammeseinstellungen: Stammesname, Ort, Logo und Topbar-Links.
 *
 * Liest und schreibt direkt den bdp_kopfzeile-Block im globalen Bereich
 * „Kopfzeile" — keine eigene Tabelle, keine zweite Config-Datei.
 */
class Stamm extends DashboardPageController
{
    public function view()
    {
        $ctrl = $this->getKopfzeileController();

        $this->set('stammesname',      $ctrl ? (string) $ctrl->stammesname   : 'Musterstamm');
        $this->set('ort',              $ctrl ? (string) $ctrl->ort            : '');
        $this->set('logoDateifID',     $ctrl ? (int)    $ctrl->logoDateifID   : 0);
        $this->set('logoAlt',          $ctrl ? (string) $ctrl->logoAlt        : 'Zurück zur Startseite');
        $this->set('topbarLinksListe', Werkzeug::liste($ctrl ? $ctrl->topbarLinks  : '[]'));
        $this->set('topbarRechtsListe',Werkzeug::liste($ctrl ? $ctrl->topbarRechts : '[]'));
        $this->set('bildDatei',        Werkzeug::datei($ctrl ? (int) $ctrl->logoDateifID : 0));
        $config = $this->app->make('config');
        $this->set('farbschemaModus',  Werkzeug::farbschemaModus());
        $this->set('farbschemaNutzerWechsel', Werkzeug::farbschemaNutzerWechselAktiv());
        $this->set('farbschemaUmschalter', (bool) $config->get('einfach_bdp.farbschema.umschalter', true));
        $this->set('farbschemaKopfUmschalter', (bool) $config->get('einfach_bdp.farbschema.kopf_umschalter', true));
    }

    public function sichern()
    {
        if (!$this->token->validate('bdp_stamm_sichern')) {
            $this->error->add($this->token->getErrorMessage());
        }

        if ($this->error->has()) {
            $this->view();
            return;
        }

        $post = $this->request->request;

        // Theme-Farbschema speichern (unabhängig vom Kopfzeile-Block)
        $modus = (string) $post->get('farbschemaModus', 'auto');
        if (!in_array($modus, ['auto', 'hell', 'dunkel'], true)) {
            $modus = 'auto';
        }
        $nutzerWechsel = (bool) $post->get('farbschemaNutzerWechsel', false);

        $config = $this->app->make('config');
        $config->save('einfach_bdp.farbschema.modus', $modus);
        $config->save('einfach_bdp.farbschema.nutzer_wechsel', $nutzerWechsel);
        // Die beiden Unter-Optionen nur überschreiben, wenn sie editierbar waren
        // (disabled-Checkboxen werden im POST nicht mitgeschickt).
        if ($nutzerWechsel) {
            $config->save('einfach_bdp.farbschema.umschalter', (bool) $post->get('farbschemaUmschalter', false));
            $config->save('einfach_bdp.farbschema.kopf_umschalter', (bool) $post->get('farbschemaKopfUmschalter', false));
        }

        $daten = [
            'stammesname'  => trim((string) $post->get('stammesname', 'Musterstamm')),
            'ort'          => trim((string) $post->get('ort', '')),
            'logoDateifID' => max(0, (int) $post->get('logoDateifID', 0)),
            'logoAlt'      => trim((string) $post->get('logoAlt', 'Zurück zur Startseite')),
            'topbarLinks'  => Werkzeug::listeSpeichern($post->all()['topbarLinks'] ?? [], ['text', 'href']),
            'topbarRechts' => Werkzeug::listeSpeichern($post->all()['topbarRechts'] ?? [], ['text', 'href']),
        ];

        $block = $this->getKopfzeileBlock();

        if ($block) {
            $block->update($daten);
        } else {
            $this->error->add(t('Kein Kopfzeile-Block gefunden. Bitte zuerst den Block im globalen Bereich „Kopfzeile" anlegen.'));
            $this->view();
            return;
        }

        $this->flash('success', t('Einstellungen gespeichert.'));
        $this->redirect('/dashboard/einfach_bdp/stamm');
    }

    private function getKopfzeileBlock(): ?\Concrete\Core\Block\Block
    {
        $stack = Stack::getByName('Kopfzeile');
        if (!$stack || $stack->isError()) {
            return null;
        }

        foreach ($stack->getBlocks(STACKS_AREA_NAME) as $bl) {
            if ($bl->getBlockTypeHandle() === 'bdp_kopfzeile') {
                return $bl;
            }
        }

        return null;
    }

    private function getKopfzeileController()
    {
        $block = $this->getKopfzeileBlock();
        return $block ? $block->getController() : null;
    }
}
