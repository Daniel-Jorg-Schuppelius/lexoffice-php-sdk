<?php
/*
 * Created on   : Wed Oct 21 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : FileDownloadTransportTest.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

namespace Tests\API;

use CommonToolkit\Helper\FileSystem\Folder;
use GuzzleHttp\Psr7\Response;
use Lexoffice\API\Endpoints\Documents\{CreditNotesEndpoint, DeliveryNotesEndpoint, DownPaymentInvoicesEndpoint, DunningsEndpoint, InvoicesEndpoint, OrderConfirmationsEndpoint, QuotationsEndpoint};
use Lexoffice\API\Endpoints\FilesEndpoint;
use Lexoffice\Entities\Documents\DocumentFileID;
use Lexoffice\Entities\Files\{FileContent, FileID};
use Lexoffice\Entities\Vouchers\VoucherID;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Contracts\TransportTestCase;

/**
 * Dateiabruf: Bytes, Medientyp und Dateiname im Speicher, mit passendem
 * Accept-Header.
 */
class FileDownloadTransportTest extends TransportTestCase {
    private const FILE_ID = '75295db7-7e69-4630-befd-a7f4ddfdaa83';
    private const VOUCHER_ID = 'e9066f04-8cc7-4616-93f8-ac9ecc8479c8';

    /**
     * Bis v1.3.2 schrieb der Endpunkt nur auf die Platte, sendete den
     * Client-Standard `Accept: application/json` und nannte den Typ nicht.
     */
    public function test_file_content_is_returned_with_its_media_type(): void {
        $this->handler->append(new Response(200, [
            'Content-Type' => 'application/xml;charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="RE-4711.xml"',
        ], '<?xml version="1.0"?><Invoice/>'));

        $file = (new FilesEndpoint($this->client()))->downloadContent(new FileID(self::FILE_ID), 'application/xml');

        $request = $this->lastRequest();
        $this->assertSame('https://api.lexware.io/v1/files/' . self::FILE_ID, (string) $request->getUri());
        $this->assertSame('application/xml', $request->getHeaderLine('Accept'));
        $this->assertSame('<?xml version="1.0"?><Invoice/>', $file->getContent());
        $this->assertSame('application/xml', $file->getMimeType());
        $this->assertSame('application/xml;charset=UTF-8', $file->getContentType());
        $this->assertSame('RE-4711.xml', $file->getFileName());
        $this->assertSame(31, $file->getSize());
    }

    public function test_default_accept_is_any_media_type(): void {
        $this->handler->append(new Response(200, ['Content-Type' => 'application/pdf'], '%PDF-1.4'));

        $file = (new FilesEndpoint($this->client()))->downloadContent(new FileID(self::FILE_ID));

        $this->assertSame('*/*', $this->lastRequest()->getHeaderLine('Accept'));
        $this->assertSame('application/pdf', $file->getMimeType());
        $this->assertNull($file->getFileName());
    }

