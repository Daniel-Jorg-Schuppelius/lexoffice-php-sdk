# Änderungen

Was Aufrufer bemerken. Einzelheiten und Belege stehen in [docs/NOTES.md](docs/NOTES.md),
ältere Stände in den [Tags auf GitHub](https://github.com/daniel-jorg-schuppelius/lexoffice-php-sdk/tags).

## 2.2.0 (2026-12-25)

### Voraussetzungen

- PHP 8.6 ist zugelassen.
- `php-api-toolkit` ab 2.14.
- `php-common-toolkit` ab 2.14 und die Erweiterung mbstring. Direkt genutzte Pakete
  (Guzzle, PSR) sind deklariert.

### Lesen

- Fehlt ein optionales Feld in der Antwort, liefert der Getter `null` statt einen `Error`
  zu werfen. Mehrere Getter sind deshalb nullbar, vor allem für Enums; eine statische
  Analyse kann das melden.
- Ein unbekannter Enum-Wert lässt nur das Feld leer, nicht mehr die ganze Seite scheitern.
  Den Text liefert `getEnumValue('feld')`. Währung und Land werfen weiter.
- Die Ländercodes `ES_CN` und `GR_69` werden gelesen.
- Einzelpreise behalten die 3. und 4. Nachkommastelle.
- `VoucherListEndpoint::get()` liest alle Seiten und wirft `RuntimeException`, wenn das
  nicht gelingt. `searchAll()` liefert über `getReturn()` `false`, wenn Seiten fehlen.

### Schreiben und Suchen

- `new X()` belegt keine Enums, Datumsfelder oder IDs mehr vor. Bisher gingen etwa
  `distanceSales` oder die Währung AED ungefragt hinaus.
- Suchtexte mit `&`, `<` oder `>` werden bei Kontakten, Belegen und Belegliste so kodiert,
  wie Lexware es verlangt.
- `pursue()` ohne Beleg wirft `InvalidArgumentException`; `$finalize` wirkt bei allen
  Belegarten.
- `EventSubscriptions::update()` wirft `NotAllowedException`: Die API kennt kein Ändern.
- Eine leere ID, `.` und `..` werfen `InvalidArgumentException`; alle IDs werden kodiert.

### Dateien

- Der Upload nimmt nur pdf, jpg, png und xml bis 5 MiB an und wirft sonst vor der Anfrage
  `InvalidArgumentException`.
- `download()` überschreibt keine vorhandene Datei, sondern nummeriert. Mit dem neuen vierten
  Parameter `$overwrite = true` ersetzt es wie bisher.
- `get()` legt die Datei in einem eigenen Temp-Verzeichnis je Aufruf ab; der Aufrufer
  räumt es weg.
