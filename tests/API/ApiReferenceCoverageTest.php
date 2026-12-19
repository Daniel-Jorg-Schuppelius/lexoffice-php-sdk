<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : ApiReferenceCoverageTest.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

namespace Tests\API;

use APIToolkit\Contracts\Abstracts\NamedValue;
use APIToolkit\Entities\Common\Address as ContactAddress;
use Lexoffice\Entities\Articles\{Article, Price};
use Lexoffice\Entities\Contacts\{Addresses, Company, Contact, ContactPerson, ContactsPage, EmailAddresses, Person, PhoneNumbers, Role, Roles};
use Lexoffice\Entities\Countries\Country;
use Lexoffice\Entities\Documents\{Address, DocumentFile, ExtendedLineItem, LineItem, PaymentConditions, RelatedVoucher, ShippingConditions, TaxAmount, TaxConditions, TotalPrice, UnitPrice};
use Lexoffice\Entities\Documents\CreditNotes\CreditNote;
use Lexoffice\Entities\Documents\DeliveryNotes\{DeliveryNote, DeliveryNoteExtendedLineItem};
use Lexoffice\Entities\Documents\DownPaymentInvoices\DownPaymentInvoice;
use Lexoffice\Entities\Documents\Dunnings\Dunning;
use Lexoffice\Entities\Documents\Invoices\{DownPaymentDeduction, Invoice};
use Lexoffice\Entities\Documents\OrderConfirmations\OrderConfirmation;
use Lexoffice\Entities\Documents\Quotations\{Quotation, QuotationLineItem};
use Lexoffice\Entities\Documents\RecurringTemplates\{RecurringTemplate, RecurringTemplateSettings};
use Lexoffice\Entities\EventSubscriptions\{EventSubscription, WebhookCallback};
use Lexoffice\Entities\PaymentConditions\{PaymentCondition, PaymentDiscountConditions};
use Lexoffice\Entities\Payments\{Payment, PaymentItem};
use Lexoffice\Entities\PostingCategories\PostingCategory;
use Lexoffice\Entities\PrintLayouts\PrintLayout;
use Lexoffice\Entities\Profile\{Created, Profile};
use Lexoffice\Entities\VoucherList\Voucher as VoucherListEntry;
use Lexoffice\Entities\Vouchers\{Voucher, VoucherItem};
use Lexoffice\Entities\XRechnung;
use Lexoffice\Enums\{BusinessFeatureType, EventType};
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * Prüft das SDK gegen docs/lexware-api-reference.json, den Auszug aus der
 * HTML-Referenz von Lexware (`php tools/extract-api-reference.php`). Fehlt ein
 * dokumentiertes Feld, verwirft `NamedEntity` es beim Lesen still.
 */
class ApiReferenceCoverageTest extends TestCase {
    private const REFERENCE = __DIR__ . '/../../docs/lexware-api-reference.json';

    /** Belegart => [Belegklasse, Positionsklasse] */
    private const DOCUMENTS = [
        'Credit Notes Endpoint > Credit Notes Properties' => [CreditNote::class, LineItem::class],
        'Delivery Notes Endpoint > Delivery Notes Properties' => [DeliveryNote::class, DeliveryNoteExtendedLineItem::class],
        'Dunnings Endpoint > Dunnings Properties' => [Dunning::class, ExtendedLineItem::class],
        'Down Payment Invoices Endpoint > Down Payment Invoices Properties' => [DownPaymentInvoice::class, ExtendedLineItem::class],
        'Invoices Endpoint > Invoices Properties' => [Invoice::class, ExtendedLineItem::class],
        'Order Confirmations Endpoint > Order Confirmations Properties' => [OrderConfirmation::class, ExtendedLineItem::class],
        'Quotations Endpoint > Quotations Properties' => [Quotation::class, QuotationLineItem::class],
        'Recurring Templates Endpoint > Recurring Template Properties' => [RecurringTemplate::class, ExtendedLineItem::class],
    ];

    /** Unterobjekte, die alle Belegarten teilen */
    private const DOCUMENT_DETAILS = [
        'Address Details' => Address::class,
        'Unit Price Details' => UnitPrice::class,
        'Total Price Details' => TotalPrice::class,
        'Tax Amounts Details' => TaxAmount::class,
        'Tax Conditions Details' => TaxConditions::class,
        'Related Vouchers Details' => RelatedVoucher::class,
        'Files Details' => DocumentFile::class,
        'Payment Conditions Details' => PaymentConditions::class,
        'Payment Discount Conditions Details' => PaymentDiscountConditions::class,
        'Shipping Conditions Details' => ShippingConditions::class,
        'Down Payment Deductions Details' => DownPaymentDeduction::class,
        'Recurring Template Settings Details' => RecurringTemplateSettings::class,
        'XRechnung Details' => XRechnung::class,
    ];

