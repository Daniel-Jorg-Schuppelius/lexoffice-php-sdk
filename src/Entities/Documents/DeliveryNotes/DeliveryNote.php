<?php
/*
 * Created on   : Sun Oct 06 2024
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : DeliveryNote.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

namespace Lexoffice\Entities\Documents\DeliveryNotes;

use Lexoffice\Contracts\Abstracts\NamedDocument;
use Lexoffice\Entities\Documents\{ShippingConditions};
use Psr\Log\LoggerInterface;

class DeliveryNote extends NamedDocument {
    protected DeliveryNoteExtendedLineItems $lineItems;
    /** Ohne Angabe bleibt das Feld leer; das SDK erfindet kein Lieferdatum. */
    protected ?ShippingConditions $shippingConditions = null;
    protected ?string $deliveryTerms = null;

    /**
     * @param array<string, mixed>|object|null $data
     */
    public function __construct($data = null, ?LoggerInterface $logger = null) {
        parent::__construct($data, $logger);
    }

    public function getLineItems(): DeliveryNoteExtendedLineItems {
        return $this->lineItems;
    }

    public function getShippingConditions(): ?ShippingConditions {
        return $this->shippingConditions ?? null;
    }

    public function getDeliveryTerms(): ?string {
        return $this->deliveryTerms ?? null;
    }

    public function setLineItems(DeliveryNoteExtendedLineItems $lineItems): void {
        $this->lineItems = $lineItems;
    }

    public function setShippingConditions(ShippingConditions $shippingConditions): void {
        $this->shippingConditions = $shippingConditions;
    }

    public function setDeliveryTerms(string $deliveryTerms): void {
        $this->deliveryTerms = $deliveryTerms;
    }
}
