<?php
/*
 * Created on   : Fri Dec 25 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : LexwareEntityTest.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

namespace Tests\Entities;

use APIToolkit\Entities\Common\Address as CommonAddress;
use CommonToolkit\Enums\{CountryCode, CurrencyCode};
use DateTime;
use Lexoffice\Entities\{Address, XRechnung};
use Lexoffice\Entities\Articles\{Article, ArticlesPage, Price};
use Lexoffice\Entities\Contacts\{AddressList, Contact, ContactsPage, Person, Role, Roles};
use Lexoffice\Entities\Countries\Country;
use Lexoffice\Entities\Documents\Address as DocumentAddress;
use Lexoffice\Entities\Documents\DeliveryNotes\DeliveryNoteExtendedLineItem;
use Lexoffice\Entities\Documents\Invoices\Invoice;
use Lexoffice\Entities\Documents\{LineItem, PaymentConditions, ShippingConditions, TaxConditions, TotalPrice, UnitPrice};
use Lexoffice\Entities\Documents\OrderConfirmations\OrderConfirmation;
use Lexoffice\Entities\Documents\Quotations\{Quotation, QuotationLineItem};
use Lexoffice\Entities\Documents\RecurringTemplates\{RecurringTemplate, RecurringTemplatesPage};
use Lexoffice\Entities\EventSubscriptions\EventSubscription;
use Lexoffice\Entities\Payments\Payment;
use Lexoffice\Entities\Profile\Profile;
use Lexoffice\Entities\Vouchers\VouchersPage;
use Lexoffice\Enums\{ArticleType, EventType, ItemType, LeadingPrice, ShippingType, TaxSubType, TaxType, VoucherType};
use PHPUnit\Framework\TestCase;
use stdClass;
use UnexpectedValueException;

/**
 * Lesen, Bauen und Zurückschreiben über alle Entities hinweg; die Regeln je
 * Klasse prüft {@see EntityContractTest}.
 */
class LexwareEntityTest extends TestCase {
    /** lexoffice-01: Rechnung laut Referenz, Felder ohne Inhalt fehlen im JSON. */
    public function test_invoice_without_optional_fields_reads_null(): void {
        $invoice = Invoice::fromArray([
            'totalPrice' => ['currency' => 'EUR', 'totalNetAmount' => 13.4],
            'taxConditions' => ['taxType' => 'net'],
            'shippingConditions' => ['shippingType' => 'none'],
            'xRechnung' => ['buyerReference' => '04011000-1234512345-35'],
            'paymentConditions' => ['paymentTermLabel' => '10 Tage', 'paymentTermDuration' => 10],
            'lineItems' => [['type' => 'text', 'name' => 'Hinweis']],
        ]);

        $this->assertNull($invoice->getTaxConditions()->getTaxSubType());
        $this->assertNull($invoice->getTotalPrice()?->getTotalDiscountAbsolute());
        $this->assertNull($invoice->getShippingConditions()->getShippingDate());
        $this->assertTrue($invoice->getShippingConditions()->isValid());
        $this->assertNull($invoice->getXRechnung()?->getVendorNumberAtCustomer());
        $this->assertNull($invoice->getPaymentConditions()?->getPaymentDiscountConditions());

        $item = $invoice->getLineItems()->getValues()[0];
        $this->assertInstanceOf(LineItem::class, $item);
        $this->assertNull($item->quantity);
        $this->assertNull($item->unitPrice);
    }

