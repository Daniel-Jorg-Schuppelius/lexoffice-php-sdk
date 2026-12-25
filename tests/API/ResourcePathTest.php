<?php
/*
 * Created on   : Fri Dec 25 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : ResourcePathTest.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

namespace Tests\API;

use APIToolkit\Entities\ID;
use Closure;
use GuzzleHttp\Psr7\Response;
use InvalidArgumentException;
use Lexoffice\API\Client;
use Lexoffice\API\Endpoints\{ArticlesEndpoint, ContactsEndpoint, EventSubscriptionsEndpoint, FilesEndpoint, PaymentsEndpoint, VouchersEndpoint};
use Lexoffice\API\Endpoints\Documents\{CreditNotesEndpoint, DeliveryNotesEndpoint, DownPaymentInvoicesEndpoint, DunningsEndpoint, InvoicesEndpoint, OrderConfirmationsEndpoint, QuotationsEndpoint, RecurringTemplatesEndpoint};
use Lexoffice\Entities\Articles\Article;
use Lexoffice\Entities\Contacts\Contact;
use Lexoffice\Entities\Documents\DeliveryNotes\DeliveryNote;
use Lexoffice\Entities\EventSubscriptions\WebhookCallback;
use Lexoffice\Entities\Files\File;
use Lexoffice\Entities\Vouchers\{Voucher, VoucherID};
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Contracts\TransportTestCase;
use Throwable;

/**
 * lexoffice-03: eine ID ist genau ein Pfadsegment bzw. ein Query-Wert. Vorher
 * führte `../profile?x=1` auf eine andere Ressource.
 */
class ResourcePathTest extends TransportTestCase {
    private const FOREIGN_ID = '../profile?x=1';
    private const ENCODED_ID = '..%2Fprofile%3Fx%3D1';

    /**
     * Jeder Aufruf, der eine ID in den Pfad setzt.
     *
     * @return array<string, array{Closure(Client, ID): mixed, string}>
     */
    public static function requestsWithId(): array {
        $documents = [
            'invoices' => InvoicesEndpoint::class,
            'credit-notes' => CreditNotesEndpoint::class,
            'delivery-notes' => DeliveryNotesEndpoint::class,
            'dunnings' => DunningsEndpoint::class,
            'order-confirmations' => OrderConfirmationsEndpoint::class,
            'quotations' => QuotationsEndpoint::class,
        ];
        $requests = [
            'articles get' => [static fn (Client $client, ID $id): mixed => (new ArticlesEndpoint($client))->get($id), 'GET articles/{id}'],
            'articles update' => [static fn (Client $client, ID $id): mixed => (new ArticlesEndpoint($client))->update($id, new Article([])), 'PUT articles/{id}'],
            'articles delete' => [static fn (Client $client, ID $id): mixed => (new ArticlesEndpoint($client))->delete($id), 'DELETE articles/{id}'],
            'contacts get' => [static fn (Client $client, ID $id): mixed => (new ContactsEndpoint($client))->get($id), 'GET contacts/{id}'],
            'contacts update' => [static fn (Client $client, ID $id): mixed => (new ContactsEndpoint($client))->update($id, new Contact([])), 'PUT contacts/{id}'],
            'event-subscriptions get' => [static fn (Client $client, ID $id): mixed => (new EventSubscriptionsEndpoint($client))->get($id), 'GET event-subscriptions/{id}'],
            'event-subscriptions delete' => [static fn (Client $client, ID $id): mixed => (new EventSubscriptionsEndpoint($client))->delete($id), 'DELETE event-subscriptions/{id}'],
            'files downloadContent' => [static fn (Client $client, ID $id): mixed => (new FilesEndpoint($client))->downloadContent($id), 'GET files/{id}'],
            'payments get' => [static fn (Client $client, ID $id): mixed => (new PaymentsEndpoint($client))->get($id), 'GET payments/{id}'],
            'vouchers get' => [static fn (Client $client, ID $id): mixed => (new VouchersEndpoint($client))->get($id), 'GET vouchers/{id}'],
            'vouchers update' => [static fn (Client $client, ID $id): mixed => (new VouchersEndpoint($client))->update($id, new Voucher([])), 'PUT vouchers/{id}'],
            'vouchers addFile' => [static fn (Client $client, ID $id): mixed => (new VouchersEndpoint($client))->addFile($id, new File(['filePath' => __FILE__, 'fileName' => 'beleg.pdf'])), 'POST vouchers/{id}/files'],
            'delivery-notes sendMail' => [static function (Client $client, ID $id): void {
                (new DeliveryNotesEndpoint($client))->sendMail($id, ['kunde@example.org']);
            }, 'POST delivery-notes/{id}/sendmail'],
            'down-payment-invoices get' => [static fn (Client $client, ID $id): mixed => (new DownPaymentInvoicesEndpoint($client))->get($id), 'GET down-payment-invoices/{id}'],
            'down-payment-invoices downloadContent' => [static fn (Client $client, ID $id): mixed => (new DownPaymentInvoicesEndpoint($client))->downloadContent($id), 'GET down-payment-invoices/{id}/file'],
            'recurring-templates get' => [static fn (Client $client, ID $id): mixed => (new RecurringTemplatesEndpoint($client))->get($id), 'GET recurring-templates/{id}'],
        ];
        foreach ($documents as $path => $class) {
            $requests["{$path} get"] = [static fn (Client $client, ID $id): mixed => (new $class($client))->get($id), "GET {$path}/{id}"];
            $requests["{$path} render"] = [static fn (Client $client, ID $id): mixed => (new $class($client))->render($id), "GET {$path}/{id}/document"];
            $requests["{$path} downloadContent"] = [static fn (Client $client, ID $id): mixed => (new $class($client))->downloadContent($id), "GET {$path}/{id}/file"];
        }

        return $requests;
    }

