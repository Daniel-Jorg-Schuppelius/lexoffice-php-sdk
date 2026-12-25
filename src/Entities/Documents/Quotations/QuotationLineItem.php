<?php
/*
 * Created on   : Sun Oct 06 2024
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : QuotationLineItem.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

namespace Lexoffice\Entities\Documents\Quotations;

use Lexoffice\Entities\Documents\ExtendedLineItem;
use Psr\Log\LoggerInterface;

class QuotationLineItem extends ExtendedLineItem {
    /** Unterpositionen liefert Lexware nur auf der obersten Ebene. */
    protected ?QuotationLineItems $subItems = null;
    protected ?bool $alternative = null;
    protected ?bool $optional = null;

    /**
     * @param array<string, mixed>|object|null $data
     */
    public function __construct($data = null, ?LoggerInterface $logger = null) {
        parent::__construct($data, $logger);
    }

    public function isAlternative(): bool {
        return $this->alternative ?? false;
    }

    public function isOptional(): bool {
        return $this->optional ?? false;
    }

    public function getSubItems(): QuotationLineItems {
        return $this->subItems ?? new QuotationLineItems;
    }

    public function setSubItems(QuotationLineItems $subItems): void {
        $this->subItems = $subItems;
    }

    public function setAlternative(bool $alternative): void {
        $this->alternative = $alternative;
    }

    public function setOptional(bool $optional): void {
        $this->optional = $optional;
    }
}
