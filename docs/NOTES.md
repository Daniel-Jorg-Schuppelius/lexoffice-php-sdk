# Dokumentation: Abweichungen zur offiziellen Lexware API

## Postman Collection Korrekturen

### PUT /articles/{id} - Tippfehler korrigiert

**Datum:** 2026-01-11

**Problem:**  
Die offizielle Lexware Postman Collection unter  
`https://developers.lexware.io/assets/public/Lexware-API-Samples.postman_collection.json`  
enthält einen Tippfehler beim PUT-Endpoint für Articles:

- ❌ **Falsch (offiziell):** `PUT /v1/article/{id}` (Singular)
- ✅ **Korrekt:** `PUT /v1/articles/{id}` (Plural)

Alle anderen Article-Endpoints (GET, POST, DELETE, Collection) verwenden korrekt `/articles` (Plural).

**Korrektur:**  
In unserer lokalen Kopie (`docs/lexoffice-API-Samples.postman_collection.json`) wurde der Pfad auf `/articles` korrigiert, um mit der tatsächlichen API und allen anderen Endpoints konsistent zu sein.

**Betroffene Zeilen:**  
- `raw`: `{{resourceurl}}/v1/articles/...` 
- `path`: `["v1", "articles", "..."]`

---

## Widersprüche in der offiziellen Dokumentation

### Kontaktrolle bei Belegen (`vouchers`, `contactId`)

**Datum:** 2026-10-10

Die API-Referenz schreibt zum `contactId` eines Belegs: „If a contact is
assigned to a voucher, its role must either be Customer, or both Customer and
Vendor.“ Das Kochbuch Buchhaltung
(`https://developers.lexware.io/cookbooks/bookkeeping/`) sagt dagegen:
„Ausgaben-Belege können mit Kontakten des Typs Lieferant (Kreditor) oder dem
sogenannten Sammel-Lieferanten verknüpft werden.“ Mehrere unabhängige
Integrationen buchen `purchaseinvoice` an reine `vendor`-Kontakte. Der Satz der
Referenz gilt offenbar nur für Einnahmebelege. Das SDK prüft die Rolle nicht.

### Antwortcode beim Anlegen

**Datum:** 2026-10-10

Die Statuscode-Tabelle nennt `201 Created` für erfolgreiche POST-Anlagen. Bis
v1.2.x erwarteten `VouchersEndpoint::create()` und `ContactsEndpoint::create()`
exakt `200`; eine `201` warf nach erfolgreichem Anlegen eine Ausnahme. Seit
v1.3.0 gelten beide Codes.

### Belegstatus `unchecked`

Seit dem 14.07.2026 lässt sich ein `unchecked`-Beleg per API nur noch nach
`open` überführen (Changelog). Was beim Anlegen fehlt, ergänzt danach nur noch
der Mensch in Lexware.

### Versandbedingungen am Lieferschein

**Datum:** 2026-10-21

Die Tabelle der Pflichtfelder beim Anlegen nennt `shippingConditions`, die
Eigenschaftsliste und beide Beispiele des Lieferscheins kennen das Feld nicht.
Das SDK sendet es nur, wenn der Aufrufer es setzt. Ein Feld
`deliveryConditions` gibt es nicht; Lieferbedingungen stehen als Text in
`deliveryTerms`.

### Gutschriften ohne Versand und Positionsrabatt

**Datum:** 2026-10-21

Laut Referenz haben Gutschriften im Unterschied zu Rechnungen weder
Fälligkeit noch Versand-, Liefer- und Zahlungsbedingungen noch
Positionsrabatte („Compared to invoices, credit notes do not have …“). Das
SDK modelliert `shippingConditions`, `discountPercentage` und
`closingInvoice` an der Gutschrift deshalb nicht.

### Schreibweise von `electronicDocumentProfile`

**Datum:** 2026-10-21

Die Referenz nennt `NONE`, `EN16931` und `XRechnung` (gemischte
Schreibweise). Das Enum folgt dieser Schreibweise; liefert Lexware einen
anderen Wert (etwa `XRECHNUNG`), bleibt das Feld `null`, der Beleg wird
trotzdem gelesen.

### Belegarten der Belegliste

**Datum:** 2026-10-21

Die Referenz nennt zehn Arten und kündigt weitere an („new voucher types may
be introduced in the future“). `downpaymentdeduction` und `voucher` stehen
nicht in der Referenz; sie sind auf Meldung der workDiary-Anbindung im Enum
`VoucherType` ergänzt.

## SDK-Korrekturen

### `contactId` am Beleg

**Datum:** 2026-10-10

