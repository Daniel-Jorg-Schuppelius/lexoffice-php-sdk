<?php
/*
 * Created on   : Sun Oct 06 2024
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : NamedPage.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

namespace Lexoffice\Contracts\Abstracts;

use APIToolkit\Contracts\Interfaces\NamedValuesInterface;
use Lexoffice\Entities\Collations;
use Psr\Log\LoggerInterface;

abstract class NamedPage extends NamedEntity {
    protected NamedValuesInterface $content;
    protected bool $first;
    protected bool $last;
    protected int $totalPages;
    protected int $totalElements;
    protected int $size;
    protected int $number;
    protected int $numberOfElements;
    /** Fehlt in der Antwort der Belegsuche (`vouchers`). */
    protected ?Collations $sort = null;

    /**
     * @param array<string, mixed>|object|null $data
     */
    public function __construct($data = null, ?LoggerInterface $logger = null) {
        parent::__construct($data, $logger);
    }

    public function isFirst(): bool {
        return $this->first;
    }

    public function isLast(): bool {
        return $this->last;
    }

    public function getTotalPages(): int {
        return $this->totalPages;
    }

    public function getTotalElements(): int {
        return $this->totalElements;
    }

    public function getSize(): int {
        return $this->size;
    }

    public function getNumber(): int {
        return $this->number;
    }

    public function getNumberOfElements(): int {
        return $this->numberOfElements;
    }

    /**
     * Folgt laut Seitenangaben noch eine Seite? Fehlen sie, gilt eine volle Seite
     * als Hinweis auf eine weitere.
     *
     * @param int $page nullbasierte Nummer der angeforderten Seite
     * @param int $pageSize angeforderte Seitengröße; Lexware darf weniger liefern
     */
    public function hasNextPage(int $page, int $pageSize): bool {
        return match (true) {
            isset($this->totalPages) => $page + 1 < $this->totalPages,
            isset($this->last) => !$this->last,
            default => count($this->getValues()) >= $pageSize,
        };
    }

    public function getSort(): Collations {
        return $this->sort ?? new Collations;
    }

    public function getContent(): NamedValuesInterface {
        return $this->content;
    }

    /**
     * @return array<int, \APIToolkit\Contracts\Interfaces\NamedEntityInterface>
     */
    public function getValues(): array {
        return $this->content->getValues();
    }
}
