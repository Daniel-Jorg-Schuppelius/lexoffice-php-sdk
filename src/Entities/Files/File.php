<?php
/*
 * Created on   : Sun Oct 06 2024
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : File.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

namespace Lexoffice\Entities\Files;

use APIToolkit\Contracts\Interfaces\NamedEntityInterfaces\IdentifiableNamedEntityInterface;
use CommonToolkit\Helper\FileSystem\File as FileHelper;
use Lexoffice\Contracts\Abstracts\NamedEntity;
use Psr\Log\LoggerInterface;

class File extends NamedEntity implements IdentifiableNamedEntityInterface {
    /** Laut API: pdf, jpg, png und E-Rechnungs-XML, höchstens 5 MB. */
    public const ALLOWED_EXTENSIONS = ['pdf', 'jpg', 'png', 'xml'];

    /** „5 MB“ laut API; ob dort 10^6 oder 2^20 zählt, ist nicht belegt, hier gilt die weitere Lesart. */
    public const MAX_UPLOAD_SIZE = 5 * 1024 * 1024;

    private const ALLOWED_MIME_TYPES = ['application/pdf', 'image/jpeg', 'image/png', 'application/xml', 'text/xml'];

    protected ?FileID $id = null;
    protected ?string $filePath = null;
    protected ?string $fileName = null;

    /**
     * @param array<string, mixed>|object|null $data
     */
    public function __construct($data = null, ?LoggerInterface $logger = null) {
        parent::__construct($data, $logger);
    }

    public function getID(): ?FileID {
        return $this->id ?? null;
    }

    public function getFilePath(): ?string {
        return $this->filePath;
    }

    /** Name im Upload; ohne Angabe der Name der lokalen Datei. */
    public function getFileName(): string {
        return $this->fileName ?? basename((string) ($this->filePath ?? ''));
    }

    public function getFileSize(): int {
        if (!isset($this->filePath) || !is_file($this->filePath)) {
            return 0;
        }
        $size = filesize($this->filePath);

        return $size === false ? 0 : $size;
    }

    /**
     * Lokale Datei: vorhanden, höchstens {@see MAX_UPLOAD_SIZE} groß und von
     * einem erlaubten Typ. Ohne lokale Datei zählt die ID in Lexware.
     */
    public function isValid(): bool {
        if ($this->filePath === null) {
            return isset($this->id);
        }

        return is_file($this->filePath)
            && $this->getFileSize() <= self::MAX_UPLOAD_SIZE
            && $this->hasAllowedType();
    }

    /** Endung des Upload-Namens; passt sie nicht, entscheidet der Inhalt. */
    public function hasAllowedType(): bool {
        if (in_array(strtolower(pathinfo($this->getFileName(), PATHINFO_EXTENSION)), self::ALLOWED_EXTENSIONS, true)) {
            return true;
        }
        if ($this->filePath === null || !is_file($this->filePath) || !is_readable($this->filePath)) {
            return false;
        }

        $head = (string) FileHelper::readPartial($this->filePath, 8192);

        return $head !== '' && in_array(FileHelper::mimeTypeFromContent($head), self::ALLOWED_MIME_TYPES, true);
    }
}
