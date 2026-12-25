<?php
/*
 * Created on   : Sat Jun 14 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : FilesEndpointOfflineTest.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

namespace Tests\Endpoints\Offline;

use APIToolkit\Entities\ID;
use InvalidArgumentException;
use Lexoffice\API\Endpoints\FilesEndpoint;
use Lexoffice\Entities\Files\{File, FileResource};
use Tests\Contracts\OfflineEndpointTest;

class FilesEndpointOfflineTest extends OfflineEndpointTest {
    private FilesEndpoint $endpoint;
    private string $binaryBody;
    private string $tmpDir;

    protected function setUp(): void {
        parent::setUp();
        $this->endpoint = new FilesEndpoint($this->mockClient, $this->logger);
        $this->tmpDir = sys_get_temp_dir() . '/lexoffice-files-test-' . uniqid();
        mkdir($this->tmpDir);
    }

    protected function tearDown(): void {
        parent::tearDown();
        if (is_dir($this->tmpDir)) {
            foreach (glob($this->tmpDir . '/*') ?: [] as $file) {
                @unlink($file);
            }
            @rmdir($this->tmpDir);
        }
    }

    protected function setupMockResponses(): void {
        // Raw binary content that is NOT valid base64; base64_decode() would corrupt it.
        $this->binaryBody = "%PDF-1.4\n\x00\x01\x02\xFF\xFEhello\n";
        $this->mockClient->addResponse(
            'GET',
            'files/*',
            200,
            $this->binaryBody,
            ['Content-Disposition' => 'attachment; filename="invoice.pdf"']
        );
    }

    public function test_download_writes_raw_body_verbatim(): void {
        $file = $this->endpoint->download(new ID('abc-123'), $this->tmpDir);

        $this->assertInstanceOf(File::class, $file);
        $path = $file->getFilePath();
        $this->assertNotNull($path);
        $this->assertFileExists($path);
        // The raw body must be written unchanged (no base64 decoding / no corruption).
        $this->assertSame($this->binaryBody, file_get_contents($path));
    }

    public function test_download_uses_filename_from_content_disposition(): void {
        $file = $this->endpoint->download(new ID('abc-123'), $this->tmpDir);

        $path = $file->getFilePath();
        $this->assertNotNull($path);
        $this->assertSame('invoice.pdf', basename($path));
    }

    public function test_download_joins_path_without_double_slash(): void {
        // Path already ending in a separator must not produce a double slash.
        $file = $this->endpoint->download(new ID('abc-123'), $this->tmpDir . '/');

        $path = $file->getFilePath();
        $this->assertNotNull($path);
        $this->assertStringNotContainsString('//', $path);
        $this->assertSame($this->tmpDir . '/invoice.pdf', $path);
    }

    public function test_download_falls_back_to_default_filename(): void {
        $this->mockClient->clearResponses();
        $this->mockClient->addResponse('GET', 'files/*', 200, 'data', []); // no Content-Disposition

        $file = $this->endpoint->download(new ID('no-header'), $this->tmpDir);

        $path = $file->getFilePath();
        $this->assertNotNull($path);
        $this->assertSame('downloaded_file', basename($path));
        $this->assertSame('data', file_get_contents($path));
    }

    public function test_upload_throws_for_missing_file(): void {
        $this->expectException(InvalidArgumentException::class);

        $this->endpoint->upload(new File(['filePath' => $this->tmpDir . '/does-not-exist.pdf']));
    }

    public function test_upload_succeeds_with_existing_file(): void {
        $this->mockClient->clearResponses();
        $body = json_encode(['id' => 'new-file-id']);
        $this->assertNotFalse($body);
        $this->mockClient->addResponse('POST', 'files', 202, $body);

        $localFile = $this->tmpDir . '/upload.pdf';
        file_put_contents($localFile, '%PDF-1.4 dummy');

        $resource = $this->endpoint->upload(new File(['filePath' => $localFile]));

        $this->assertInstanceOf(FileResource::class, $resource);
        $this->assertRequestMade('POST', 'files');
    }

    public function test_upload_returns_the_voucher_created_by_lexware(): void {
        $this->mockClient->clearResponses();
        $this->mockClient->addResponse('POST', 'files', 202, (string) json_encode([
            'id' => '8118c402-1c70-4da1-a9f1-a22f480cc623',
            'voucherId' => '1deeb1c1-47d6-43f9-9512-c18dd37826fe',
        ]));
        $localFile = $this->tmpDir . '/upload.pdf';
        file_put_contents($localFile, '%PDF-1.4 dummy');

        $resource = $this->endpoint->upload(new File(['filePath' => $localFile]));

        $this->assertSame('1deeb1c1-47d6-43f9-9512-c18dd37826fe', $resource->getVoucherId()?->toString());
    }

    /** lexoffice-13: vorher ging jede Datei hinaus und scheiterte erst bei Lexware. */
    public function test_upload_rejects_an_unsupported_file_type(): void {
        $localFile = $this->tmpDir . '/brief.docx';
        file_put_contents($localFile, "PK\x03\x04 kein Beleg");

        try {
            $this->endpoint->upload(new File(['filePath' => $localFile]));
            $this->fail('Dateityp wurde angenommen');
        } catch (InvalidArgumentException) {
            $this->assertNoRequestsMade();
        }
    }

    /** lexoffice-13: „5 MB“ großzügig gelesen; darüber lehnt Lexware sicher ab. */
    public function test_upload_rejects_a_file_above_the_size_limit(): void {
        $localFile = $this->tmpDir . '/gross.pdf';
        file_put_contents($localFile, '%PDF-1.4' . str_repeat('x', File::MAX_UPLOAD_SIZE));
        $this->assertFalse((new File(['filePath' => $localFile]))->isValid());

        try {
            $this->endpoint->upload(new File(['filePath' => $localFile]));
            $this->fail('Dateigröße wurde angenommen');
        } catch (InvalidArgumentException) {
            $this->assertNoRequestsMade();
        }
    }

    /** Fehlt die Endung, entscheidet der Inhalt. */
    public function test_upload_accepts_a_known_content_without_extension(): void {
        $this->mockClient->clearResponses();
        $this->mockClient->addResponse('POST', 'files', 202, '{"id": "8118c402-1c70-4da1-a9f1-a22f480cc623"}');
        $localFile = $this->tmpDir . '/b7f3a9';
        file_put_contents($localFile, "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n");

        $file = new File(['filePath' => $localFile]);
        $this->assertTrue($file->isValid());
        $this->endpoint->upload($file);

        $this->assertRequestMade('POST', 'files');
    }

    /** lexoffice-13: eine ID macht eine unbrauchbare lokale Datei nicht hochladbar. */
    public function test_file_id_does_not_validate_a_local_file(): void {
        $id = '8118c402-1c70-4da1-a9f1-a22f480cc623';

        $this->assertTrue((new File(['id' => $id]))->isValid());
        $this->assertNull((new File(['id' => $id]))->getFilePath());
        $this->assertFalse((new File(['id' => $id, 'filePath' => $this->tmpDir . '/fehlt.pdf']))->isValid());
    }

    public function test_xml_is_a_valid_upload_and_the_upload_name_is_free(): void {
        $localFile = $this->tmpDir . '/b7f3a9.bin';
        file_put_contents($localFile, '<?xml version="1.0"?><Invoice/>');

        $named = new File(['filePath' => $localFile, 'fileName' => 'xrechnung.xml']);

        $this->assertSame('xrechnung.xml', $named->getFileName());
        $this->assertTrue($named->isValid());
        $this->assertSame('b7f3a9.bin', (new File(['filePath' => $localFile]))->getFileName());
    }
}
