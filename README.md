# SVNR-Checker

Web-App zum Prüfen von österreichischen Sozialversicherungsnummern (SVNR) mit Geburtsdatum, QR-Code und Historie.

## Warum dieser Stack

Ich verwende Laravel Herd, weil PHP, Composer und der Webserver unter Windows damit sofort laufen. Laravel mit Livewire ist ein MVC-Framework und alles bleibt in einem Projekt. Livewire macht die Echtzeit-Validierung, ohne dass ich ein eigenes JS-Frontend wie Angular oder Vue brauche. SQLite reicht für die lokale App, weil die ganze Datenbank nur eine Datei ist.

## Installation

Voraussetzungen: PHP 8.3 oder neuer, Composer und Node.js mit npm. Mit Laravel Herd sind PHP und Composer schon dabei.

```bash
git clone https://github.com/bleach4171/svnr-validator.git
cd svnr-validator
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install
npm run build
```

Unter Windows in der PowerShell geht `cp` auch, sonst `copy .env.example .env` verwenden.

Bei `php artisan migrate --seed` fragt Laravel, ob die Datei `database/database.sqlite` angelegt werden soll. Mit `yes` bestätigen. Der Seeder legt 6 Testeinträge an.

Starten:

- Mit Herd: Den Ordner in `~/Herd` legen oder im Projektordner `herd link` ausführen. Danach läuft die App unter http://svnr-validator.test.
- Ohne Herd: `php artisan serve` ausführen und http://localhost:8000 öffnen.

Tests ausführen:

```bash
php artisan test
```

## Funktionen

- Formular mit SVNR und Geburtsdatum (TT.MM.JJJJ). Fehler werden schon beim Tippen angezeigt.
- In die Historie wird erst gespeichert, wenn man auf "Prüfen und speichern" klickt. Gültige und ungültige Eingaben werden gespeichert.
- Die SVNR wird in drei Schritten geprüft:
  1. Format: genau 10 Ziffern, nur Zahlen, die Laufnummer beginnt nicht mit 0.
  2. Prüfziffer: Die Stellen 1 bis 3 und 5 bis 10 werden mit 3, 7, 9, 5, 8, 4, 2, 1, 6 multipliziert und addiert. Die Summe modulo 11 muss die 4. Stelle ergeben. Bei Rest 10 ist die Nummer ungültig.
  3. Geburtsdatum: Die letzten 6 Stellen (TTMMJJ) müssen zum eingegebenen Datum passen. Die Überlauf-Monate 13, 14 und 15 werden akzeptiert. Personen über 100 Jahre funktionieren auch, weil das Jahrhundert aus dem eingegebenen Datum kommt. Ein Datum in der Zukunft ist ungültig.
- Bei gültiger Eingabe wird ein QR-Code (300 x 300 Pixel) direkt auf der Seite angezeigt. Er enthält SVNR, Geburtsdatum, Prüfzeitpunkt und Status.
- Die Historie zeigt alle Prüfungen, die neueste zuerst. Bei gültigen Einträgen kann man den QR-Code nochmal anzeigen. Bei ungültigen Einträgen ist der Button deaktiviert.

Testdaten zum Ausprobieren:

| SVNR | Geburtsdatum | Ergebnis |
|---|---|---|
| 1237010180 | 01.01.1980 | gültig (Beispiel aus der Angabe) |
| 4567151385 | 15.06.1985 | gültig (Überlauf-Monat 13) |
| 7890240525 | 24.05.1925 | gültig (über 100 Jahre alt) |
| 1238010180 | 01.01.1980 | ungültig (falsche Prüfziffer) |
| 1000010180 | 01.01.1980 | ungültig (Rest 10) |

## Wichtige Dateien

| Datei | Inhalt |
|---|---|
| `app/Models/SvnrValidation.php` | Model für die Historie |
| `app/Livewire/SvnrChecker.php` | Komponente mit der Logik für Formular, Speichern und QR-Code |
| `app/Rules/Svnr.php` | Eigene Validierungsregel mit den drei Prüfungen |
| `resources/views/livewire/svnr-checker.blade.php` | View mit Formular, QR-Code und Historie |
| `database/migrations/..._create_svnr_validations_table.php` | Tabelle `svnr_validations` |
| `database/seeders/DatabaseSeeder.php` | Testdaten |
| `tests/Feature/` | Tests für die SVNR-Prüfung, die Historie und den QR-Code |

## Verwendete Packages

| Package | Zweck |
|---|---|
| laravel/framework | MVC-Framework mit Routing, Eloquent, Migrationen und Validierung |
| livewire/livewire | Komponente mit Echtzeit-Validierung, ohne eigenes JavaScript |
| simplesoftwareio/simple-qrcode | Erzeugt den QR-Code als SVG, dafür braucht man kein Imagick |
| tailwindcss | CSS-Framework für das Layout |
| vite und laravel-vite-plugin | Bauen CSS und JS für den Browser |
