<?php
/*
 * Created on   : Sun Oct 06 2024
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : LineItem.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

namespace Lexoffice\Entities\Documents;

use APIToolkit\Entities\ID;
use Lexoffice\Contracts\Abstracts\NamedEntity;
use Lexoffice\Enums\ItemType;
use Psr\Log\LoggerInterface;

class LineItem extends NamedEntity {
    protected ?ID $id = null;
    /** null auch bei einer Art, die das SDK noch nicht kennt; Text: {@see getEnumValue()}. */
    public ?ItemType $type = null;
    public string $name;
    public ?string $description = null;
    public ?float $quantity = null;
    public ?string $unitName = null;
    public ?UnitPrice $unitPrice = null;
    protected ?float $lineItemAmount = null;
    protected ?int $lineItemTemplateVersion = null;

    /**
     * @param array<string, mixed>|object|null $data
     */
    public function __construct($data = null, ?LoggerInterface $logger = null) {
        parent::__construct($data, $logger);
    }

    public function isValid(): bool {
        if ($this->type === ItemType::TEXT) {
            return isset($this->name);
        } elseif ($this->type === ItemType::CUSTOM) {
            return isset($this->name)
                && isset($this->quantity)
                && isset($this->unitName)
                && (isset($this->unitPrice) && $this->unitPrice->isValid());
        }

        return isset($this->id)
            && $this->getEnumValue('type') !== null
            && isset($this->name)
            && isset($this->quantity)
            && isset($this->unitName)
            && (isset($this->unitPrice) && $this->unitPrice->isValid());
    }

    /**
     * @return list<string>
     */
    protected function requiredEnums(): array {
        return ['type'];
    }
}
