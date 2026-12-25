<?php
/*
 * Created on   : Sun Oct 06 2024
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : EventSubscription.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

namespace Lexoffice\Entities\EventSubscriptions;

use APIToolkit\Contracts\Interfaces\NamedEntityInterfaces\{IdentifiableNamedEntityInterface, TimestampableNamedEntityInterface};
use DateTime;
use Lexoffice\Contracts\Abstracts\NamedEntity;
use Lexoffice\Contracts\Interfaces\OrganizationIdentifiableNamedEntityInterface;
use Lexoffice\Entities\Profile\OrganizationID;
use Lexoffice\Enums\EventType;
use Psr\Log\LoggerInterface;

class EventSubscription extends NamedEntity implements IdentifiableNamedEntityInterface, OrganizationIdentifiableNamedEntityInterface, TimestampableNamedEntityInterface {
    protected ?SubscriptionID $subscriptionId = null;
    protected ?OrganizationID $organizationId = null;
    protected ?DateTime $createdDate = null;
    /** Unbekannte (neue) Ereignisse werden null, statt die Liste scheitern zu lassen. */
    protected ?EventType $eventType = null;
    protected string $callbackUrl;

    /**
     * @param array<string, mixed>|object|null $data
     */
    public function __construct($data = null, ?LoggerInterface $logger = null) {
        parent::__construct($data, $logger);
    }

    public function getID(): ?SubscriptionID {
        return $this->subscriptionId ?? null;
    }

    public function getOrganizationID(): ?OrganizationID {
        return $this->organizationId ?? null;
    }

    public function getCreatedDate(): ?DateTime {
        return $this->createdDate;
    }

    public function getEventType(): ?EventType {
        return $this->eventType ?? null;
    }

    public function getCallbackUrl(): string {
        return $this->callbackUrl;
    }

    public function setEventType(EventType $eventType): void {
        $this->eventType = $eventType;
    }

    public function setCallbackUrl(string $callbackUrl): void {
        $this->callbackUrl = $callbackUrl;
    }

    /**
     * @return list<string>
     */
    protected function requiredEnums(): array {
        return ['eventType'];
    }
}
