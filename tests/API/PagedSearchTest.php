<?php
/*
 * Created on   : Wed Jul 29 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : PagedSearchTest.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

namespace Tests\API;

use GuzzleHttp\{Client as HttpClient, HandlerStack, Middleware};
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use Lexoffice\API\Client;
use Lexoffice\API\Endpoints\{ContactsEndpoint, VoucherListEndpoint};
use Lexoffice\Entities\Contacts\Contact;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use RuntimeException;

/**
 * searchAll() läuft die Seiten durch, statt Aufrufern den Seitenzähler zu
 * überlassen.
 */
class PagedSearchTest extends TestCase {
    /** @var array<int, RequestInterface> */
    private array $requests = [];

    private MockHandler $handler;

    /**
     * Guzzles Middleware::history() schreibt in ein array|ArrayAccess und ist
     * damit nicht typisierbar; dieser Recorder hält nur die Requests fest.
     */
    private function recorder(): callable {
        return function (callable $handler): callable {
            return function (RequestInterface $request, array $options) use ($handler) {
                $this->requests[] = $request;

                return $handler($request, $options);
            };
        };
    }

    protected function setUp(): void {
        parent::setUp();
        $this->handler = new MockHandler;
        $this->requests = [];
    }

    public function test_search_all_follows_every_page(): void {
        $this->handler->append(
            new Response(200, [], $this->page(['a', 'b'], 2, 0, 2)),
            new Response(200, [], $this->page(['c'], 2, 1, 2)),
        );

        $endpoint = new ContactsEndpoint($this->client());
        $names = [];
        foreach ($endpoint->searchAll(['email' => 'k@example.com'], 2) as $contact) {
            $this->assertInstanceOf(Contact::class, $contact);
            $names[] = $contact->getCompany()?->getName();
        }

        $this->assertSame(['a', 'b', 'c'], $names);
        $this->assertCount(2, $this->requests);
        $this->assertStringContainsString('page=0&size=2', (string) $this->requests[0]->getUri());
        $this->assertStringContainsString('page=1&size=2', (string) $this->requests[1]->getUri());
    }

    public function test_search_all_stops_on_a_short_page(): void {
        // Eine Seite mit weniger Treffern als angefordert ist die letzte —
        // ein weiterer Request wäre verschwendet.
        $this->handler->append(new Response(200, [], $this->page(['a'], 5, 0, 1)));

        $endpoint = new ContactsEndpoint($this->client());
        $this->assertCount(1, iterator_to_array($endpoint->searchAll([], 5), false));
        $this->assertCount(1, $this->requests);
    }

    public function test_max_pages_caps_the_iteration(): void {
        $this->handler->append(
            new Response(200, [], $this->page(['a'], 1, 0, 3)),
            new Response(200, [], $this->page(['b'], 1, 1, 3)),
            new Response(200, [], $this->page(['c'], 1, 2, 3)),
        );

        $endpoint = new ContactsEndpoint($this->client());
        $this->assertCount(2, iterator_to_array($endpoint->searchAll([], 1, [], 2), false));
        $this->assertCount(2, $this->requests);
    }

    /**
     * lexoffice-07: begrenzt der Server die Seitengröße, ist eine kürzere Seite
     * nicht die letzte; maßgeblich sind die Seitenangaben der Antwort.
     */
    public function test_search_all_follows_the_page_information(): void {
        $this->handler->append(
            new Response(200, [], $this->page(['a', 'b'], 2, 0, 3)),
            new Response(200, [], $this->page(['c', 'd'], 2, 1, 3)),
            new Response(200, [], $this->page(['e'], 2, 2, 3)),
        );

        $result = (new ContactsEndpoint($this->client()))->searchAll([], 250);

        $this->assertCount(5, iterator_to_array($result, false));
        $this->assertTrue($result->getReturn());
        $this->assertCount(3, $this->requests);
    }

    /** lexoffice-07: eine volle letzte Seite braucht keine weitere Anfrage. */
    public function test_search_all_stops_on_a_full_last_page(): void {
        $this->handler->append(new Response(200, [], $this->page(['a', 'b'], 2, 0, 1)));

        $result = (new ContactsEndpoint($this->client()))->searchAll([], 2);

        $this->assertCount(2, iterator_to_array($result, false));
        $this->assertTrue($result->getReturn());
        $this->assertCount(1, $this->requests);
    }

