<?php
/*
 * Created on   : Sun Oct 06 2024
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : Contact.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

namespace Lexoffice\Entities\Contacts;

use APIToolkit\Contracts\Interfaces\NamedEntityInterfaces\{ArchivableNamedEntityInterface, IdentifiableNamedEntityInterface, VersionableNamedEntityInterface};
use APIToolkit\Entities\Version;
use Lexoffice\Contracts\Abstracts\NamedEntity;
use Lexoffice\Contracts\Interfaces\OrganizationIdentifiableNamedEntityInterface;
use Lexoffice\Entities\Profile\OrganizationID;
use Lexoffice\Entities\XRechnung;
use Psr\Log\LoggerInterface;

class Contact extends NamedEntity implements ArchivableNamedEntityInterface, IdentifiableNamedEntityInterface, OrganizationIdentifiableNamedEntityInterface, VersionableNamedEntityInterface {
    protected ?ContactID $id = null;
    protected ?OrganizationID $organizationId = null;
    protected Version $version;
    protected Roles $roles;
    protected ?Company $company = null;
    protected ?Person $person = null;
    protected ?Addresses $addresses = null;
    protected ?XRechnung $xRechnung = null;
    protected ?EmailAddresses $emailAddresses = null;
    protected ?PhoneNumbers $phoneNumbers = null;
    protected ?string $note = null;
    protected ?bool $archived = null;

    /**
     * @param array<string, mixed>|object|null $data
     */
    public function __construct($data = null, ?LoggerInterface $logger = null) {
        parent::__construct($data, $logger);

        if (!isset($this->version)) {
            $this->version = new Version(0);
        }
    }

    public function getID(): ?ContactID {
        return $this->id ?? null;
    }

    public function isValid(): bool {
        return parent::isValid() && (isset($this->person) xor isset($this->company));
    }

    public function isArchived(): bool {
        return $this->archived ?? false;
    }

    public function getOrganizationID(): ?OrganizationID {
        return $this->organizationId ?? null;
    }

    public function getVersion(): ?Version {
        return $this->version ?? null;
    }

    public function getRoles(): Roles {
        return $this->roles;
    }

    public function getCompany(): ?Company {
        return $this->company ?? null;
    }

    public function getPerson(): ?Person {
        return $this->person ?? null;
    }

    public function getAddresses(): ?Addresses {
        return $this->addresses ?? null;
    }

    public function getXRechnung(): ?XRechnung {
        return $this->xRechnung ?? null;
    }

    public function getEmailAddresses(): ?EmailAddresses {
        return $this->emailAddresses ?? null;
    }

    public function getPhoneNumbers(): ?PhoneNumbers {
        return $this->phoneNumbers ?? null;
    }

    public function getNote(): ?string {
        return $this->note ?? null;
    }

    public function setRoles(Roles $roles): void {
        $this->roles = $roles;
    }

    public function setCompany(Company $company): void {
        $this->company = $company;
    }

    public function setPerson(Person $person): void {
        $this->person = $person;
    }

    public function setAddresses(Addresses $addresses): void {
        $this->addresses = $addresses;
    }

    public function setXRechnung(XRechnung $xRechnung): void {
        $this->xRechnung = $xRechnung;
    }

    public function setEmailAddresses(EmailAddresses $emailAddresses): void {
        $this->emailAddresses = $emailAddresses;
    }

    public function setPhoneNumbers(PhoneNumbers $phoneNumbers): void {
        $this->phoneNumbers = $phoneNumbers;
    }

    public function setNote(string $note): void {
        $this->note = $note;
    }
}
