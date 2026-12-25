<?php
/*
 * Created on   : Sun Oct 06 2024
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : Company.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

namespace Lexoffice\Entities\Contacts;

use Lexoffice\Contracts\Abstracts\NamedEntity;
use Psr\Log\LoggerInterface;

class Company extends NamedEntity {
    protected ?bool $allowTaxFreeInvoices = null;
    protected string $name;
    protected ?string $taxNumber = null;
    protected ?string $vatRegistrationId = null;
    protected ContactPersons $contactPersons;

    /**
     * @param array<string, mixed>|object|null $data
     */
    public function __construct($data = null, ?LoggerInterface $logger = null) {
        parent::__construct($data, $logger);
    }

    public function getAllowTaxFreeInvoices(): ?bool {
        return $this->allowTaxFreeInvoices ?? null;
    }

    public function getName(): string {
        return $this->name;
    }

    public function getTaxNumber(): ?string {
        return $this->taxNumber ?? null;
    }

    public function getVatRegistrationId(): ?string {
        return $this->vatRegistrationId ?? null;
    }

    public function getContactPersons(): ContactPersons {
        return $this->contactPersons;
    }

    public function setAllowTaxFreeInvoices(bool $allowTaxFreeInvoices): void {
        $this->allowTaxFreeInvoices = $allowTaxFreeInvoices;
    }

    public function setName(string $name): void {
        $this->name = $name;
    }

    public function setTaxNumber(string $taxNumber): void {
        $this->taxNumber = $taxNumber;
    }

    public function setVatRegistrationId(string $vatRegistrationId): void {
        $this->vatRegistrationId = $vatRegistrationId;
    }

    public function setContactPersons(ContactPersons $contactPersons): void {
        $this->contactPersons = $contactPersons;
    }
}
