<?php
/*
 * Created on   : Sun Oct 06 2024
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : FilesEndpoint.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

namespace Lexoffice\API\Endpoints;

use APIToolkit\Contracts\Abstracts\API\EndpointAbstract;
use APIToolkit\Entities\ID;
use CommonToolkit\Helper\FileSystem\{File as FileHelper, Folder};
use ERRORToolkit\Exceptions\FileSystem\FileNotWrittenException;
use InvalidArgumentException;
use Lexoffice\Contracts\Traits\{FileDownloadTrait, MultipartUploadTrait};
use Lexoffice\Entities\Files\{File, FileContent, FileResource};
use Throwable;

class FilesEndpoint extends EndpointAbstract {
    use FileDownloadTrait, MultipartUploadTrait;

    protected string $endpoint = 'files';

    public const UPLOAD_TIMEOUT = 120.0;

    private const MAX_NAME_ATTEMPTS = 1000;

    /**
     * Beleg-Upload (`type=voucher`): Lexware legt dazu selbst einen Beleg an und
     * liefert dessen ID in {@see FileResource::getVoucherId()}. Gehört die Datei
     * zu einem bestehenden Beleg, ist {@see VouchersEndpoint::addFile()} richtig.
     */
    public function upload(File $file): FileResource {
        return $this->uploadMultipart($this->getEndpointUrl(), $file, ['type' => 'voucher'], 202);
    }

    /**
     * Datei im Speicher, mit Medientyp und vorgeschlagenem Namen. Für
     * E-Rechnungen wählt `application/xml` bzw. `application/pdf` die Darstellung.
     */
    public function downloadContent(ID $id, string $accept = '*/*'): FileContent {
        return $this->fetchFileContent("{$this->getEndpointUrl()}/" . self::pathSegment($id->toString()), $accept);
    }

    /**
     * Schreibt die Datei in das Verzeichnis `$path`; den Namen bestimmt
     * {@see FileContent::getStorageFileName()}. Ist er vergeben, entsteht eine
     * nummerierte Datei; den tatsächlichen Pfad nennt der Rückgabewert.
     *
     * @param bool $overwrite vorhandene Datei gleichen Namens ersetzen
     */
    public function download(ID $id, string $path, string $accept = '*/*', bool $overwrite = false): File {
        $content = $this->downloadContent($id, $accept);

        $lastChar = substr($path, -1);
        $separator = ($lastChar === '/' || $lastChar === '\\') ? '' : '/';
        $filePath = $path . $separator . $content->getStorageFileName();

        if (!$overwrite) {
            $filePath = $this->reserveFile($filePath);
        }
        FileHelper::write($filePath, $content->getContent());

        return new File([
            'id' => $id->toString(),
            'filePath' => $filePath,
        ]);
    }

    /**
     * Legt die Datei leer an, bei vergebenem Namen mit laufender Nummer. Das
     * exklusive Anlegen folgt auch keinem Link, der unter dem Namen liegt.
     */
    private function reserveFile(string $filePath): string {
        for ($number = 0; $number < self::MAX_NAME_ATTEMPTS; $number++) {
            $candidate = $number === 0 ? $filePath : FileHelper::appendToFilename($filePath, " ({$number})");
            $handle = @fopen($candidate, 'x');
            if ($handle !== false) {
                fclose($handle);

                return $candidate;
            }
            if (!FileHelper::exists($candidate) && !is_link($candidate)) {
                break;
            }
        }

        self::logErrorAndThrow(FileNotWrittenException::class, "Unable to create file: {$filePath}");
    }

    /**
     * Lädt in ein eigenes Temp-Verzeichnis je Aufruf (nur für den eigenen Nutzer
     * lesbar). Datei und Verzeichnis räumt der Aufrufer weg; ohne Datei auf der
     * Platte arbeitet {@see downloadContent()}.
     */
    public function get(?ID $id = null): File {
        if (is_null($id)) {
            self::logErrorAndThrow(InvalidArgumentException::class, 'ID is required for getting a file');
        }

        $directory = Folder::createTemp('lexoffice-');
        try {
            return $this->download($id, $directory);
        } catch (Throwable $e) {
            Folder::delete($directory, true);

            throw $e;
        }
    }
}
