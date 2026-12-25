<?php
/*
 * Created on   : Sun Oct 06 2024
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : Price.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

namespace Lexoffice\Entities\Articles;

use CommonToolkit\ValueObjects\Money;
use Lexoffice\Contracts\Abstracts\NamedEntity;
use Lexoffice\Contracts\Traits\UnitPriceMoneyTrait;
use Lexoffice\Enums\LeadingPrice;
use Psr\Log\LoggerInterface;

class Price extends NamedEntity {
    use UnitPriceMoneyTrait;

    protected ?float $netPrice = null;
    protected ?float $grossPrice = null;
    protected ?LeadingPrice $leadingPrice = null;
    /** Pflichtfeld laut API, ohne Vorgabe: ein fehlender Satz ginge sonst als 0 % hinaus. */
    protected float $taxRate;

    /**
     * @param array<string, mixed>|object|null $data
     */
    public function __construct($data = null, ?LoggerInterface $logger = null) {
        parent::__construct($data, $logger);
    }

    public function getNetPrice(): ?Money {
        return $this->unitPrice($this->exactUnitPrice($this->netPrice));
    }

    public function getGrossPrice(): ?Money {
        return $this->unitPrice($this->exactUnitPrice($this->grossPrice));
    }

    public function getLeadingPrice(): ?LeadingPrice {
        return $this->leadingPrice;
    }

    public function getTaxRate(): ?float {
        return $this->taxRate ?? null;
    }

    public function setNetPrice(?float $netPrice): void {
        $this->netPrice = $netPrice;
    }

    public function setGrossPrice(?float $grossPrice): void {
        $this->grossPrice = $grossPrice;
    }

    public function setLeadingPrice(LeadingPrice $leadingPrice): void {
        $this->leadingPrice = $leadingPrice;
    }

    public function setTaxRate(float $taxRate): void {
        $this->taxRate = $taxRate;
    }

    public function isValid(): bool {
        if (!isset($this->taxRate) || $this->getEnumValue('leadingPrice') === null) {
            return false;
        }

        return match ($this->leadingPrice) {
            LeadingPrice::GROSS => $this->grossPrice !== null,
            LeadingPrice::NET => $this->netPrice !== null,
            null => $this->netPrice !== null || $this->grossPrice !== null,
        };
    }

    /**
     * @return list<string>
     */
    protected function requiredEnums(): array {
        return ['leadingPrice'];
    }
}