    private const TABLES = [
        'Articles Endpoint > Article Properties' => Article::class,
        'Articles Endpoint > Article Properties > Price object details' => Price::class,
        'Contacts Endpoint > Contact Properties' => Contact::class,
        'Contacts Endpoint > Contact Properties > Roles Details' => Roles::class,
        'Contacts Endpoint > Contact Properties > Customer Details' => Role::class,
        'Contacts Endpoint > Contact Properties > Vendor Details' => Role::class,
        'Contacts Endpoint > Contact Properties > Company Details' => Company::class,
        'Contacts Endpoint > Contact Properties > Company Contact Person Details' => ContactPerson::class,
        'Contacts Endpoint > Contact Properties > Person Details' => Person::class,
        'Contacts Endpoint > Contact Properties > Addresses Details' => Addresses::class,
        'Contacts Endpoint > Contact Properties > Address Details' => ContactAddress::class,
        'Contacts Endpoint > Contact Properties > XRechnung Details' => XRechnung::class,
        'Contacts Endpoint > Contact Properties > E-Mail Addresses Details' => EmailAddresses::class,
        'Contacts Endpoint > Contact Properties > Phone Numbers Details' => PhoneNumbers::class,
        'Countries Endpoint > Country properties' => Country::class,
        'Event Subscriptions Endpoint > Event Subscriptions Properties' => EventSubscription::class,
        'Event Subscriptions Endpoint > Webhook Callback Properties' => WebhookCallback::class,
        'Payments Endpoint > Payments properties' => Payment::class,
        'Payments Endpoint > Payments properties > Payment Items Details' => PaymentItem::class,
        'Payment Conditions Endpoint > Payment Conditions properties' => PaymentCondition::class,
        'Payment Conditions Endpoint > Payment Conditions properties > Payment Discount Conditions Details' => PaymentDiscountConditions::class,
        'Posting Categories Endpoint > Posting Categories Properties' => PostingCategory::class,
        'Print Layouts Endpoint > Print Layout Properties' => PrintLayout::class,
        'Profile Endpoint > Profile Properties' => Profile::class,
        'Profile Endpoint > Profile Properties > Object created Details' => Created::class,
        'Voucherlist Endpoint > Voucherlist Properties' => VoucherListEntry::class,
        'Vouchers Endpoint > Voucher Properties' => Voucher::class,
        'Vouchers Endpoint > Voucher Properties > Object voucherItems Details' => VoucherItem::class,
        'Paging of Resources > Description of the paging information.' => ContactsPage::class,
    ];

    /** Tabellen ohne Entität, mit Grund */
    private const NOT_ENTITIES = [
        'Profile Endpoint > Profile Properties > Lexware Business Features' => 'Enum-Werte, siehe test_business_features_match_enum()',
        'Error Codes > Regular error response > Format of the Error Object' => 'Fehlerantwort; das api-toolkit wirft typisierte HTTP-Ausnahmen',
        'Error Codes > Regular error response > Description of the Details Object' => 'Fehlerantwort; das api-toolkit wirft typisierte HTTP-Ausnahmen',
    ];

    /** Anfrage an `/{ressource}/{id}` => Methode des Endpunkts */
    private const ITEM_METHODS = [
        'GET' => 'get',
        'PUT' => 'update',
        'DELETE' => 'delete',
    ];

    /** Unterressource => Methode des Endpunkts */
    private const SUBRESOURCES = [
        'file' => 'downloadContent',
        'document' => 'render',
        'files' => 'addFile',
    ];

    /** @return array{requests: list<string>, eventTypes: list<string>, properties: array<string, list<string>>} */
    private static function reference(): array {
        $json = file_get_contents(self::REFERENCE);
        self::assertIsString($json);
        $reference = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($reference);
        self::assertIsArray($reference['properties'] ?? null);

        $properties = [];
        foreach ($reference['properties'] as $title => $fields) {
            $properties[(string) $title] = self::strings($fields);
        }

        return [
            'requests' => self::strings($reference['requests'] ?? null),
            'eventTypes' => self::strings($reference['eventTypes'] ?? null),
            'properties' => $properties,
        ];
    }

    /** @return list<string> */
    private static function strings(mixed $value): array {
        self::assertIsArray($value);
        $strings = array_values(array_filter($value, is_string(...)));
        self::assertCount(count($value), $strings, 'Die Referenz enthält dort nur Zeichenketten');
        return $strings;
    }

