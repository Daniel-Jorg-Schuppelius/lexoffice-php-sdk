<?php
/*
 * Created on   : Fri Dec 25 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : UnitPriceMoneyTrait.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

namespace Lexoffice\Contracts\Traits;

use APIToolkit\Traits\MoneyAccessorTrait;
use CommonToolkit\ValueObjects\Money;

/**
 * Einzelpreise: Lexware führt sie mit bis zu vier Nachkommastellen, Summen
 * dagegen in der Währungsskala ({@see MoneyAccessorTrait}).
 */
trait UnitPriceMoneyTrait {
    use MoneyAccessorTrait;

    /** Preis mit vier Nachkommastellen, zum Weiterrechnen. */
    protected function exactUnitPrice(?float $amount): ?Money {
        return $amount === null ? null : Money::ofFloat($amount, $this->entityCurrency(), 4);
    }

    /** Ausgabe: in der Währungsskala, solange dabei keine Stelle verloren geht. */
    protected function unitPrice(?Money $exact): ?Money {
        if ($exact === null) {
            return null;
        }

        $rounded = $exact->withScale(Money::zero($exact->getCurrency())->getScale());

        return $rounded->equals($exact) ? $rounded : $exact;
    }
}
