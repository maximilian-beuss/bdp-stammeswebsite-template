<?php

namespace Concrete\Package\EinfachBdp\Block\BdPFotostrecke;

defined('C5_EXECUTE') or die('Access Denied.');

use Concrete\Core\Block\BlockController;
use EinfachBdP\Werkzeug;

/**
 * Die einfache Fotostrecke.
 *
 * Kopie des Hero-Bildwechslers, abgeschnitten auf das, was eine
 * reine Bildergalerie braucht: kein Kothe-Anschnitt, keine
 * Überschrift, kein Text, keine Knöpfe. Es bleiben die Bilder, die
 * Spur zum Wischen und Ziehen, die Punkte und die Pfeile — dieselbe
 * Mechanik wie beim Hero. theme.js erkennt den Bildwechsler über das
 * data-hero-Attribut und bedient ihn mit.
 *
 * Der Takt ist einstellbar und darf 0 sein. Dann wechselt nichts von
 * allein, und die Bilder sind nur noch von Hand erreichbar — das ist
 * die freundlichere Voreinstellung für eine Galerie, aber es soll die
 * Redaktion entscheiden.
 */
class Controller extends BlockController
{
    protected $btTable = 'btBdPFotostrecke';
    protected $btInterfaceWidth = 780;
    protected $btInterfaceHeight = 520;
    protected $btCacheBlockRecord = true;
    protected $btCacheBlockOutput = false;
    protected $btDefaultSet = 'einfach_bdp';

    public function getBlockTypeName()
    {
        return t('Fotostrecke');
    }

    public function getBlockTypeDescription()
    {
        return t('Einfache Bildergalerie zum Wischen und Blättern — nur Bilder, ohne Text.');
    }

    public function add()
    {
        $this->set('takt', 0);
        $this->set('bilderListe', []);
    }

    public function edit()
    {
        $this->set('bilderListe', Werkzeug::liste($this->bilder));
    }

    public function view()
    {
        $bilder = [];

        foreach (Werkzeug::liste($this->bilder) as $eintrag) {
            $bild = Werkzeug::bildUrl(Werkzeug::feld($eintrag, 'bildfID', 0));

            // Ein Bild ohne Datei wäre eine Lücke in der Spur. Die
            // wird übersprungen, damit nichts Kaputtes zeigt.
            if ($bild === '') {
                continue;
            }

            $bilder[] = [
                'bild' => $bild,
                'alt' => Werkzeug::feld($eintrag, 'alt'),
            ];
        }

        $this->set('bilderListe', $bilder);
        $this->set('anzahl', count($bilder));
    }

    public function save($daten)
    {
        parent::save([
            'bilder' => Werkzeug::listeSpeichern(
                $daten['bilder'] ?? [],
                ['bildfID']
            ),
            'takt' => max(0, min(60000, (int) ($daten['takt'] ?? 0))),
        ]);
    }
}