Bis v1.3.0 trug `BaseVoucher::$contactId` die Kontakt-ID mit dem Entity-Namen
`id`; `toArray()`/`toJson()` schrieben deshalb `"contactId": {"id": "…"}` statt
der Zeichenkette, die Lexware erwartet. Seit v1.3.1 nutzt der Beleg
`Lexoffice\Entities\Vouchers\ContactID` (Unterklasse von
`Contacts\ContactID`), `setContactId()` nimmt weiter beide Klassen an.

`Documents\Address::$contactPerson` hatte dieselbe Bauart (Entity-Name
`contactId`). Laut Referenz ist es eine Zeichenkette (Name der Kontaktperson,
nur lesbar); seit v2.0.0 ist es ein `?string`.

### 2.0.0

**Datum:** 2026-10-21

Anlass: Die workDiary-Anbindung führte 19 Lexware-Aufrufe am SDK vorbei, weil
diese Fehler sie verhinderten.

- **IDs sind UUIDs.** Alle ID-Klassen erben von
  `Lexoffice\Contracts\Abstracts\UuidID`; `isValid()` prüft auf UUID
  (`StringHelper::isUuid`, daher common-toolkit `^1.34 || ^2.0`). Bisher
  verlangte `APIToolkit\Entities\ID` eine Zahl: jede Belegadresse mit
  `contactId` war ungültig, Rechnung, Gutschrift, Angebot und AB ließen sich
  so nicht anlegen. Die ID-Klassen setzen ihren Entity-Namen vor der Prüfung
  des Eingangs; `DocumentFileID::fromJson('{"documentFileId": …}')` und damit
  `render()` warfen sonst.
- **Belegadresse.** `Documents\ContactID` erbt wie `Vouchers\ContactID` von
  `Contacts\ContactID`, `Address::setContactId()` nimmt beide an. Das Land
  geht nur hinaus, wenn es angegeben ist (`hasCountryCode()`); die Basisklasse
  des api-toolkit belegt es intern weiter mit DE vor. Eine einmalige Adresse
  ohne `contactId` braucht laut Referenz `name` und `countryCode`.
- **Einzelpreis.** `UnitPrice` sendet nur die gesetzten Beträge; netto bzw.
  brutto leiten die Getter beim Lesen ab, wenn der Steuersatz bekannt ist.
  `taxRatePercentage` hat keine Vorgabe 0 mehr, ebenso `Articles\Price::$taxRate`
  (beide Pflichtfelder laut Referenz). Die Getter liefern `?float`.
- **Lieferschein.** Fehlende `shippingConditions` bleiben leer (bisher
  „service, jetzt“); `getShippingConditions()` liefert `?ShippingConditions`,
  dazu `setShippingConditions()`.
- **E-Rechnungsprofil.** `NamedDocument::getElectronicDocumentProfile()` mit
  Enum `ElectronicDocumentProfile`, nur lesbar.
- **Vorgänger.** `create($data, $precedingSalesVoucherId, $finalize)` sendet
  `precedingSalesVoucherId` für Rechnung, Gutschrift, AB und Lieferschein (wie
  schon bei der Mahnung). `pursue($id, $finalize, $data)` sendet den Beleg;
  ohne `$data` bleibt es beim leeren Body.
- **Dateien.** `downloadContent($id, $accept = '*/*')` liefert `FileContent`
  (Bytes, Medientyp, Dateiname) für `files/{id}` und `/{beleg}/{id}/file`
  (alle Verkaufsbelege samt Abschlagsrechnung). `FilesEndpoint::download()`
  schreibt weiter in ein Verzeichnis, sendet aber `Accept: */*` statt
  `application/json`. `render()` (`/document`) ist laut Referenz veraltet.
- **Buchungsbeleg.** `Vouchers\Voucher::$files` ist `FileIDs` (Liste von
  UUIDs) statt `Files`; ein PUT schreibt die Liste unverändert zurück.
- **Tolerante Enums.** Lesende Felder, die Lexware erweitert, sind nullbar:
  ein unbekannter Wert wird `null` (api-toolkit ≥ 2.7), statt die Seite
  scheitern zu lassen: `VoucherList\Voucher::$voucherType`,
  `PaymentItem::$paymentItemType`, `EventSubscription::$eventType`,
  `electronicDocumentProfile`. Die Getter liefern nullbare Typen.
- **Enum-Werte.** `VoucherType`: `orderconfirmation`, `quotation`,
  `deliverynote` (Referenz) sowie `downpaymentdeduction`, `voucher`;
  `PaymentItemType::IRRECOVERABLERECEIVABLE`;
  `EventType::DELIVERY_NOTE_STATUS_CHANGED`; `VoucherStatus::BLANK`.
