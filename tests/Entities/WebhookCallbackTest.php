<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : WebhookCallbackTest.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

namespace Tests\Entities;

use Lexoffice\Entities\EventSubscriptions\WebhookCallback;
use Lexoffice\Enums\EventType;
use PHPUnit\Framework\TestCase;

class WebhookCallbackTest extends TestCase {
    public function test_reads_documented_callback(): void {
        $callback = WebhookCallback::fromJson('{"organizationId":"5b46f90f-2783-489a-9019-1111ff968645","eventType":"contact.created","resourceId":"9bb7c7c5-c7f9-41c1-abf9-82023f08bc43","eventDate":"2018-07-03T17:11:21.348+02:00"}');

        $this->assertSame('5b46f90f-2783-489a-9019-1111ff968645', $callback->getOrganizationID()?->toString());
        $this->assertSame(EventType::CONTACT_CREATED, $callback->getEventType());
        $this->assertSame('contact.created', $callback->getEventTypeName());
        $this->assertSame('9bb7c7c5-c7f9-41c1-abf9-82023f08bc43', $callback->getResourceId()?->toString());
        $this->assertSame('2018-07-03T17:11:21.348+02:00', $callback->getEventDate()?->format(DATE_RFC3339_EXTENDED));
    }

    public function test_unknown_event_type_stays_readable(): void {
        $callback = new WebhookCallback([
            'organizationId' => '5b46f90f-2783-489a-9019-1111ff968645',
            'eventType' => 'service-record.created',
            'resourceId' => '9bb7c7c5-c7f9-41c1-abf9-82023f08bc43',
        ]);

        $this->assertNull($callback->getEventType());
        $this->assertSame('service-record.created', $callback->getEventTypeName());
        $this->assertNull($callback->getEventDate());
    }
}
