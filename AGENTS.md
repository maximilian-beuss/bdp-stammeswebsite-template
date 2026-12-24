# AGENTS.md — einfachBdP

Concrete-CMS-9-Paket (Handle `einfach_bdp`) mit Theme und Redaktionsblöcken für BdP-Stammeswebsites. Ursprünglich für den Stamm der Vaganten entwickelt, frei nutzbar (MIT). Nicht das offizielle BdP-Template.

## Sprache und Stil

- **Code, Bezeichner, Kommentare und UI-Texte sind deutsch** (`Werkzeug`, `Maske`, `folienListe`, `takt`). Neue Dateien, Klassen, Felder und CSS-Klassen deutsch benennen, Umlaute in UI-Texten korrekt schreiben.
- UI-Texte mit `t('…')` übersetzbar halten. Ausgaben mit `h()` escapen.
- Kommentare erklären das *Warum* (Entscheidung, Fehlerfall, Zugänglichkeit), nicht das Was. Markierungen im Bestand: `✅ WCAG x.y.z` / `✅ CD` (Corporate Design vorgegeben), `🔶` (abgeleitet).
- Barrierefreiheit ist Pflicht (WCAG 2.2 AA): sichtbarer Fokus, `aria-*`, `prefers-reduced-motion`, Progressive Enhancement (ohne JS bleibt alles lesbar; `.hat-js` schaltet Animationen frei).
- Zeilenumbrüche werden nicht umgewandelt (`* -text` in `.gitattributes`). Dateien nicht neu formatieren.

## Aufbau

```
controller.php            Paket-Controller: Version, Blocktyp-Liste, Dashboard-Seiten, Routen, Assets
db.xml                    Paket-Tabellen (Termine, Kategorien, CalDAV …)
blocks/bdp_*/             Redaktionsblöcke (siehe unten)
themes/einfach_bdp/       Theme: Seiten-Templates, elements/, css/, js/theme.js, fonts, images
src/EinfachBdp/           Namespace \EinfachBdP: Werkzeug, Maske, Platzhalter, Fliesstext, Girocode,
                          Kalender/ (inkl. CalDav/), Telefon/ (Turnstile, Captcha, IP-Drossel)
src/Fremd/                Fremdcode (qrcode.php)
js/, css/                 Block-Assets (Repeater der Blockmasken, Plyr, Planung, Konto, Einwilligung)
single_pages/dashboard/einfach_bdp/   Dashboard-Seiten, Controller in controllers/single_page/
elements/                 Dashboard-Navigation
docs/                     Screenshots fürs README (nicht im Release-Zip)
```

Kein Composer, kein Build-Schritt, kein Test-Setup. Reines PHP/CSS/JS, das direkt ausgeliefert wird.

## Blöcke (`blocks/bdp_*`)

Jeder Block hat `controller.php`, `db.xml`, `add.php`, `edit.php` (beide `$this->inc('form.php')`), `form.php`, `view.php`.

- Namespace: `Concrete\Package\EinfachBdp\Block\BdP<Name>`, Tabelle `btBdP<Name>`, `$btDefaultSet = 'einfach_bdp'`.
- **Wiederholbare Listen** liegen als JSON in einer `X2`-Spalte, gelesen mit `Werkzeug::liste()`, geschrieben mit `Werkzeug::listeSpeichern($daten, ['pflichtfeld'])`, einzelne Werte mit `Werkzeug::feld()`. Keine Kindtabellen.
- **Blockmasken** nutzen `Maske::assets()`, `Maske::zeilenkopf()`, `Maske::bildKnopf()` und die Markup-Hooks `data-rep*` aus `js/repeater.js`. Neue Zeile = `<template data-rep-vorlage>` mit Index-Marker `__I__`.
- Bilder: `Werkzeug::bildUrl($fID)` bzw. `Werkzeug::datei($fID)` (leer/`null`, wenn gelöscht, Zeile dann überspringen). Links: `Werkzeug::link()` löst `{CCM:…}` auf.
- Textfelder mit `Platzhalter::ersetze($text, $seite)` (`{Platzhalter}`, Katalog in `Platzhalter::katalog()`).
- `view.php` zeigt im Bearbeitungsmodus einen Platzhalter, wenn der Block leer ist, sonst wäre er nicht anklickbar.
- **Neuen Block anlegen:** Ordner nach obigem Muster erstellen **und** Handle in `Controller::BLOCKTYPEN` (Paket-`controller.php`) eintragen, in der gewünschten Menü-Reihenfolge. Dann Paket-Version erhöhen (siehe Release). README-Blockzahl/-liste nachziehen.
- Bildwechsler: `bdp_hero` (mit Text/Knöpfen/Keil) und `bdp_fotostrecke` (nur Bilder) teilen sich Markup (`data-hero`, `.bdp-hero*`) und die Logik `heroWechsler()` in `themes/einfach_bdp/js/theme.js`. `data-takt="0"` = kein Autoplay.

