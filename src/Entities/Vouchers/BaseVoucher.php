<?php
/*
 * Created on   : Sun Oct 06 2024
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : BaseVoucher.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

namespace Lexoffice\Entities\Vouchers;

use APIToolkit\Contracts\Interfaces\NamedEntityInterfaces\IdentifiableNamedEntityInterface;
use DateTime;
use Lexoffice\Contracts\Abstracts\NamedEntity;
use Lexoffice\Contracts\Interfaces\ExtendedTimestampableNamedEntityInterface;
use Lexoffice\Entities\Contacts\ContactID as ContactsContactID;
use Lexoffice\Enums\VoucherStatus;
use Psr\Log\LoggerInterface;

class BaseVoucher extends NamedEntity implements ExtendedTimestampableNamedEntityInterface, IdentifiableNamedEntityInterface {
    protected ?VoucherID $id = null;
    protected ?VoucherStatus $voucherStatus = null;
    protected ?string $voucherNumber = null;
    protected ?DateTime $voucherDate = null;
    protected ?DateTime $dueDate = null;
    protected ?string $contactName = null;
    protected ?ContactID $contactId = null;
    protected ?DateTime $createdDate = null;
    protected ?DateTime $updatedDate = null;

    /**
     * @param array<string, mixed>|object|null $data
     */
    public function __construct($data = null, ?LoggerInterface $logger = null) {
        parent::__construct($data, $logger);
    }

    public function getID(): ?VoucherID {
        return $this->id ?? null;
    }

    public function getCreatedDate(): ?DateTime {
        return $this->createdDate;
    }

    public function getUpdatedDate(): ?DateTime {
        return $this->updatedDate;
    }

    public function getVoucherStatus(): ?VoucherStatus {
        return $this->voucherStatus;
    }

    public function getVoucherNumber(): ?string {
        return $this->voucherNumber;
    }

    public function getVoucherDate(): ?DateTime {
        return $this->voucherDate;
    }

    public function getDueDate(): ?DateTime {
        return $this->dueDate;
    }

    public function getContactName(): ?string {
        return $this->contactName;
    }

    public function getContactId(): ?ContactID {
        return $this->contactId;
    }

    public function setVoucherStatus(VoucherStatus $voucherStatus): void {
        $this->voucherStatus = $voucherStatus;
    }

    public function setVoucherNumber(string $voucherNumber): void {
        $this->voucherNumber = $voucherNumber;
    }

    public function setVoucherDate(DateTime $voucherDate): void {
        $this->voucherDate = $voucherDate;
    }

    public function setDueDate(DateTime $dueDate): void {
        $this->dueDate = $dueDate;
    }

    public function setContactName(string $contactName): void {
        $this->contactName = $contactName;
    }

    public function setContactId(ContactsContactID $contactId): void {
        $this->contactId = $contactId instanceof ContactID ? $contactId : new ContactID($contactId->toString());
    }
}