    /** Antwort ohne Seitenangaben: wie bisher endet der Lauf an der kürzeren Seite. */
    public function test_search_all_without_page_information_counts_entries(): void {
        $entry = ['roles' => ['customer' => []], 'company' => ['name' => 'a']];
        $this->handler->append(
            new Response(200, [], (string) json_encode(['content' => [$entry, $entry]])),
            new Response(200, [], (string) json_encode(['content' => [$entry]])),
        );

        $result = (new ContactsEndpoint($this->client()))->searchAll([], 2);

        $this->assertCount(3, iterator_to_array($result, false));
        $this->assertTrue($result->getReturn());
    }

    /** lexoffice-07: „abgeschnitten“ und „vollständig“ sind unterscheidbar. */
    public function test_capped_search_reports_missing_pages(): void {
        $this->handler->append(new Response(200, [], $this->page(['a'], 1, 0, 3)));
        $capped = (new ContactsEndpoint($this->client()))->searchAll([], 1, [], 1);
        $this->assertCount(1, iterator_to_array($capped, false));
        $this->assertFalse($capped->getReturn());

        $this->handler->append(new Response(200, [], $this->page(['a'], 1, 0, 1)));
        $complete = (new ContactsEndpoint($this->client()))->searchAll([], 1, [], 1);
        $this->assertCount(1, iterator_to_array($complete, false));
        $this->assertTrue($complete->getReturn());
    }

    /** Eine leere Seite trotz angekündigter Folgeseiten ist ein Fehler, kein vollständiges Ergebnis. */
    public function test_empty_page_before_the_announced_end_is_an_error(): void {
        $this->handler->append(
            new Response(200, [], $this->page(['a'], 1, 0, 3)),
            new Response(200, [], $this->page([], 1, 1, 3)),
        );

        $this->expectException(RuntimeException::class);
        iterator_to_array((new ContactsEndpoint($this->client()))->searchAll([], 1), false);
    }

    /** lexoffice-06: get() verspricht alle Belege, lieferte aber nur die ersten 25. */
    public function test_voucher_list_get_collects_every_page(): void {
        $this->handler->append(
            new Response(200, [], $this->voucherPage(['RE1', 'RE2'], 0, 2)),
            new Response(200, [], $this->voucherPage(['RE3'], 1, 2)),
        );

        $vouchers = (new VoucherListEndpoint($this->client()))->get();

        $this->assertSame(['RE1', 'RE2', 'RE3'], array_column($vouchers->toArray(), 'voucherNumber'));
        $this->assertSame('voucherType=any&voucherStatus=any&page=0&size=250', $this->requests[0]->getUri()->getQuery());
        $this->assertSame('voucherType=any&voucherStatus=any&page=1&size=250', $this->requests[1]->getUri()->getQuery());
    }

    /** lexoffice-06: eine gekürzte Liste ist keine Auskunft über alle Belege. */
    public function test_voucher_list_get_never_returns_a_partial_list(): void {
        $this->handler->append(
            new Response(200, [], $this->voucherPage(['RE1'], 0, 2)),
            new Response(200, [], $this->voucherPage([], 1, 3)),
        );

        $this->expectException(RuntimeException::class);
        (new VoucherListEndpoint($this->client()))->get();
    }

    /**
     * @param list<string> $numbers
     */
    private function voucherPage(array $numbers, int $number, int $totalPages): string {
        return (string) json_encode([
            'content' => array_map(static fn (string $voucherNumber): array => [
                'id' => 'e9066f04-8cc7-4616-93f8-ac9571762f49', 'voucherType' => 'invoice', 'voucherNumber' => $voucherNumber, 'currency' => 'EUR',
            ], $numbers),
            'last' => $number === $totalPages - 1,
            'totalPages' => $totalPages,
            'number' => $number,
        ]);
    }

    /**
     * @param array<int, string> $companyNames
     */
    private function page(array $companyNames, int $size, int $number, int $totalPages): string {
        return (string) json_encode([
            'content' => array_map(static fn (string $name): array => [
                'id' => 'e9066f04-8cc7-4616-93f8-ac9571762f49',
                'version' => 1,
                'roles' => ['customer' => []],
                'company' => ['name' => $name],
            ], $companyNames),
            'first' => $number === 0,
            'last' => $number === $totalPages - 1,
            'totalPages' => $totalPages,
            'totalElements' => $totalPages * $size,
            'numberOfElements' => count($companyNames),
            'size' => $size,
            'number' => $number,
            'sort' => [],
        ]);
    }

    private function client(): Client {
        $stack = HandlerStack::create($this->handler);
        $stack->push($this->recorder());

        $client = new Client('api-key', Client::DEFAULT_BASE_URL, null, false, new HttpClient(['handler' => $stack]));
        $client->setRequestInterval(0.0);

        return $client;
    }
}
