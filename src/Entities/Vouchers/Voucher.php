<?php
/*
 * Created on   : Sun Oct 06 2024
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : Voucher.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

namespace Lexoffice\Entities\Vouchers;

use APIToolkit\Traits\MoneyAccessorTrait;
use CommonToolkit\ValueObjects\Money;
use DateTime;
use Lexoffice\Contracts\Interfaces\OrganizationIdentifiableNamedEntityInterface;
use Lexoffice\Entities\Files\FileIDs;
use Lexoffice\Entities\Profile\OrganizationID;
use Lexoffice\Enums\{TaxType, VoucherType};

class Voucher extends BaseVoucher implements OrganizationIdentifiableNamedEntityInterface {
    use MoneyAccessorTrait;

    protected ?OrganizationID $organizationId = null;
    protected ?VoucherType $type = null;
    protected ?DateTime $shippingDate = null;
    protected ?float $totalGrossAmount = null;
    protected ?float $totalTaxAmount = null;
    protected ?TaxType $taxType = null;
    protected ?bool $useCollectiveContact = null;
    protected ?string $remark = null;
    protected ?VoucherItems $voucherItems = null;
    protected ?FileIDs $files = null;
    protected ?int $version = null;

    public function getOrganizationID(): ?OrganizationID {
        return $this->organizationId ?? null;
    }

    public function getType(): ?VoucherType {
        return $this->type;
    }

    public function getShippingDate(): ?DateTime {
        return $this->shippingDate;
    }

    public function getTotalGrossAmount(): ?Money {
        return $this->toMoney($this->totalGrossAmount);
    }

    public function getTotalTaxAmount(): ?Money {
        return $this->toMoney($this->totalTaxAmount);
    }

    public function getTaxType(): ?TaxType {
        return $this->taxType;
    }

    public function getUseCollectiveContact(): ?bool {
        return $this->useCollectiveContact;
    }

    public function getRemark(): ?string {
        return $this->remark;
    }

    public function getVoucherItems(): ?VoucherItems {
        return $this->voucherItems;
    }

    public function getFiles(): ?FileIDs {
        return $this->files ?? null;
    }

    public function getVersion(): ?int {
        return $this->version;
    }

    public function setType(VoucherType $type): void {
        $this->type = $type;
    }

    public function setShippingDate(DateTime $shippingDate): void {
        $this->shippingDate = $shippingDate;
    }

    public function setTotalGrossAmount(float $totalGrossAmount): void {
        $this->totalGrossAmount = $totalGrossAmount;
    }

    public function setTotalTaxAmount(float $totalTaxAmount): void {
        $this->totalTaxAmount = $totalTaxAmount;
    }

    public function setTaxType(TaxType $taxType): void {
        $this->taxType = $taxType;
    }

    public function setUseCollectiveContact(bool $useCollectiveContact): void {
        $this->useCollectiveContact = $useCollectiveContact;
    }

    public function setRemark(string $remark): void {
        $this->remark = $remark;
    }

    public function setVoucherItems(VoucherItems $voucherItems): void {
        $this->voucherItems = $voucherItems;
    }

    public function setFiles(FileIDs $files): void {
        $this->files = $files;
    }

    /**
     * @return list<string>
     */
    protected function requiredEnums(): array {
        return ['type', 'taxType'];
    }
}