## Theme

- Farben, Abstände, Schriften als Tokens in `css/tokens.css`; Layout/Komponenten in `main.css` (nummerierte Abschnitte) und `bloecke.css`. Eigenes schlankes Grid in `grid.css`, kein Bootstrap-Bundle.
- Assets werden in `elements/header_top.php` / `footer_bottom.php` mit `?v=<filemtime>` eingebunden, damit Browser nach Änderungen neu laden.
- CD-Regeln: nur ein Kohtenanschnitt (`.bdp-keil`) pro Fläche, am Rand, nur Primärfarben; Gelb nur auf dunklem Grund.
- Seiten-Templates: `startseite`, `default`, `full`, `artikel`, `galerie`, `gruppe`, `uebersicht`, `view`.

## Paket-Controller

- `install()`/`upgrade()` rufen `installiereInhalte()` auf: Theme, Blockset, Blocktypen, Dashboard-Seiten, Startkategorien, Migrationen. **Muss idempotent bleiben** (läuft bei jedem Upgrade).
- Datenmigrationen für bestehende Daten gehören in `upgrade()`/`installiereInhalte()` (Beispiel: `migriereKalenderBloecke()`), nicht in `db.xml`.
- Routen in `on_start()`: iCal (`/kalender/…`), JSON (`/kalender/daten`), CalDAV (`/caldav`, `/.well-known/caldav`), Telefon (`/telefon/…`).
- Termine liegen in eigener Tabelle (`BdPTermine`), weil sie von Kalenderblock, ICS, CalDAV und Dashboard gelesen werden.

## Release und Versionierung

- Version steht in `$pkgVersion` in `controller.php`. **Concrete bietet ein Upgrade nur an, wenn sie höher ist als die installierte.** Bei jeder Änderung, die ausgeliefert wird, erhöhen (Semver: neue Blöcke/Features = Minor, Fixes = Patch).
- Release-Ablauf (Maintainer): `$pkgVersion` erhöhen → committen → `git tag vX.Y.Z && git push origin main vX.Y.Z`. Der Tag **muss** exakt zu `$pkgVersion` passen, sonst bricht die Action ab.
- `.github/workflows/release.yml` (Trigger: Tags `v*`): prüft Tag = Version, `php -l` über alle PHP-Dateien, baut mit `git archive --prefix=einfach_bdp/` das Zip `einfach_bdp-<version>.zip` und veröffentlicht es per `gh release create`.
- Was nicht ins Zip soll, steht als `export-ignore` in `.gitattributes` (`.github`, `.gitattributes`, `.gitignore`, `AGENTS.md`, `docs`). Neue Dev-only-Dateien dort ergänzen.
- Nicht pushen, taggen oder releasen ohne ausdrückliche Anweisung.

## Entwickeln und Testen

- JS prüfen mit `node --check themes/einfach_bdp/js/theme.js`.
- Die Instanz hat zusätzlich das Paket `vaganten_addons` (stammesspezifisch, nicht Teil dieses Repos). Stammesspezifisches gehört dorthin, nicht hierher.
- Die Instanz-Repo-Doku (`DEPLOYMENT.md`) beschreibt den Live-Betrieb auf netcup/Plesk: Code nur lokal ändern, Inhalte nur live.

## Update für Anwender

Anwender laden das Release-Zip, entpacken es nach `packages/` und führen im Dashboard *Concrete erweitern → Add-Ons aktualisieren* das Update aus (Details im README). Vorher Datenbank und Dateien sichern. Bei Änderungen an `db.xml` nur ergänzen; Spalten entfernen oder umbenennen braucht eine Migration.