- **Weitere Nullwerte laut Referenz.** `VoucherList\Voucher::$openAmount`
  (z. B. Entwürfe) und `Payment::$paidDate` (nur bei bezahlten Belegen).

### Serienvorlage, Webhooks, Referenzabgleich

**Datum:** 2026-12-19

Anlass: Abgleich mit der HTML-Referenz (letzter Changelog-Eintrag 11.08.2026).
Das bisherige Werkzeug `tools/check-endpoint-coverage.php` misst nur gegen die
Postman-Sammlung, und die kennt nicht einmal die `/file`-Unterressource von 2025.

- **Serienvorlage.** `RecurringTemplateSettings` kannte `retroactiveInvoice`
  (API seit 21.08.2025) und `lastExecutionDate` nicht; `NamedEntity` verwarf
  beide beim Lesen still, auch in `toArray()`. Neu: `isRetroactiveInvoice()`
  (fehlt das Feld, `false`) und `getLastExecutionDate()` (null, solange die
  Vorlage nie lief).
- **Webhook-Rückruf.** `WebhookCallback` liest den Body (`organizationId`,
  `eventType`, `resourceId`, `eventDate`). Den Ereignistyp hält sie als Text:
  `getEventType()` gibt das Enum oder null, `getEventTypeName()` immer den
  gelieferten Wert, damit ein neuer Typ nicht verloren geht.
- **Webhook-Signatur.** `Lexoffice\API\WebhookSignature::verify()` prüft
  `X-Lxo-Signature` (RSA-SHA512, base64) über `CryptoHelper::rsaVerify()` aus
  dem common-toolkit mit dem öffentlichen Schlüssel aus
  `https://developers.lexware.io/webhookSignature/public/public_key.pub`.
  Fehlende oder kaputte Signatur und unbrauchbarer Schlüssel ergeben `false`.
  Der Test nutzt Lexwares Beispiel-Payload und -Signatur aus der Referenz.
  Die frühere Aussage in der README, ohne gemeinsames Secret sei keine Prüfung
  möglich, war falsch: Lexware signiert asymmetrisch.
- **Referenzabgleich.** `tools/extract-api-reference.php` zieht Feldtabellen,
  Filterparameter, Anfragen und Ereignistypen nach
  `docs/lexware-api-reference.json`; `tests/API/ApiReferenceCoverageTest.php`
  verlangt für jede Tabelle eine Klasse (oder einen Grund), für jedes Feld eine
  Eigenschaft, für jede Anfrage eine Endpunkt-Methode und gleiche Ereignistypen.

### Signatur über den rohen Body

**Datum:** 2026-12-19

Die Referenz sagt, signiert sei der JSON-Body „without whitespaces and
linebreaks“. Lexware sendet genau diese kompakte Form; Lexwares
Beispiel-Payload verifiziert unverändert (`openssl dgst -sha512 -verify`).
Geprüft wird deshalb der rohe Body. Ein neu kodierter Body (`json_encode`)
kann abweichen (Escaping, Reihenfolge) und fällt durch.

### Korrekturen aus dem Paket-Vollscan

**Datum:** 2026-12-25

**Lesen**

- **Nicht gelieferte Felder.** Getter warfen `Error: must not be accessed before
  initialization`, wenn die Antwort ein optionales Feld nicht enthielt. Jetzt
  liefern sie `null`. Einige Rückgabetypen sind dafür nullbar geworden, wo die
  Beispiele der Referenz das Feld weglassen (z. B.
  `Quotation::getPaymentConditions()`, `RecurringTemplate::getExtendedLineItems()`,
  `PaymentConditions::getPaymentDiscountConditions()`).
  Pflichtfelder eines Belegs (`getVoucherDate()`, `getTaxConditions()` …) bleiben
  nicht nullbar und werfen weiter, wenn sie fehlen, so in den Listeneinträgen der
  Serienvorlagen; das Datum dort vorher mit `toArray()` prüfen.
- **`new X()` belegt nichts vor.** Bisher setzte der Konstruktor ohne Daten jedes
  Feld, Enums auf ihren ersten Fall und Datumsfelder auf „jetzt“. Leer angelegt
  werden nur noch Pflicht-Unterobjekte und -Listen.
- **Unbekannte Enum-Werte.** Alle Enum-Felder der Antwort lesen sich als `null`,
  wenn das SDK den Wert nicht kennt; `getEnumValue('voucherType')` liefert den
  Text, `toArray()` behält ihn. Pflichtfelder prüft weiter `isValid()`. Ausnahme
  ist die Währung: ein unbekannter Wert wirft, sonst würde daraus Euro. Laut
  Referenz ist sie immer `EUR`.