    /**
     * @param Closure(Client, ID): mixed $request
     */
    #[DataProvider('requestsWithId')]
    public function test_id_stays_one_path_segment(Closure $request, string $expected): void {
        $this->handler->append(new Response(418, [], '{}'));

        try {
            $request($this->client(), new ID(self::FOREIGN_ID));
        } catch (Throwable) {
            // Geprüft wird nur die Anfrage.
        }

        $sent = $this->lastRequest();
        $this->assertSame(
            str_replace([' ', '{id}'], [' https://api.lexware.io/v1/', self::ENCODED_ID], $expected),
            "{$sent->getMethod()} {$sent->getUri()}"
        );
    }

    /**
     * Kodierung entschärft `..` nicht, und ohne ID wäre die Sammlung gemeint.
     *
     * @param Closure(Client, ID): mixed $request
     */
    #[DataProvider('requestsWithId')]
    public function test_unusable_id_is_rejected_before_the_request(Closure $request): void {
        foreach (['..', '', ' '] as $value) {
            try {
                $request($this->client(), new ID($value));
                $this->fail("ID '{$value}' wurde angenommen");
            } catch (InvalidArgumentException) {
                $this->assertSame(0, $this->requestCount());
            }
        }
    }

    /** Vorher ließ sich über die ID `finalize=true` anhängen. */
    public function test_preceding_voucher_id_cannot_add_parameters(): void {
        $this->respondCreated();

        (new DeliveryNotesEndpoint($this->client()))->pursue(new VoucherID('abc&finalize=true'), false, new DeliveryNote([]));

        $this->assertSame('precedingSalesVoucherId=abc%26finalize%3Dtrue', $this->lastRequest()->getUri()->getQuery());
    }

    /** Der Rückruf ist nur mit brauchbaren IDs gültig; die Felder selbst dürfen fehlen. */
    public function test_webhook_callback_validates_its_ids(): void {
        $id = 'e9066f04-8cc7-4616-93f8-ac9ecc8479c8';

        $this->assertTrue(WebhookCallback::fromArray(['organizationId' => $id, 'resourceId' => $id, 'eventType' => 'contact.changed'])->isValid());
        $this->assertTrue(WebhookCallback::fromArray(['eventType' => 'contact.changed'])->isValid());

        $callback = WebhookCallback::fromArray(['organizationId' => $id, 'resourceId' => '../profile', 'eventType' => 'contact.changed']);
        $this->assertFalse($callback->isValid());
        $this->assertSame(['resourceId'], array_keys($callback->getValidationErrors()));
    }
}