    /** lexoffice-01: Auszüge der Antwortbeispiele, denen als Pflicht geführte Felder fehlen. */
    public function test_documented_samples_without_required_getters_are_readable(): void {
        $template = RecurringTemplatesPage::fromArray(['content' => [['id' => 'ac1d66a8-6d59-408b-9413-d56b1db7946f', 'title' => 'Rechnung']]])->getContent()->getValues()[0];
        $this->assertInstanceOf(RecurringTemplate::class, $template);
        $this->assertNull($template->getExtendedLineItems());
        $this->assertNull($template->getPaymentConditions());
        $this->assertNull($template->getShippingConditions());

        $this->assertCount(0, VouchersPage::fromArray(['content' => []])->getSort());
        $this->assertNull(Profile::fromArray(['taxType' => 'net'])->getDistanceSalesPrinciple());

        $confirmation = OrderConfirmation::fromArray([]);
        $this->assertNull($confirmation->getPaymentConditions());
        $this->assertNull($confirmation->getDeliveryTerms());
        $this->assertNull(Quotation::fromArray([])->getPaymentConditions());

        $item = QuotationLineItem::fromArray(['type' => 'text', 'name' => 'Hinweis']);
        $this->assertFalse($item->isAlternative());
        $this->assertFalse($item->isOptional());
        $this->assertCount(0, $item->getSubItems());
        $this->assertSame(['type' => 'text', 'name' => 'Hinweis'], $item->toArray());
    }

    public function test_total_price_without_currency_falls_back_to_euro(): void {
        $this->assertSame(CurrencyCode::Euro, TotalPrice::fromArray(['totalNetAmount' => 1.0])->getCurrency());
    }

    /** lexoffice-02: vorher ging `taxSubType: distanceSales` mit hinaus. */
    public function test_setter_path_sends_only_what_was_set(): void {
        $tax = new TaxConditions;
        $this->assertFalse($tax->isValid());
        $tax->setTaxType(TaxType::NET);
        $this->assertTrue($tax->isValid());
        $this->assertSame(['taxType' => 'net'], $tax->toArray());

        $tax->setTaxSubType(TaxSubType::ELECTRONICSERVICES);
        $this->assertSame('electronicServices', $tax->toArray()['taxSubType']);
        $tax->setTaxSubType(null);
        $this->assertSame(['taxType' => 'net'], $tax->toArray());

        $price = new UnitPrice;
        $price->setNetAmount(10.0);
        $this->assertSame(['netAmount' => 10.0], $price->toArray());
        $this->assertFalse($price->isValid());

        $shipping = new ShippingConditions;
        $this->assertFalse($shipping->isValid());
        $shipping->setShippingType(ShippingType::NONE);
        $this->assertSame(['shippingType' => 'none'], $shipping->toArray());
    }

    /** lexoffice-02: vorher war ein neuer Kontakt zugleich Kunde und Lieferant. */
    public function test_roles_are_chosen_one_by_one(): void {
        $roles = new Roles;
        $this->assertFalse($roles->isValid());

        $roles->setVendor(new Role);
        $this->assertTrue($roles->isValid());
        $this->assertEquals(['vendor' => new stdClass], $roles->toArray());
    }

    /** lexoffice-02: vorher abonnierte ein Abo ohne Angabe `article.created`. */
    public function test_event_subscription_needs_an_event_type(): void {
        $subscription = new EventSubscription;
        $subscription->setCallbackUrl('https://example.org/webhook');
        $this->assertFalse($subscription->isValid());
        $this->assertSame(['callbackUrl' => 'https://example.org/webhook'], $subscription->toArray());

        $subscription->setEventType(EventType::CONTACT_CHANGED);
        $this->assertTrue($subscription->isValid());
    }

    /** lexoffice-02: Pflicht-Unterobjekte stehen leer bereit, damit Setter sie füllen können. */
    public function test_empty_document_offers_its_required_parts(): void {
        $quotation = new Quotation;
        $quotation->getTaxConditions()->setTaxType(TaxType::GROSS);
        $quotation->getAddress()->setName('Musterfrau');
        $quotation->setVoucherDate(new DateTime('2026-12-25T00:00:00+01:00'));
        $quotation->setTotalPrice(TotalPrice::fromArray(['currency' => 'EUR']));

        $this->assertFalse($quotation->isValid());
        $quotation->getAddress()->setCountryCode(CountryCode::Germany);
        $this->assertTrue($quotation->isValid());
        $this->assertArrayNotHasKey('expirationDate', $quotation->toArray());
    }

