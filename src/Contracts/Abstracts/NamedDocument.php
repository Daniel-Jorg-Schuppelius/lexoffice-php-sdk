<?php
/*
 * Created on   : Sun Oct 06 2024
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : NamedDocument.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

namespace Lexoffice\Contracts\Abstracts;

use APIToolkit\Contracts\Interfaces\NamedEntityInterfaces\{ArchivableNamedEntityInterface, IdentifiableNamedEntityInterface, VersionableNamedEntityInterface};
use APIToolkit\Entities\{ID, Version};
use DateTime;
use Lexoffice\Contracts\Interfaces\{ExtendedTimestampableNamedEntityInterface, OrganizationIdentifiableNamedEntityInterface};
use Lexoffice\Entities\Documents\{Address, DocumentFile, PrintLayoutID, RelatedVouchers, TaxAmounts, TaxConditions, TotalPrice};
use Lexoffice\Entities\Profile\OrganizationID;
use Lexoffice\Enums\{ElectronicDocumentProfile, Language, VoucherStatus};
use Psr\Log\LoggerInterface;

abstract class NamedDocument extends NamedEntity implements ArchivableNamedEntityInterface, ExtendedTimestampableNamedEntityInterface, IdentifiableNamedEntityInterface, OrganizationIdentifiableNamedEntityInterface, VersionableNamedEntityInterface {
    protected ?ID $id = null;
    protected ?OrganizationID $organizationId = null;
    protected ?DateTime $createdDate = null;
    protected ?DateTime $updatedDate = null;
    protected ?Version $version = null;
    protected ?Language $language = null;
    protected ?bool $archived = null;
    protected ?VoucherStatus $voucherStatus = null;
    protected ?string $voucherNumber = null;
    protected DateTime $voucherDate;
    protected Address $address;
    /** Nur lesbar; ein unbekannter Wert wird null statt den Beleg scheitern zu lassen. */
    protected ?ElectronicDocumentProfile $electronicDocumentProfile = null;
    protected ?TotalPrice $totalPrice = null;
    protected ?TaxAmounts $taxAmounts = null;
    protected TaxConditions $taxConditions;
    protected ?RelatedVouchers $relatedVouchers = null;
    protected ?PrintLayoutID $printLayoutId = null;
    protected ?string $title = null;
    protected ?string $introduction = null;
    protected ?string $remark = null;
    protected ?DocumentFile $files = null;

    /**
     * @param array<string, mixed>|object|null $data
     */
    public function __construct($data = null, ?LoggerInterface $logger = null) {
        parent::__construct($data, $logger);
    }

    public function isArchived(): bool {
        return $this->archived ?? false;
    }

    public function getID(): ?ID {
        return $this->id ?? null;
    }

    public function getOrganizationID(): ?OrganizationID {
        return $this->organizationId ?? null;
    }

    public function getCreatedDate(): ?DateTime {
        return $this->createdDate ?? null;
    }

    public function getUpdatedDate(): ?DateTime {
        return $this->updatedDate ?? null;
    }

    public function getVersion(): ?Version {
        return $this->version ?? null;
    }

    public function getLanguage(): ?Language {
        return $this->language ?? null;
    }

    public function getVoucherStatus(): ?VoucherStatus {
        return $this->voucherStatus ?? null;
    }

    public function getVoucherNumber(): ?string {
        return $this->voucherNumber ?? null;
    }

    public function getVoucherDate(): DateTime {
        return $this->voucherDate;
    }

    public function getAddress(): Address {
        return $this->address;
    }

    public function getElectronicDocumentProfile(): ?ElectronicDocumentProfile {
        return $this->electronicDocumentProfile ?? null;
    }

    public function getTotalPrice(): ?TotalPrice {
        return $this->totalPrice ?? null;
    }

    public function getTaxAmounts(): ?TaxAmounts {
        return $this->taxAmounts ?? null;
    }

    public function getTaxConditions(): TaxConditions {
        return $this->taxConditions;
    }

    public function getRelatedVouchers(): ?RelatedVouchers {
        return $this->relatedVouchers ?? null;
    }

    public function getPrintLayoutId(): ?PrintLayoutID {
        return $this->printLayoutId ?? null;
    }

    public function getTitle(): ?string {
        return $this->title ?? null;
    }

    public function getIntroduction(): ?string {
        return $this->introduction ?? null;
    }

    public function getRemark(): ?string {
        return $this->remark ?? null;
    }

    public function getFiles(): ?DocumentFile {
        return $this->files ?? null;
    }

    public function setLanguage(Language $language): void {
        $this->language = $language;
    }

    public function setVoucherDate(DateTime $voucherDate): void {
        $this->voucherDate = $voucherDate;
    }

    public function setAddress(Address $address): void {
        $this->address = $address;
    }

    public function setTotalPrice(TotalPrice $totalPrice): void {
        $this->totalPrice = $totalPrice;
    }

    public function setTaxConditions(TaxConditions $taxConditions): void {
        $this->taxConditions = $taxConditions;
    }

    public function setPrintLayoutId(PrintLayoutID $printLayoutId): void {
        $this->printLayoutId = $printLayoutId;
    }

    public function setTitle(string $title): void {
        $this->title = $title;
    }

    public function setIntroduction(string $introduction): void {
        $this->introduction = $introduction;
    }

    public function setRemark(string $remark): void {
        $this->remark = $remark;
    }
}
