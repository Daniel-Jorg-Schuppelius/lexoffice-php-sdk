<?php
/*
 * Created on   : Sun Oct 06 2024
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : Invoice.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

namespace Lexoffice\Entities\Documents\Invoices;

use APIToolkit\Traits\MoneyAccessorTrait;
use CommonToolkit\ValueObjects\Money;
use DateTime;
use Lexoffice\Contracts\Abstracts\NamedDocument;
use Lexoffice\Entities\Documents\{ExtendedLineItems, PaymentConditions, ShippingConditions, TotalPrice};
use Lexoffice\Entities\XRechnung;
use Psr\Log\LoggerInterface;

class Invoice extends NamedDocument {
    use MoneyAccessorTrait;

    protected ?DateTime $dueDate = null;
    protected ?XRechnung $xRechnung = null;
    protected ExtendedLineItems $lineItems;
    protected ?PaymentConditions $paymentConditions = null;
    protected ShippingConditions $shippingConditions;
    protected ?float $claimedGrossAmount = null;
    protected ?bool $closingInvoice = null;
    protected ?DownPaymentDeductions $downPaymentDeductions = null;
    protected ?RecurringTemplateID $recurringTemplateId = null;

    /**
     * @param array<string, mixed>|object|null $data
     */
    public function __construct($data = null, ?LoggerInterface $logger = null) {
        parent::__construct($data, $logger);
    }

    public function isValid(): bool {
        return isset($this->voucherDate)
            && (isset($this->address) && $this->address->isValid())
            && (isset($this->totalPrice) && $this->totalPrice->isValid())
            && (isset($this->taxConditions) && $this->taxConditions->isValid())
            && (isset($this->shippingConditions) && $this->shippingConditions->isValid())
            && (isset($this->lineItems) && $this->lineItems->isValid());
    }

    public function getDueDate(): ?DateTime {
        return $this->dueDate ?? null;
    }

    public function getXRechnung(): ?XRechnung {
        return $this->xRechnung ?? null;
    }

    public function getLineItems(): ExtendedLineItems {
        return $this->lineItems;
    }

    public function getPaymentConditions(): ?PaymentConditions {
        return $this->paymentConditions ?? null;
    }

    public function getShippingConditions(): ShippingConditions {
        return $this->shippingConditions;
    }

    /**
     * Geltend gemachter Bruttobetrag (Abschlagsrechnungen).
     *
     * Die Währung kommt aus totalPrice — Invoice führt kein eigenes Feld;
     * fehlt der Gesamtpreis, greift der Euro-Fallback des Traits.
     */
    public function getClaimedGrossAmount(): ?Money {
        return $this->toMoney(
            $this->claimedGrossAmount ?? null,
            isset($this->totalPrice) ? $this->totalPrice->getCurrency() : null
        );
    }

    public function getClosingInvoice(): ?bool {
        return $this->closingInvoice ?? false;
    }

    public function getDownPaymentDeductions(): ?DownPaymentDeductions {
        return $this->downPaymentDeductions ?? null;
    }

    public function getRecurringTemplateId(): ?RecurringTemplateID {
        return $this->recurringTemplateId ?? null;
    }

    public function setLineItems(ExtendedLineItems $lineItems): void {
        $this->lineItems = $lineItems;
    }

    public function setPaymentConditions(PaymentConditions $paymentConditions): void {
        $this->paymentConditions = $paymentConditions;
    }

    public function setShippingConditions(ShippingConditions $shippingConditions): void {
        $this->shippingConditions = $shippingConditions;
    }

    public function setRecurringTemplateId(RecurringTemplateID $recurringTemplateId): void {
        $this->recurringTemplateId = $recurringTemplateId;
    }
}
