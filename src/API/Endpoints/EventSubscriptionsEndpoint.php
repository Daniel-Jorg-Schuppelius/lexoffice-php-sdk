<?php
/*
 * Created on   : Sun Oct 06 2024
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : EventSubscriptionsEndpoint.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

namespace Lexoffice\API\Endpoints;

use APIToolkit\Contracts\Abstracts\API\EndpointAbstract;
use APIToolkit\Contracts\Interfaces\NamedEntityInterface;
use APIToolkit\Entities\ID;
use APIToolkit\Exceptions\NotAllowedException;
use InvalidArgumentException;
use Lexoffice\Contracts\Interfaces\API\{ClassicEndpointInterface, ListableEndpointInterface};
use Lexoffice\Entities\EventSubscriptions\{EventSubscription, EventSubscriptionResource, EventSubscriptions};

class EventSubscriptionsEndpoint extends EndpointAbstract implements ClassicEndpointInterface, ListableEndpointInterface {
    protected string $endpoint = 'event-subscriptions';

    public function create(NamedEntityInterface $data, ?ID $id = null): EventSubscriptionResource {
        self::logDebug('Creating event subscription', ['endpoint' => $this->endpoint]);

        return self::logInfoWithTimer(function () use ($data) {
            $response = $this->client->post($this->getEndpointUrl(), [
                'json' => $data->toArray(),
            ]);
            $body = $this->handleResponse($response, 201);

            return EventSubscriptionResource::fromJson($body);
        }, 'Event subscription created');
    }

    public function get(?ID $id = null): EventSubscription {
        if (is_null($id)) {
            self::logErrorAndThrow(InvalidArgumentException::class, 'ID is required for getting an event subscription');
        }

        self::logDebug('Fetching event subscription', ['id' => $id->toString()]);

        return self::logDebugWithTimer(
            fn () => EventSubscription::fromJson(parent::getContents([], [], "{$this->getEndpointUrl()}/" . self::pathSegment($id->toString()))),
            "Event subscription fetched (ID: {$id->toString()})"
        );
    }

    /**
     * Lexware bietet für Abonnements kein PUT an: zum Ändern das alte löschen und
     * ein neues anlegen.
     */
    public function update(ID $id, NamedEntityInterface $data): EventSubscriptionResource {
        self::logErrorAndThrow(NotAllowedException::class, 'Updating event subscriptions is not allowed, delete and create them instead', [], null, 405);
    }

    public function delete(ID $id): bool {
        self::logDebug('Deleting event subscription', ['id' => $id->toString()]);

        return self::logInfoWithTimer(function () use ($id) {
            $response = $this->client->delete("{$this->getEndpointUrl()}/" . self::pathSegment($id->toString()));
            $this->handleResponse($response, 204);

            return true;
        }, "Event subscription deleted (ID: {$id->toString()})");
    }

    public function list(array $options = []): EventSubscriptions {
        self::logDebug('Listing event subscriptions');

        return self::logDebugWithTimer(
            fn () => EventSubscriptions::fromJson(parent::getContents([], $options)),
            'Event subscriptions list fetched'
        );
    }
}
