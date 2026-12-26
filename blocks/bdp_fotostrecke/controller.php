<?php

namespace Concrete\Package\EinfachBdp\Block\BdPFotostrecke;

defined('C5_EXECUTE') or die('Access Denied.');

use Concrete\Core\Block\BlockController;
use Concrete\Core\File\Type\Type as FileType;
use Concrete\Core\Tree\Node\Node;
use Concrete\Core\Tree\Node\Type\File as FileNode;
use Concrete\Core\Tree\Node\Type\FileFolder;
use Concrete\Core\Tree\Type\FileManager as FileManagerTree;
use EinfachBdP\Werkzeug;

/**
 * Responsive Fotostrecke mit optionaler Ordner-Quelle, Raster-Ansicht
 * und Vollbild-Diashow.
 *
 * Im Gegensatz zum Hero nutzt die Fotostrecke ein eigenes, responsives
 * Layout (Seitenverhältnis statt fester Hero-Höhe), das sich auf jedem
 * Display – unabhängig von der Bilderzahl – sauber einpasst.
 *
 * Die Bedienleiste unten wechselt automatisch von Punkten (bis 8 Bilder)
 * auf einen kompakten Zähler (ab 9 Bildern oder auf sehr schmalen
 * Geräten), sodass nichts über den Rand hinausragt.
 */
class Controller extends BlockController
{
    protected $btTable = 'btBdPFotostrecke';
    protected $btInterfaceWidth = 780;
    protected $btInterfaceHeight = 600;
    protected $btCacheBlockRecord = true;
    protected $btCacheBlockOutput = false;
    protected $btDefaultSet = 'einfach_bdp';

    const SORTIERUNGEN = [
        'name_asc' => 'Dateiname (A–Z)',
        'name_desc' => 'Dateiname (Z–A)',
        'datum_desc' => 'Neueste zuerst',
        'datum_asc' => 'Älteste zuerst',
    ];

    public function getBlockTypeName()
    {
        return t('Fotostrecke');
    }

    public function getBlockTypeDescription()
    {
        return t('Responsive Bildergalerie aus Einzelbildern oder einem Ordner – mit Raster-Übersicht und Vollbild-Ansicht.');
    }

    public function add()
    {
        $this->set('quelle', 'manuell');
        $this->set('ordnerID', 0);
        $this->set('unterordner', 0);
        $this->set('sortierung', 'name_asc');
        $this->set('takt', 0);
        $this->set('bilderListe', []);
        $this->set('ordnerListe', $this->ordnerOptionen());
    }

    public function edit()
    {
        $this->set('quelle', $this->quelle === 'ordner' ? 'ordner' : 'manuell');
        $this->set('ordnerID', (int) $this->ordnerID);
        $this->set('unterordner', (int) $this->unterordner);
        $this->set('sortierung', isset(self::SORTIERUNGEN[$this->sortierung]) ? $this->sortierung : 'name_asc');
        $this->set('bilderListe', Werkzeug::liste($this->bilder));
        $this->set('ordnerListe', $this->ordnerOptionen());
    }

    public function view()
    {
        $quelle = $this->quelle === 'ordner' ? 'ordner' : 'manuell';

        if ($quelle === 'ordner' && (int) $this->ordnerID > 0) {
            $bilder = $this->bilderAusOrdner(
                (int) $this->ordnerID,
                !empty($this->unterordner),
                isset(self::SORTIERUNGEN[$this->sortierung]) ? $this->sortierung : 'name_asc'
            );
        } else {
            $bilder = $this->bilderAusListe();
        }

        $this->set('quelle', $quelle);
        $this->set('bilderListe', $bilder);
        $this->set('anzahl', count($bilder));
        $this->set('takt', max(0, (int) $this->takt));
    }

    public function save($daten)
    {
        $quelle = ($daten['quelle'] ?? '') === 'ordner' ? 'ordner' : 'manuell';
        $sortierung = (string) ($daten['sortierung'] ?? 'name_asc');
        if (!isset(self::SORTIERUNGEN[$sortierung])) {
            $sortierung = 'name_asc';
        }

        parent::save([
            'quelle' => $quelle,
            'ordnerID' => max(0, (int) ($daten['ordnerID'] ?? 0)),
            'unterordner' => empty($daten['unterordner']) ? 0 : 1,
            'sortierung' => $sortierung,
            'bilder' => Werkzeug::listeSpeichern(
                $daten['bilder'] ?? [],
                ['bildfID']
            ),
            'takt' => max(0, min(60000, (int) ($daten['takt'] ?? 0))),
        ]);
    }

    /**
     * Liest die manuell ausgewählten Bilder aus dem JSON-Feld.
     */
    protected function bilderAusListe()
    {
        $bilder = [];

        foreach (Werkzeug::liste($this->bilder) as $eintrag) {
            $datei = Werkzeug::datei(Werkzeug::feld($eintrag, 'bildfID', 0));
            if (!$datei) {
                continue;
            }

            $url = (string) $datei->getURL();
            if ($url === '') {
                continue;
            }

            $bilder[] = [
                'bild' => $url,
                'thumb' => $this->miniaturUrl($datei, $url),
                'alt' => trim(Werkzeug::feld($eintrag, 'alt')),
                'breite' => (int) $datei->getAttribute('width'),
                'hoehe' => (int) $datei->getAttribute('height'),
            ];
        }

        return $bilder;
    }