    /** lexoffice-08: ein Artikel mit neuer Art ließ die ganze Seite scheitern. */
    public function test_page_survives_an_entry_with_unknown_enum_value(): void {
        $page = ArticlesPage::fromArray(['content' => [
            ['title' => 'Schloss', 'type' => 'PRODUCT', 'unitName' => 'Stück'],
            ['title' => 'Paket', 'type' => 'BUNDLE', 'unitName' => 'Stück'],
        ]]);

        [$known, $unknown] = $page->getContent()->getValues();
        $this->assertInstanceOf(Article::class, $known);
        $this->assertInstanceOf(Article::class, $unknown);
        $this->assertSame(ArticleType::PRODUCT, $known->getType());
        $this->assertSame('PRODUCT', $known->getEnumValue('type'));
        $this->assertNull($unknown->getType());
        $this->assertSame('BUNDLE', $unknown->getEnumValue('type'));
    }

    /** lexoffice-08: ein unbekannter Wert darf beim Zurückschreiben nicht verschwinden. */
    public function test_unknown_enum_value_is_written_back_until_replaced(): void {
        $article = Article::fromArray([
            'title' => 'Paket', 'type' => 'BUNDLE', 'unitName' => 'Stück',
            'price' => ['leadingPrice' => 'NEU', 'netPrice' => 1.0, 'taxRate' => 19],
        ]);
        $this->assertTrue($article->isValid());
        $this->assertSame('BUNDLE', $article->toArray()['type']);
        $this->assertSame('NEU', $article->toArray()['price']['leadingPrice']);

        $article->setType(ArticleType::SERVICE);
        $this->assertSame('SERVICE', $article->toArray()['type']);
        $this->assertSame('SERVICE', $article->getEnumValue('type'));

        $tax = TaxConditions::fromArray(['taxType' => 'net', 'taxSubType' => 'neu']);
        $this->assertSame('neu', $tax->toArray()['taxSubType']);
        $tax->setTaxSubType(null);
        $this->assertNull($tax->getEnumValue('taxSubType'));
        $this->assertSame(['taxType' => 'net'], $tax->toArray());
    }

    /** Fehlt das Pflichtfeld ganz, bleibt die Entity ungültig wie bisher. */
    public function test_missing_required_enum_is_still_invalid(): void {
        $price = ['leadingPrice' => 'NET', 'netPrice' => 1.0, 'taxRate' => 19];

        $this->assertSame(['type'], array_keys(Article::fromArray(['title' => 'A', 'unitName' => 'Stück', 'price' => $price])->getValidationErrors()));
        $this->assertFalse(Price::fromArray(['netPrice' => 1.0, 'taxRate' => 19])->isValid());
        $this->assertFalse(Price::fromArray(['leadingPrice' => 'GROSS', 'netPrice' => 1.0, 'taxRate' => 19])->isValid());
    }

    public function test_equals_considers_unknown_enum_values(): void {
        $this->assertTrue(TaxConditions::fromArray(['taxType' => 'a'])->equals(TaxConditions::fromArray(['taxType' => 'a'])));
        $this->assertFalse(TaxConditions::fromArray(['taxType' => 'a'])->equals(TaxConditions::fromArray(['taxType' => 'b'])));
    }

    public function test_enum_cases_are_accepted_as_values(): void {
        $payment = Payment::fromArray(['voucherType' => VoucherType::INVOICE]);

        $this->assertSame(VoucherType::INVOICE, $payment->getVoucherType());
    }

    /**
     * lexoffice-08: Lexware erweitert ISO 3166 um Gebiete mit eigener
     * Steuerbehandlung; ein Kontakt auf den Kanaren ließ die Kontaktseite scheitern.
     */
    public function test_contact_address_reads_tax_regions(): void {
        $page = ContactsPage::fromArray(['content' => [
            ['roles' => ['customer' => ['number' => 1]], 'addresses' => ['billing' => [['city' => 'Las Palmas', 'countryCode' => 'ES_CN']]]],
        ]]);

        $contact = $page->getContent()->getValues()[0];
        $this->assertInstanceOf(Contact::class, $contact);
        $address = $contact->getAddresses()?->getBilling()?->getValues()[0];
        $this->assertInstanceOf(Address::class, $address);
        $this->assertSame(CountryCode::Spain, $address->getCountryCode());
        $this->assertSame('ES_CN', $address->getCountryRegionCode());
        $this->assertSame(['city' => 'Las Palmas', 'countryCode' => 'ES_CN'], $address->toArray());
        // Ohne Postleitzahl vorher ein Error.
        $this->assertSame('Las Palmas, ES', $address->getFullAddress());

        $address->setCountryCode(CountryCode::Spain);
        $this->assertNull($address->getCountryRegionCode());
        $this->assertSame('ES', $address->toArray()['countryCode']);
    }