- **Steuergebiete.** `ES_CN` (Kanaren) und `GR_69` (Athos) stehen in der
  Länderliste der Referenz, sind aber keine ISO-Codes. `getCountryCode()` liefert
  das Land, `getCountryRegionCode()` und `toArray()` den gelieferten Code.
- **Einzelpreise.** `UnitPrice` und `Articles\Price` lesen vier Nachkommastellen
  („up to 4 decimals“); glatte Beträge bleiben zweistellig.
- **Interne Felder.** Antwortschlüssel wie `valueClassName` oder `logger`
  erreichen die Eigenschaften der Basisklasse nicht mehr.

**Anfragen**

- **IDs** gehen als ein kodiertes Pfadsegment hinaus, `precedingSalesVoucherId`
  über `createUrl()`. Leere IDs, `.` und `..` werfen `InvalidArgumentException`.
- **Suchtexte.** Kontakte, Belege und Belegliste kodieren `&`, `<` und `>` als
  HTML-Entität. Beleg: <https://developers.lexware.io/docs/>, Abschnitt „Search
  String Encoding“: „The HTML special characters &, <, and > need to be sent to
  Lexware in their html encoded form“, Beispiel
  `name=johnson%20%26amp%3B%20partner`. Schon kodierte Werte bleiben, für andere
  Endpunkte gilt die Regel laut Referenz nicht.
- **`pursue()`** verlangt den Beleg; ohne `$data` wirft es, statt wie seit 2.0.0
  beschrieben einen leeren Body zu senden. Die Postman-Sammlung sendet immer den
  vollständigen Beleg. `finalize` geht jetzt bei allen fünf Belegarten mit.
- **Event-Abos** lassen sich nicht ändern: weder Referenz noch Postman-Sammlung
  kennen ein PUT. `update()` wirft `NotAllowedException`; löschen und neu anlegen.
- **`POST /delivery-notes/{id}/sendmail`** steht nur in der Postman-Sammlung.
  `sendMail()` bleibt, ob Lexware den Pfad noch anbietet, ist nicht geprüft. Die
  Gegenrichtung des Abgleichs prüft `tests/API/EndpointRequestCoverageTest.php`.

**Seiten**

- `searchAll()` folgt `last` und `totalPages` statt der Zahl der Einträge. Der
  Rückgabewert des Generators (`getReturn()`) ist `false`, wenn `$maxPages` vor
  der letzten Seite erreicht war. Eine leere Seite vor dem angekündigten Ende
  wirft `RuntimeException`.
- `VoucherListEndpoint::get()` liest alle Seiten statt nur der ersten und wirft
  `RuntimeException`, wenn das nicht gelingt.

**Dateien**

- `FilesEndpoint::download()` überschreibt nichts mehr: bei vergebenem Namen
  entsteht `Name (1).pdf`; `overwrite: true` ersetzt wie bisher. Der Name
  kommt aus `FileContent::getStorageFileName()` (keine Punktdatei, nur
  pdf/jpg/jpeg/png/xml, sonst `.bin`). `get()` nutzt je Aufruf ein eigenes
  Temp-Verzeichnis, das der Aufrufer wegräumt.
- `Content-Disposition`: `filename*` (RFC 5987) wird dekodiert und geht vor
  `filename`.
- Uploads prüfen vor der Anfrage Typ (Endung oder Inhalt) und Größe. Die Referenz
  sagt „5 MB“ ohne Einheit; das SDK lässt 5 × 1024 × 1024 Bytes zu.

## Nicht in der API

**Stand:** 2026-12-19

Lexware Office bietet einige Funktionen nur in der Oberfläche an. Die
Referenz kennt dafür weder Endpunkt noch Feld:

- **Unterlagen in E-Rechnungen einbetten** („Leistungsnachweise“, Timeline
  9.12.2026): PDF, PNG oder JPEG, höchstens 10 Dateien, zusammen höchstens 10 MB,
  je Datei 5 MB, Base64 im XML (BG-24). Änderbar nur bis zum Abschließen der
  Rechnung. Eine per API angelegte Rechnung bekommt Unterlagen also nur, wenn
  sie als Entwurf angelegt und in Lexware ergänzt wird.
- **GLN** des Empfängers, der Lieferadresse und die eigene GLN (4.11. und
  16.12.2026); im Kontakt hängt sie an der Adresse.
- **Bestellnummer** (BT-13) in der E-Rechnung (4.11.2026).

Taucht eines davon in der Referenz auf, meldet es der Abgleich als neue
Tabelle oder Anfrage.

---

*Diese Datei dokumentiert Abweichungen zwischen der offiziellen Lexware API-Dokumentation und unserer lokalen Kopie.*