    /**
     * Liest alle Bilddateien aus dem gewählten Dateimanager-Ordner
     * (optional rekursiv mit Unterordnern).
     */
    protected function bilderAusOrdner($ordnerID, $rekursiv, $sortierung)
    {
        $knoten = Node::getByID($ordnerID);
        if (!($knoten instanceof FileFolder)) {
            return [];
        }

        $dateien = [];
        $this->ordnerDateienSammeln($knoten, $rekursiv, $dateien);

        usort($dateien, static function (array $a, array $b) use ($sortierung) {
            switch ($sortierung) {
                case 'name_desc':
                    return strnatcasecmp($b['dateiname'], $a['dateiname']);
                case 'datum_desc':
                    return ($b['ts'] <=> $a['ts']) ?: strnatcasecmp($a['dateiname'], $b['dateiname']);
                case 'datum_asc':
                    return ($a['ts'] <=> $b['ts']) ?: strnatcasecmp($a['dateiname'], $b['dateiname']);
                case 'name_asc':
                default:
                    return strnatcasecmp($a['dateiname'], $b['dateiname']);
            }
        });

        $bilder = [];
        foreach ($dateien as $eintrag) {
            $bilder[] = [
                'bild' => $eintrag['bild'],
                'thumb' => $eintrag['thumb'],
                'alt' => $eintrag['alt'],
                'breite' => $eintrag['breite'],
                'hoehe' => $eintrag['hoehe'],
            ];
        }

        return $bilder;
    }

    /**
     * Traversiert einen FileFolder und sammelt alle gültigen Bilddateien.
     */
    protected function ordnerDateienSammeln(FileFolder $ordner, $rekursiv, array &$ergebnis)
    {
        $ordner->populateChildren();

        foreach ($ordner->getChildNodes() as $kind) {
            if ($kind instanceof FileFolder) {
                if ($rekursiv) {
                    $this->ordnerDateienSammeln($kind, true, $ergebnis);
                }
                continue;
            }

            if (!($kind instanceof FileNode)) {
                continue;
            }

            $datei = $kind->getTreeNodeFileObject();
            if (!is_object($datei)) {
                continue;
            }

            $version = $datei->getApprovedVersion();
            if (!is_object($version)) {
                continue;
            }

            if ((int) $version->getTypeObject()->getGenericType() !== FileType::T_IMAGE) {
                continue;
            }

            $url = (string) $version->getURL();
            if ($url === '') {
                continue;
            }

            $dateiname = (string) $version->getFileName();
            $titel = trim((string) $version->getTitle());
            $beschreibung = trim((string) $version->getDescription());

            // Nur aussagekräftige Beschreibungen/Titel als alt nutzen,
            // nicht den rohen Dateinamen (WCAG 1.1.1).
            $alt = '';
            if ($beschreibung !== '') {
                $alt = $beschreibung;
            } elseif ($titel !== '' && strcasecmp($titel, $dateiname) !== 0 && strcasecmp($titel, pathinfo($dateiname, PATHINFO_FILENAME)) !== 0) {
                $alt = $titel;
            }

            $datum = $version->getDateAdded();
            $ts = $datum instanceof \DateTimeInterface ? $datum->getTimestamp() : 0;

            $ergebnis[] = [
                'dateiname' => $dateiname,
                'ts' => $ts,
                'bild' => $url,
                'thumb' => $this->miniaturUrl($version, $url),
                'alt' => $alt,
                'breite' => (int) $version->getAttribute('width'),
                'hoehe' => (int) $version->getAttribute('height'),
            ];
        }
    }

    /**
     * Liefert eine möglichst kleine Vorschau-URL für das Raster,
     * fällt sonst sauber auf das Originalbild zurück.
     */
    protected function miniaturUrl($version, $ersatz)
    {
        if (method_exists($version, 'getThumbnailURL')) {
            $thumb = (string) $version->getThumbnailURL('file_manager_detail');
            if ($thumb !== '') {
                return $thumb;
            }
        }

        return $ersatz;
    }

    /**
     * Baut die Auswahlliste aller Dateimanager-Ordner für das Formular.
     *
     * @return array<int, string> [treeNodeID => Pfadname]
     */
    protected function ordnerOptionen()
    {
        $optionen = [0 => t('— Ordner wählen —')];

        $baum = FileManagerTree::get();
        if (!is_object($baum)) {
            return $optionen;
        }

        $wurzel = $baum->getRootTreeNodeObject();
        if (!($wurzel instanceof FileFolder)) {
            return $optionen;
        }

        $this->ordnerOptionenSammeln($wurzel, '', $optionen);

        return $optionen;
    }

    protected function ordnerOptionenSammeln(FileFolder $ordner, $praefix, array &$optionen)
    {
        $ordner->populateChildren();

        foreach ($ordner->getChildNodes() as $kind) {
            if (!($kind instanceof FileFolder)) {
                continue;
            }

            $name = trim((string) $kind->getTreeNodeDisplayName());
            if ($name === '') {
                $name = t('Ordner #%d', (int) $kind->getTreeNodeID());
            }

            $pfad = $praefix === '' ? $name : $praefix . ' / ' . $name;
            $optionen[(int) $kind->getTreeNodeID()] = $pfad;

            $this->ordnerOptionenSammeln($kind, $pfad, $optionen);
        }
    }
}