    public function test_download_to_directory_sends_any_media_type(): void {
        $this->handler->append(new Response(200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="beleg.pdf"'], '%PDF-1.4'));
        $dir = sys_get_temp_dir() . '/lexoffice-download-' . uniqid();
        mkdir($dir);

        try {
            $file = (new FilesEndpoint($this->client()))->download(new FileID(self::FILE_ID), $dir);

            $this->assertSame('*/*', $this->lastRequest()->getHeaderLine('Accept'));
            $this->assertSame($dir . '/beleg.pdf', $file->getFilePath());
            $this->assertSame('%PDF-1.4', file_get_contents($dir . '/beleg.pdf'));
        } finally {
            @unlink($dir . '/beleg.pdf');
            @rmdir($dir);
        }
    }

    /**
     * lexoffice-05: der Name stammt von dem, der die Datei in Lexware
     * eingeliefert hat. Vorher überschrieb er eine gleichnamige Datei.
     */
    public function test_download_never_overwrites_an_existing_file(): void {
        $dir = Folder::createTemp('lexoffice-test-');
        file_put_contents("{$dir}/Rechnung.pdf", 'alt');
        try {
            $names = [];
            foreach (['neu', 'noch neuer'] as $content) {
                $this->respondFile($content, 'attachment; filename="Rechnung.pdf"');
                $names[$content] = (string) (new FilesEndpoint($this->client()))->download(new FileID(self::FILE_ID), $dir)->getFilePath();
            }

            $this->assertSame('alt', file_get_contents("{$dir}/Rechnung.pdf"));
            $this->assertCount(2, array_unique($names));
            foreach ($names as $content => $path) {
                $this->assertSame($dir, dirname($path));
                $this->assertStringEndsWith('.pdf', $path);
                $this->assertSame($content, file_get_contents($path));
            }

            $this->respondFile('ersetzt', 'attachment; filename="Rechnung.pdf"');
            $file = (new FilesEndpoint($this->client()))->download(new FileID(self::FILE_ID), $dir, '*/*', true);
            $this->assertSame("{$dir}/Rechnung.pdf", $file->getFilePath());
            $this->assertSame('ersetzt', file_get_contents("{$dir}/Rechnung.pdf"));
        } finally {
            Folder::delete($dir, true);
        }
    }

    /**
     * lexoffice-05: ein Symlink unter dem erwarteten Namen lenkt das Schreiben nicht um.
     */
    public function test_download_does_not_follow_a_planted_link(): void {
        $dir = Folder::createTemp('lexoffice-test-');
        file_put_contents("{$dir}/ziel.txt", 'geheim');
        symlink("{$dir}/ziel.txt", "{$dir}/Rechnung.pdf");
        try {
            $this->respondFile('neu', 'attachment; filename="Rechnung.pdf"');
            $file = (new FilesEndpoint($this->client()))->download(new FileID(self::FILE_ID), $dir);

            $this->assertSame('geheim', file_get_contents("{$dir}/ziel.txt"));
            $this->assertSame('neu', file_get_contents((string) $file->getFilePath()));
        } finally {
            Folder::delete($dir, true);
        }
    }

    /**
     * lexoffice-05: get() schrieb unter vorhersagbarem Namen in das gemeinsame
     * Temp-Verzeichnis; zwei Abrufe teilten sich eine Datei.
     */
    public function test_get_uses_a_private_directory_per_call(): void {
        $paths = [];
        try {
            foreach (['Mandant A', 'Mandant B'] as $content) {
                $this->respondFile($content, '');
                $paths[$content] = (string) (new FilesEndpoint($this->client()))->get(new FileID(self::FILE_ID))->getFilePath();
            }

            foreach ($paths as $content => $path) {
                $this->assertSame($content, file_get_contents($path));
                $this->assertNotSame(sys_get_temp_dir(), dirname($path));
                $this->assertSame(0700, fileperms(dirname($path)) & 0777);
            }
        } finally {
            foreach ($paths as $path) {
                if (dirname($path) !== sys_get_temp_dir()) {
                    Folder::delete(dirname($path), true);
                }
            }
        }
    }

    /**
     * lexoffice-05: Name im Dateisystem — keine Punktdatei, kein Pfad, nur
     * Endungen, die Lexware für Belege kennt.
     *
     * @return array<string, array{string, string, string}>
     */
    public static function storageNames(): array {
        return [
            'üblicher Name' => ['RE-4711.pdf', 'application/pdf', 'RE-4711.pdf'],
            'Großschreibung' => ['SCAN.PDF', 'application/pdf', 'SCAN.PDF'],
            'Umlaute' => ['Rechnung Müller.xml', 'application/xml', 'Rechnung Müller.xml'],
            'Punktdatei' => ['.htaccess', 'text/plain', 'htaccess.bin'],
            'Skript' => ['index.php', 'application/pdf', 'index_php.pdf'],
            'Skript ohne Typ' => ['index.php', '', 'index_php.bin'],
            'ohne Endung' => ['Beleg', 'image/png', 'Beleg.png'],
            'Pfad' => ['../../etc/x.pdf', 'application/pdf', 'x.pdf'],
            'Windows-Pfad' => ['C:\\Belege\\x.pdf', 'application/pdf', 'x.pdf'],
            'nur Punkte' => ['..', 'application/pdf', 'downloaded_file'],
            'fehlt' => ['', 'application/pdf', 'downloaded_file'],
        ];
    }

    #[DataProvider('storageNames')]
    public function test_storage_name_is_safe(string $name, string $contentType, string $expected): void {
        $content = FileContent::fromResponse(new Response(200, array_filter([
            'Content-Type' => $contentType,
            'Content-Disposition' => $name === '' ? '' : "attachment; filename=\"{$name}\"",
        ])), 'x');

        $this->assertSame($expected, $content->getStorageFileName());
    }

    /**
     * lexoffice-12: `filename*` (RFC 5987) trägt Zeichensatz und Kodierung und
     * geht vor `filename`.
     *
     * @return array<string, array{string, string|null}>
     */
    public static function dispositions(): array {
        return [
            'nur filename*' => ["attachment; filename*=UTF-8''Rechnung%20M%C3%BCller.pdf", 'Rechnung Müller.pdf'],
            'filename zuerst' => ["attachment; filename=\"Rechnung Muller.pdf\"; filename*=UTF-8''Rechnung%20M%C3%BCller.pdf", 'Rechnung Müller.pdf'],
            'filename* zuerst' => ["attachment; filename*=utf-8'de'Rechnung%20M%C3%BCller.pdf; filename=\"x.pdf\"", 'Rechnung Müller.pdf'],
            'anderer Zeichensatz' => ["attachment; filename*=ISO-8859-1''M%FCller.pdf", 'Müller.pdf'],
            'unbekannter Zeichensatz' => ["attachment; filename=\"x.pdf\"; filename*=nix-8''M%FCller.pdf", 'x.pdf'],
            'kodierter Pfad' => ["attachment; filename*=UTF-8''..%2F..%2Fetc%2Fx.pdf", 'x.pdf'],
            'nur filename' => ['attachment; filename="RE-4711.xml"', 'RE-4711.xml'],
            'ohne Anführungszeichen' => ['attachment; filename=RE-4711.xml', 'RE-4711.xml'],
            'einfache Anführungszeichen' => ["attachment; filename='RE-4711.xml'", 'RE-4711.xml'],
            'Semikolon im Namen' => ['attachment; filename="A; B.pdf"; size=3', 'A; B.pdf'],
            'maskiertes Anführungszeichen' => ['attachment; filename="A \\"B\\".pdf"', 'A "B".pdf'],
            'Verzeichnis' => ['attachment; filename=".."', null],
            'leer' => ['attachment; filename=""', null],
            'ohne Name' => ['attachment', null],
        ];
    }

    #[DataProvider('dispositions')]
    public function test_file_name_follows_the_content_disposition(string $disposition, ?string $expected): void {
        $this->assertSame($expected, FileContent::fromResponse(new Response(200, ['Content-Disposition' => $disposition]), 'x')->getFileName());
    }

    private function respondFile(string $content, string $disposition): void {
        $this->handler->append(new Response(200, array_filter(['Content-Type' => 'application/pdf', 'Content-Disposition' => $disposition]), $content));
    }

    /**
     * @return array<string, array{class-string, string}>
     */
    public static function documentEndpoints(): array {
        return [
            'Rechnung' => [InvoicesEndpoint::class, 'invoices'],
            'Gutschrift' => [CreditNotesEndpoint::class, 'credit-notes'],
            'Lieferschein' => [DeliveryNotesEndpoint::class, 'delivery-notes'],
            'Mahnung' => [DunningsEndpoint::class, 'dunnings'],
            'Auftragsbestätigung' => [OrderConfirmationsEndpoint::class, 'order-confirmations'],
            'Angebot' => [QuotationsEndpoint::class, 'quotations'],
            'Abschlagsrechnung' => [DownPaymentInvoicesEndpoint::class, 'down-payment-invoices'],
        ];
    }

    /**
     * `GET /{beleg}/{id}/file` fehlte bis v1.3.2.
     *
     * @param class-string $endpointClass
     */
    #[DataProvider('documentEndpoints')]
    public function test_document_file_subresource(string $endpointClass, string $path): void {
        $this->handler->append(new Response(200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="RE1019.pdf"',
        ], '%PDF-1.7'));

        /** @var InvoicesEndpoint|DownPaymentInvoicesEndpoint $endpoint */
        $endpoint = new $endpointClass($this->client());
        $file = $endpoint->downloadContent(new VoucherID(self::VOUCHER_ID), 'application/pdf');

        $request = $this->lastRequest();
        $this->assertSame('GET', $request->getMethod());
        $this->assertSame("https://api.lexware.io/v1/{$path}/" . self::VOUCHER_ID . '/file', (string) $request->getUri());
        $this->assertSame('application/pdf', $request->getHeaderLine('Accept'));
        $this->assertSame('%PDF-1.7', $file->getContent());
        $this->assertSame('RE1019.pdf', $file->getFileName());
    }

    /**
     * Bis v1.3.2 warf render() „Name documentFileId does not match entity
     * name id“: der Entity-Name wurde erst nach der Prüfung gesetzt.
     */
    public function test_render_reads_the_document_file_id(): void {
        $this->respondJson(200, ['documentFileId' => 'b26e1d73-19ff-46b1-8929-09d8d73d4167']);

        $fileId = (new InvoicesEndpoint($this->client()))->render(new VoucherID(self::VOUCHER_ID));

        $this->assertSame('https://api.lexware.io/v1/invoices/' . self::VOUCHER_ID . '/document', (string) $this->lastRequest()->getUri());
        $this->assertInstanceOf(DocumentFileID::class, $fileId);
        $this->assertSame('b26e1d73-19ff-46b1-8929-09d8d73d4167', $fileId->toString());
        $this->assertSame(['documentFileId' => 'b26e1d73-19ff-46b1-8929-09d8d73d4167'], $fileId->toArray());
    }
}
