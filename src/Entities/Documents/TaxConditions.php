<?php
/*
 * Created on   : Sun Oct 06 2024
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : TaxConditions.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

namespace Lexoffice\Entities\Documents;

use Lexoffice\Contracts\Abstracts\NamedEntity;
use Lexoffice\Enums\{TaxSubType, TaxType};
use Psr\Log\LoggerInterface;

class TaxConditions extends NamedEntity {
    protected ?TaxType $taxType = null;
    protected ?TaxSubType $taxSubType = null;
    protected ?string $taxTypeNote = null;

    /**
     * @param array<string, mixed>|object|null $data
     */
    public function __construct($data = null, ?LoggerInterface $logger = null) {
        parent::__construct($data, $logger);
    }

    public function getTaxType(): ?TaxType {
        return $this->taxType;
    }

    public function getTaxSubType(): ?TaxSubType {
        return $this->taxSubType;
    }

    public function getTaxTypeNote(): ?string {
        return $this->taxTypeNote;
    }

    public function setTaxType(TaxType $taxType): void {
        $this->taxType = $taxType;
    }

    /** null ergibt einen gewöhnlichen Beleg ohne Fernverkauf oder elektronische Leistung. */
    public function setTaxSubType(?TaxSubType $taxSubType): void {
        $this->taxSubType = $taxSubType;
        $this->forgetEnumValue('taxSubType');
    }

    public function setTaxTypeNote(?string $taxTypeNote): void {
        $this->taxTypeNote = $taxTypeNote;
    }

    /**
     * @return list<string>
     */
    protected function requiredEnums(): array {
        return ['taxType'];
    }
}