    public function test_document_address_and_country_list_read_tax_regions(): void {
        $address = DocumentAddress::fromArray(['name' => 'Kloster', 'countryCode' => 'GR_69']);
        $this->assertSame(CountryCode::Greece, $address->getCountryCode());
        $this->assertSame('GR_69', $address->toArray()['countryCode']);
        $this->assertTrue($address->isValid());

        // In der Länderliste stehen Land und Gebiet nebeneinander: nicht zusammenlegen.
        $country = Country::fromArray(['countryCode' => 'ES_CN', 'countryNameDE' => 'Kanarische Inseln']);
        $this->assertNull($country->getCountryCode());
        $this->assertSame('ES_CN', $country->getEnumValue('countryCode'));
    }

    public function test_unusable_country_code_is_still_rejected(): void {
        $this->expectException(UnexpectedValueException::class);

        Address::fromArray(['countryCode' => 'QQ_1']);
    }

    /** Selbst gebaute Listen nehmen weiterhin die Anschrift des api-toolkit an. */
    public function test_address_list_accepts_toolkit_addresses(): void {
        $list = new AddressList([new CommonAddress(['city' => 'Berlin']), ['city' => 'Bonn']]);

        $this->assertCount(2, $list);
        $this->assertSame('Bonn', $list->getValues()[1]->getCity());
    }

    /** lexoffice-13: ohne Artikel-ID ungültig, vorher ein Error. */
    public function test_catalog_item_without_article_id_is_invalid(): void {
        $item = [
            'type' => 'material', 'name' => 'Schloss', 'quantity' => 1, 'unitName' => 'Stück',
            'unitPrice' => ['currency' => 'EUR', 'netAmount' => 1.0, 'taxRatePercentage' => 19],
        ];

        $this->assertFalse(LineItem::fromArray($item)->isValid());
        $this->assertFalse(DeliveryNoteExtendedLineItem::fromArray($item)->isValid());
        $this->assertTrue(LineItem::fromArray(['id' => '97b98491-e953-4dc9-97a9-ae437a8052b4'] + $item)->isValid());
        $this->assertSame(ItemType::MATERIAL, LineItem::fromArray($item)->type);
    }

    /** lexoffice-x1: die Antwort bestimmt nicht, welche Klasse entsteht. */
    public function test_response_cannot_choose_the_content_class(): void {
        $page = ArticlesPage::fromArray(['valueClassName' => stdClass::class, 'content' => [['title' => 'Schloss']]]);

        $article = $page->getContent()->getValues()[0];
        $this->assertInstanceOf(Article::class, $article);
        $this->assertSame('Schloss', $article->getTitle());
        $this->assertSame('Musterfrau', Person::fromArray(['logger' => 'x', 'lastName' => 'Musterfrau'])->getLastName());
    }

    public function test_leading_price_of_unknown_kind_needs_any_price(): void {
        $this->assertNull(Price::fromArray(['leadingPrice' => 'NEU'])->getLeadingPrice());
        $this->assertFalse(Price::fromArray(['leadingPrice' => 'NEU', 'taxRate' => 19])->isValid());
        $this->assertSame(LeadingPrice::NET, Price::fromArray(['leadingPrice' => 'NET'])->getLeadingPrice());
    }

    public function test_optional_parts_stay_out_of_the_body(): void {
        $this->assertSame(['buyerReference' => 'A'], XRechnung::fromArray(['buyerReference' => 'A'])->toArray());
        $this->assertTrue(PaymentConditions::fromArray(['paymentTermLabel' => 'A', 'paymentTermDuration' => 1])->isValid());
    }
}