    /** @return class-string|null */
    private static function classFor(string $title): ?string {
        if (isset(self::TABLES[$title])) {
            return self::TABLES[$title];
        }
        foreach (self::DOCUMENTS as $prefix => [$document, $lineItem]) {
            if ($title === $prefix) {
                return $document;
            }
            if (str_starts_with($title, $prefix . ' > ')) {
                $detail = substr($title, strlen($prefix) + 3);
                return $detail === 'Line Items Details' ? $lineItem : (self::DOCUMENT_DETAILS[$detail] ?? null);
            }
        }
        return null;
    }

    public function test_every_documented_table_is_assigned(): void {
        $unassigned = [];
        foreach (array_keys(self::reference()['properties']) as $title) {
            if (self::classFor($title) === null && !isset(self::NOT_ENTITIES[$title])) {
                $unassigned[] = $title;
            }
        }
        $this->assertSame([], $unassigned, 'Neue Tabelle in der Referenz: Klasse in TABLES/DOCUMENT_DETAILS eintragen oder in NOT_ENTITIES begründen');
    }

    /** @return iterable<string, array{string, list<string>}> */
    public static function documentedTables(): iterable {
        foreach (self::reference()['properties'] as $title => $properties) {
            if (!isset(self::NOT_ENTITIES[$title])) {
                yield $title => [$title, $properties];
            }
        }
    }

    /**
     * @param list<string> $properties
     */
    #[DataProvider('documentedTables')]
    public function test_documented_properties_are_modelled(string $title, array $properties): void {
        $class = self::classFor($title);
        if ($class === null) {
            $this->markTestSkipped('nicht zugeordnet, siehe test_every_documented_table_is_assigned()');
        }

        if (is_subclass_of($class, NamedValue::class)) {
            $this->assertSame($properties, [(new $class)->getEntityName()], "{$class} trägt seinen Wert unter einem anderen Schlüssel");
            return;
        }

        $reflection = new ReflectionClass($class);
        $missing = array_values(array_filter($properties, fn (string $property) => !$reflection->hasProperty($property)));
        $this->assertSame([], $missing, "{$class} verwirft diese dokumentierten Felder beim Lesen");
    }

    public function test_event_types_match_enum(): void {
        $documented = self::reference()['eventTypes'];
        $known = array_map(fn (EventType $type) => $type->value, EventType::cases());
        sort($documented);
        sort($known);
        $this->assertSame($documented, $known);
    }

    public function test_business_features_match_enum(): void {
        $documented = self::reference()['properties']['Profile Endpoint > Profile Properties > Lexware Business Features'] ?? [];
        $known = array_map(fn (BusinessFeatureType $type) => $type->value, BusinessFeatureType::cases());
        sort($documented);
        sort($known);
        $this->assertSame($documented, $known);
    }

    public function test_documented_requests_have_an_endpoint_method(): void {
        $endpoints = self::endpointClasses();
        $missing = [];

        foreach (self::reference()['requests'] as $request) {
            [$method, $url] = explode(' ', $request, 2);
            $path = (string) preg_replace('#^/v1/#', '', substr($url, 0, strcspn($url, '?[')));
            $segments = explode('/', trim($path, '/'));
            $class = $endpoints[$segments[0]] ?? null;

            $candidates = match (true) {
                count($segments) === 3 => [self::SUBRESOURCES[$segments[2]] ?? "?{$segments[2]}"],
                count($segments) === 2 => [self::ITEM_METHODS[$method] ?? "?{$method}"],
                $method === 'GET' => ['search', 'list', 'get'],
                default => ['create', 'upload'],
            };

            $served = $class !== null && array_filter($candidates, fn (string $candidate) => method_exists($class, $candidate)) !== [];
            if (!$served) {
                $missing[] = $request;
            }
        }

        $this->assertSame([], $missing, 'Dokumentierte Anfragen ohne Endpunkt-Methode');
    }

    /** @return array<string, class-string> Ressourcenpfad => Endpunktklasse */
    private static function endpointClasses(): array {
        $root = dirname(__DIR__, 2) . '/src/API/Endpoints';
        $classes = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS)) as $file) {
            $class = 'Lexoffice\\API\\Endpoints\\' . str_replace('/', '\\', substr($file->getPathname(), strlen($root) + 1, -4));
            if (!class_exists($class)) {
                continue;
            }
            $resource = (new ReflectionClass($class))->getDefaultProperties()['endpoint'] ?? null;
            if (is_string($resource)) {
                $classes[$resource] = $class;
            }
        }
        return $classes;
    }
}
