<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : WebhookCallback.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

namespace Lexoffice\Entities\EventSubscriptions;

use DateTime;
use Lexoffice\Contracts\Abstracts\NamedEntity;
use Lexoffice\Contracts\Interfaces\OrganizationIdentifiableNamedEntityInterface;
use Lexoffice\Entities\Profile\OrganizationID;
use Lexoffice\Enums\EventType;
use Psr\Log\LoggerInterface;

/**
 * Body eines eingehenden Webhooks. Vor dem Lesen die Signatur mit
 * {@see \Lexoffice\API\WebhookSignature::verify()} gegen den rohen Body prüfen.
 */
class WebhookCallback extends NamedEntity implements OrganizationIdentifiableNamedEntityInterface {
    protected ?OrganizationID $organizationId = null;
    /** Als Text gehalten: ein neuer Ereignistyp soll lesbar bleiben, auch wenn das Enum ihn nicht kennt. */
    protected ?string $eventType = null;
    protected ?ResourceID $resourceId = null;
    protected ?DateTime $eventDate = null;

    /**
     * @param array<string, mixed>|object|null $data
     */
    public function __construct($data = null, ?LoggerInterface $logger = null) {
        parent::__construct($data, $logger);
    }

    public function getOrganizationID(): ?OrganizationID {
        return $this->organizationId ?? null;
    }

    /** null bei einem Ereignistyp, den das SDK noch nicht kennt; der Text steht in {@see getEventTypeName()}. */
    public function getEventType(): ?EventType {
        return EventType::tryFrom($this->getEventTypeName() ?? '');
    }

    public function getEventTypeName(): ?string {
        return $this->eventType ?? null;
    }

    public function getResourceId(): ?ResourceID {
        return $this->resourceId ?? null;
    }

    public function getEventDate(): ?DateTime {
        return $this->eventDate ?? null;
    }

    /**
     * Alle Felder dürfen fehlen; eine vorhandene ID muss aber eine sein, bevor
     * sie in einen API-Aufruf geht.
     *
     * @return array<string, string>
     */
    public function getValidationErrors(): array {
        $errors = parent::getValidationErrors();
        foreach (['organizationId' => $this->organizationId, 'resourceId' => $this->resourceId] as $name => $id) {
            if ($id !== null && !$id->isValid()) {
                $errors[$name] = "Property '{$name}' is invalid";
            }
        }

        return $errors;
    }
}
