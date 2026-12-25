<?php
/*
 * Created on   : Sun Oct 06 2024
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : ShippingConditions.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

namespace Lexoffice\Entities\Documents;

use DateTime;
use Lexoffice\Contracts\Abstracts\NamedEntity;
use Lexoffice\Enums\ShippingType;
use Psr\Log\LoggerInterface;

class ShippingConditions extends NamedEntity {
    /** Entfällt laut API beim Versandtyp `none`. */
    protected ?DateTime $shippingDate = null;
    protected ?DateTime $shippingEndDate = null;
    protected ?ShippingType $shippingType = null;

    /**
     * @param array<string, mixed>|object|null $data
     */
    public function __construct($data = null, ?LoggerInterface $logger = null) {
        parent::__construct($data, $logger);
    }

    public function isValid(): bool {
        if ($this->shippingType === ShippingType::DELIVERYPERIOD || $this->shippingType === ShippingType::SERVICEPERIOD) {
            return isset($this->shippingDate)
                && isset($this->shippingEndDate);
        } elseif ($this->shippingType === ShippingType::DELIVERY || $this->shippingType === ShippingType::SERVICE) {
            return isset($this->shippingDate);
        }

        return $this->getEnumValue('shippingType') !== null;
    }

    public function getShippingDate(): ?DateTime {
        return $this->shippingDate;
    }

    public function getShippingEndDate(): ?DateTime {
        return $this->shippingEndDate;
    }

    public function getShippingType(): ?ShippingType {
        return $this->shippingType;
    }

    public function setShippingDate(DateTime $shippingDate): void {
        $this->shippingDate = $shippingDate;
    }

    public function setShippingEndDate(DateTime $shippingEndDate): void {
        $this->shippingEndDate = $shippingEndDate;
    }

    public function setShippingType(ShippingType $shippingType): void {
        $this->shippingType = $shippingType;
    }

    /**
     * @return list<string>
     */
    protected function requiredEnums(): array {
        return ['shippingType'];
    }
}
