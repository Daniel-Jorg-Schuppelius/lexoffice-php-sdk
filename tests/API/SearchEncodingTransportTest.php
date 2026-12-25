<?php
/*
 * Created on   : Fri Dec 25 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : SearchEncodingTransportTest.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

namespace Tests\API;

use Lexoffice\API\Endpoints\{ArticlesEndpoint, ContactsEndpoint, VoucherListEndpoint, VouchersEndpoint};
use Tests\Contracts\TransportTestCase;

/**
 * lexoffice-09: Kontakte, Belege und Belegliste erwarten `&`, `<` und `>` in
 * Suchtexten HTML-kodiert (Referenz, Abschnitt „Search String Encoding“).
 */
class SearchEncodingTransportTest extends TransportTestCase {
    /** Beispiel der Referenz: `name=johnson%20%26amp%3B%20partner`. */
    public function test_contact_name_is_html_encoded_before_the_url(): void {
        $this->respondJson(200, ['content' => []]);

        (new ContactsEndpoint($this->client()))->search(['name' => 'johnson & partner', 'customer' => true, 'page' => 0]);

        $this->assertSame('name=johnson+%26amp%3B+partner&customer=1&page=0', $this->lastRequest()->getUri()->getQuery());
    }

    public function test_voucher_filters_are_html_encoded(): void {
        $this->respondJson(200, ['content' => []]);
        (new VouchersEndpoint($this->client()))->search(['voucherNumber' => 'A<1>']);
        $this->assertSame(['voucherNumber' => 'A&lt;1&gt;'], $this->lastQuery());

        $this->respondJson(200, ['content' => []]);
        (new VoucherListEndpoint($this->client()))->search(['voucherType' => 'invoice,creditnote', 'voucherStatus' => 'any', 'contactName' => 'Müller & "Söhne"', 'sort' => 'voucherDate,DESC']);
        $this->assertSame(
            ['voucherType' => 'invoice,creditnote', 'voucherStatus' => 'any', 'contactName' => 'Müller &amp; "Söhne"', 'sort' => 'voucherDate,DESC'],
            $this->lastQuery()
        );
    }

    /** Aufrufer, die schon selbst kodieren, bleiben unberührt. */
    public function test_encoded_text_is_not_encoded_twice(): void {
        $this->respondJson(200, ['content' => []]);
        (new ContactsEndpoint($this->client()))->search(['name' => 'johnson &amp; partner']);

        $this->assertSame(['name' => 'johnson &amp; partner'], $this->lastQuery());
    }

    /** Ein leerer Filter fände jeden Kontakt. */
    public function test_broken_encoding_never_empties_the_filter(): void {
        $this->respondJson(200, ['content' => []]);
        (new ContactsEndpoint($this->client()))->search(['name' => "M\xFCller"]);

        $this->assertNotSame('', $this->lastQuery()['name'] ?? '');
    }

    /** „Other endpoints will not yield the expected results when this encoding is used.“ */
    public function test_other_endpoints_send_the_text_unchanged(): void {
        $this->respondJson(200, ['content' => []]);
        (new ArticlesEndpoint($this->client()))->search(['articleNumber' => 'A&B']);

        $this->assertSame(['articleNumber' => 'A&B'], $this->lastQuery());
    }

    /**
     * @return array<array-key, mixed>
     */
    private function lastQuery(): array {
        parse_str($this->lastRequest()->getUri()->getQuery(), $query);

        return $query;
    }
}
