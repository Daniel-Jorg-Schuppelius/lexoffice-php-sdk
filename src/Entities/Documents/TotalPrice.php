<?php
/*
 * Created on   : Sun Oct 06 2024
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : TotalPrice.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

namespace Lexoffice\Entities\Documents;

use APIToolkit\Traits\MoneyAccessorTrait;
use CommonToolkit\Enums\CurrencyCode;
use CommonToolkit\ValueObjects\Money;
use Lexoffice\Contracts\Abstracts\NamedEntity;
use Psr\Log\LoggerInterface;

class TotalPrice extends NamedEntity {
    use MoneyAccessorTrait;

    protected CurrencyCode $currency;
    protected ?float $totalNetAmount = null;
    protected ?float $totalGrossAmount = null;
    protected ?float $totalTaxAmount = null;
    protected ?float $totalDiscountAbsolute = null;
    protected ?float $totalDiscountPercentage = null;

    /**
     * @param array<string, mixed>|object|null $data
     */
    public function __construct($data = null, ?LoggerInterface $logger = null) {
        parent::__construct($data, $logger);
    }

    /**
     * Belegwährung; ohne eigenes Feld gilt wie im MoneyAccessorTrait der Euro.
     */
    public function getCurrency(): CurrencyCode {
        return $this->entityCurrency();
    }

    public function getTotalNetAmount(): ?Money {
        return $this->toMoney($this->totalNetAmount);
    }

    public function getTotalGrossAmount(): ?Money {
        return $this->toMoney($this->totalGrossAmount);
    }

    public function getTotalTaxAmount(): ?Money {
        return $this->toMoney($this->totalTaxAmount);
    }

    /**
     * Absoluter Rabattbetrag — Geld, daher Money. Der prozentuale Rabatt
     * darunter bleibt bewusst float.
     */
    public function getTotalDiscountAbsolute(): ?Money {
        return $this->toMoney($this->totalDiscountAbsolute);
    }

    public function getTotalDiscountPercentage(): ?float {
        return $this->totalDiscountPercentage;
    }

    public function setCurrency(CurrencyCode $currency): void {
        $this->currency = $currency;
    }
}
