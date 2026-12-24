![einfachBdP — Stammeswebsite-Template für BdP-Ortsgruppen](docs/social-preview.png)

# einfachBdP — Concrete CMS 9 Paket & Theme für BdP-Ortsgruppen

Theme und Redaktionswerkzeuge für BdP-Stammeswebsites auf Basis von [Concrete CMS 9](https://www.concretecms.org/).

> Hinweis: Es handelt sich hierbei nicht um das offizielle BdP-Template. Es wurde am [Einfach Umsetzen](https://meinbdp.de/spaces/BUND/pages/432144490/Einfach+umsetzen.+Das+BdP+Corporate+Design) Corporate Design inspiriert. Es wurde ursprünglich für den [Stamm der Vaganten](https://stammdervaganten.de/) entwickelt und ist frei verfügbar für alle, die es nutzen wollen.

![Screenshot der Startseite](docs/screenshot-startseite.png)

---

## Was enthalten ist

- **Theme `einfachBdP`** (`themes/einfach_bdp/`)
  - BdP-Corporate-Design-Farben, lokale Schriften, Ikons und Kohtenanschnitt-Diagonalen
  - Responsive Grid ohne externes Bootstrap-Bundle, WCAG 2.2 AA orientiert
  - Seiten-Templates: `startseite`, `default`, `full`, `artikel`, `galerie`, `gruppe`, `uebersicht`, `view`
  - Eigene Vorlage für den Concrete-Block **Seitenliste** (`page_list`)
- **20 Redaktionsblöcke (`bdp_*`)** in `blocks/`
  - Kopfzeile, Seitenkopf, Hero, Fotostrecke, Abschnitt, Bild, Video (inkl. Plyr), Kacheln, Eckdaten, Dateien, Glossar, Galerie, Kalender, Karte, Einwilligung, Konto (mit dynamischem GiroCode), Aufnahmeantrag, Kämmerei, Telefonnummern (Cloudflare Turnstile), Fußzeile
- **Dashboard-Seiten** unter `Dashboard → einfachBdP`
  - **Stamm:** Stammesname, Ort, Logo und Topbar-Links pflegen
  - **Termine:** Stammeskalender (inkl. Entwürfen), Feiertage & Schulferien (Bundesland konfigurierbar)
  - **Jahresplanung:** Termine eines Jahres per Drag-and-Drop planen
  - **Kategorien & ICS-Abos:** Eigene Kalenderkategorien mit Farben, Standard-ICS-Auswahl sowie öffentliche und token-geschützte ICS-Feeds verwalten
  - **CalDAV-Zugänge:** App-Passwörter (Lesen/Schreiben je Kategorie) für Apple Kalender, Thunderbird, DAVx⁵ & Co. inklusive Serverdiagnose
- **Endpunkte**
  - `/kalender/termine.ics` — Standard-iCal-Abo für Kalender-Apps
  - `/kalender/abo/{kennung}.ics` — eigene öffentliche oder token-geschützte iCal-Abos
  - `/kalender/daten` — blockgebundene JSON-API für die Kalenderansichten
  - `/.well-known/caldav`, `/caldav/` — Lese-/Schreib-CalDAV-Server für Kalender-Apps
  - `/telefon/konfig`, `/telefon/pruefen`, `/telefon/nummern` — serverseitig geprüfte Telefonnummern-Freigabe via Cloudflare Turnstile

---

## Voraussetzungen

- Bestehende **Concrete CMS 9**-Installation
- **PHP 8.1+**

---

## Installation

**1. In den `packages/`-Ordner deiner Concrete-CMS-Installation klonen**

```bash
git clone https://github.com/maximilian-beuss/bdp-stammeswebsite-template.git packages/einfach_bdp
```

> Wichtig: Der Zielordner muss exakt **`packages/einfach_bdp`** heißen, damit Concrete CMS den Paket-Handle (`einfach_bdp`) erkennt.

**2. Paket im Dashboard installieren**

Im Concrete-Dashboard unter **Concrete erweitern** das Paket **einfachBdP** installieren. Dabei werden automatisch das Theme, alle 20 Blöcke, die Datenbanktabellen und die Dashboard-Seiten angelegt.

**3. Theme aktivieren**

Unter **Seiten & Themes → Themes** das Theme **einfachBdP** aktivieren.

---

## Erste Schritte nach der Installation

| Was | Wo |
|---|---|
| Kopfzeile (Name, Ort, Logo, Topbar-Links) | Globaler Bereich **„Kopfzeile“** mit Block `Kopfzeile` anlegen, danach auch über **Dashboard → einfachBdP → Stamm** pflegbar |
| Fußzeile (Anschrift, Kontakt, Rechtslinks) | Globaler Bereich **„Fußzeile“** mit Block `Fußzeile` anlegen |
| Termine & Bundesland (Ferien/Feiertage) | **Dashboard → einfachBdP → Termine** |
| Seiteninhalte bearbeiten | Im Frontend auf **„Bearbeiten“** klicken |
| Website-Name und SEO | **Dashboard → System → SEO & Statistics** |
| Impressum & Datenschutz | Eigene Seiten `/impressum` und `/datenschutz` anlegen und befüllen |

> **Hinweis zum Telefon-Block:** Trage deine eigenen Cloudflare-Turnstile-Schlüssel direkt im Block `Telefonnummern` ein (oder optional in `application/config/bdp_telefon.php`).

---

## Update auf eine neue Version

Neue Versionen gibt es als Zip unter [Releases](../../releases). Deine Inhalte (Seiten, Bilder, Termine) bleiben beim Update erhalten.

**Sichern.** Sichere vorher die Datenbank und den Ordner `application/files/`, denn das Update ändert die Datenbank.

**Einspielen.** Entpacke `einfach_bdp-<version>.zip` in den Ordner `packages/` deiner Concrete-Installation, sodass `packages/einfach_bdp/controller.php` existiert. Das Zip bringt den Ordner `einfach_bdp/` schon mit. Schiebe die alte Version vorher beiseite (`einfach_bdp.alt`), damit keine veralteten Dateien übrig bleiben, und lösche sie, sobald alles läuft.

**Bestätigen.** Öffne als Administrator **Dashboard → Concrete erweitern → Add-Ons aktualisieren** und klicke bei einfachBdP auf **Update abschließen**. Leere danach den Cache unter **System & Einstellungen → Optimierung → Cache leeren**. Mit Konsolenzugriff geht es auch so: `php concrete/bin/concrete5 c5:package:update einfach_bdp`.

**Kein Eintrag bei „Add-Ons aktualisieren“?** Dann ist die Version im Zip nicht höher als die installierte, oder das Zip liegt eine Ebene zu tief entpackt. Prüfe, ob `packages/einfach_bdp/controller.php` direkt existiert. Bei einem Fehler während des Updates stellst du die Dateien und die Datenbank aus dem Backup wieder her.

---

## Lizenz

MIT-Lizenz — siehe [LICENSE](LICENSE).
