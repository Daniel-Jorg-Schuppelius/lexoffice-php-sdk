<?php
/*
 * Created on   : Wed Oct 21 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : FileContent.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

namespace Lexoffice\Entities\Files;

use CommonToolkit\Helper\FileSystem\File as FileHelper;
use Psr\Http\Message\ResponseInterface;

/**
 * Heruntergeladene Datei im Speicher: Inhalt, Medientyp aus `Content-Type`
 * und vorgeschlagener Name aus `Content-Disposition`.
 */
class FileContent {
    /** Name einer Datei ohne brauchbare Angabe in `Content-Disposition`. */
    public const DEFAULT_FILE_NAME = 'downloaded_file';

    private const STORAGE_EXTENSIONS = [...File::ALLOWED_EXTENSIONS, 'jpeg'];

    public function __construct(
        private readonly string $content,
        private readonly ?string $contentType = null,
        private readonly ?string $fileName = null
    ) {}

    public static function fromResponse(ResponseInterface $response, string $content): self {
        $contentType = $response->getHeaderLine('Content-Type');
        $fileName = self::parseFileName($response->getHeaderLine('Content-Disposition'));

        return new self($content, $contentType !== '' ? $contentType : null, $fileName);
    }

    /**
     * `filename*` (RFC 5987/6266: Zeichensatz'Sprache'prozentkodierter Name) geht
     * vor `filename`; geliefert wird nur der letzte Pfadanteil.
     */
    private static function parseFileName(string $disposition): ?string {
        $name = null;
        if (preg_match('/(?:^|;)\s*filename\*\s*=\s*"?([\w-]+)\'[^\']*\'([^;"]+)/i', $disposition, $matches) === 1) {
            $name = self::decodeExtendedValue($matches[1], $matches[2]);
        }
        if ($name === null && preg_match('/(?:^|;)\s*filename\s*=\s*(?:"((?:[^"\\\\]|\\\\.)*)"|\'([^\']*)\'|([^;]*))/i', $disposition, $matches, PREG_UNMATCHED_AS_NULL) === 1) {
            $name = $matches[1] !== null ? str_replace('\\"', '"', $matches[1]) : trim($matches[2] ?? $matches[3] ?? '');
        }

        $name = $name === null ? '' : trim(substr($name, (int) strrpos('/' . strtr($name, '\\', '/'), '/')));

        return in_array($name, ['', '.', '..'], true) ? null : $name;
    }

    private static function decodeExtendedValue(string $charset, string $value): ?string {
        // Mehr als diese beiden Zeichensätze verlangt RFC 5987 nicht.
        $charset = strtoupper($charset);

        return in_array($charset, ['UTF-8', 'ISO-8859-1'], true)
            ? mb_convert_encoding(rawurldecode(trim($value)), 'UTF-8', $charset)
            : null;
    }

    public function getContent(): string {
        return $this->content;
    }

    /** Medientyp ohne Parameter, z. B. `application/pdf`. */
    public function getMimeType(): ?string {
        if ($this->contentType === null) {
            return null;
        }

        return strtolower(trim(explode(';', $this->contentType, 2)[0]));
    }

    /** Vollständiger `Content-Type`-Header, z. B. `application/xml;charset=UTF-8`. */
    public function getContentType(): ?string {
        return $this->contentType;
    }

    /**
     * Name laut Lexware, für die Anzeige. Er stammt von dem, der die Datei dort
     * eingeliefert hat; zum Ablegen {@see getStorageFileName()} verwenden.
     */
    public function getFileName(): ?string {
        return $this->fileName;
    }

    /**
     * Name zum Ablegen im Dateisystem: keine Steuerzeichen, keine Punktdatei und
     * nur Endungen, die Lexware für Belege kennt. Eine fremde Endung weicht der
     * zum Medientyp passenden, sonst `.bin`.
     */
    public function getStorageFileName(): string {
        $name = ltrim(FileHelper::sanitizeDisplayName($this->fileName ?? '', 200, ''), '. ');
        if ($name === '') {
            return self::DEFAULT_FILE_NAME;
        }

        $extension = pathinfo($name, PATHINFO_EXTENSION);
        if (in_array(strtolower($extension), self::STORAGE_EXTENSIONS, true)) {
            return $name;
        }

        $byMimeType = FileHelper::extensionForMimeType($this->getMimeType() ?? '');

        return str_replace('.', '_', $name) . '.' . (in_array($byMimeType, self::STORAGE_EXTENSIONS, true) ? $byMimeType : 'bin');
    }

    public function getSize(): int {
        return strlen($this->content);
    }
}
