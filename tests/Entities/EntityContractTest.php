<?php
/*
 * Created on   : Fri Dec 25 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : EntityContractTest.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

namespace Tests\Entities;

use APIToolkit\Contracts\Abstracts\NamedEntity;
use BackedEnum;
use CommonToolkit\Enums\{CountryCode, CurrencyCode};
use Error;
use Lexoffice\Entities\Address;
use Lexoffice\Entities\Contacts\Contact;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionProperty;
use SplFileInfo;
use stdClass;

/**
 * Regeln, die für jede Entity unter src/Entities gelten; eine neue Klasse wird
 * ohne weiteren Eintrag mitgeprüft.
 */
class EntityContractTest extends TestCase {
    private const ENTITY_DIR = __DIR__ . '/../../src/Entities';

    /** Getter, die ausdrücklich „nicht unterstützt“ melden. */
    private const UNSUPPORTED_GETTERS = ['getMiddleName'];

    /**
     * Pflichtangaben laut Referenz mit fachlicher Vorgabe: `version: 0` beim
     * Anlegen eines Kontakts, Deutschland als Land einer Kontaktanschrift.
     */
    private const REQUIRED_DEFAULTS = [
        Contact::class => ['version' => 0],
        Address::class => ['countryCode' => 'DE'],
    ];

    /**
     * @return array<string, array{class-string<NamedEntity>}>
     */
    public static function entityClasses(): array {
        $classes = [];
        /** @var SplFileInfo $file */
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(self::ENTITY_DIR, RecursiveDirectoryIterator::SKIP_DOTS)) as $file) {
            $relative = substr($file->getPathname(), strlen(self::ENTITY_DIR) + 1, -4);
            $class = 'Lexoffice\\Entities\\' . str_replace('/', '\\', $relative);
            if (is_subclass_of($class, NamedEntity::class) && !(new ReflectionClass($class))->isAbstract()) {
                $classes[$relative] = [$class];
            }
        }
        ksort($classes);

        return $classes;
    }

    public function test_all_entities_are_found(): void {
        $this->assertGreaterThan(60, count(self::entityClasses()));
    }

    /**
     * lexoffice-01: Lexware lässt optionale Felder weg. Ein als nullbar
     * deklarierter Getter liefert dann null, statt mit einem Error abzubrechen.
     *
     * @param class-string<NamedEntity> $class
     */
    #[DataProvider('entityClasses')]
    public function test_nullable_getters_survive_missing_fields(string $class): void {
        $entity = new $class([]);
        $failures = [];

        foreach ((new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->isStatic() || $method->getNumberOfRequiredParameters() > 0
                || preg_match('/^(get|is|has)[A-Z]/', $method->getName()) !== 1
                || in_array($method->getName(), self::UNSUPPORTED_GETTERS, true)
                || $method->getReturnType()?->allowsNull() === false) {
                continue;
            }
            try {
                $method->invoke($entity);
            } catch (Error $e) {
                $failures[] = "{$method->getName()}(): {$e->getMessage()}";
            }
        }

        $this->assertSame([], $failures);
    }

    /**
     * lexoffice-01: gilt auch für öffentliche Eigenschaften (Belegpositionen).
     *
     * @param class-string<NamedEntity> $class
     */
    #[DataProvider('entityClasses')]
    public function test_nullable_properties_start_as_null(string $class): void {
        $entity = new $class([]);
        $uninitialized = [];

        foreach ($this->properties($class) as $property) {
            if (!str_starts_with($property->getDeclaringClass()->getName(), 'Lexoffice\\')) {
                continue;
            }
            if ($property->getType()?->allowsNull() === true && !$property->isInitialized($entity)) {
                $uninitialized[] = $property->getName();
            }
        }

        $this->assertSame([], $uninitialized);
    }

    /**
     * lexoffice-13: Prüfen beantwortet die Frage und bricht nicht ab.
     *
     * @param class-string<NamedEntity> $class
     */
    #[DataProvider('entityClasses')]
    public function test_validation_never_throws(string $class): void {
        $this->assertSame((new $class([]))->isValid(), (new $class([]))->isValid());
        $this->assertSame((new $class)->isValid(), (new $class)->isValid());
    }

    /**
     * lexoffice-02: `new X()` ist der Anfang des Setter-Wegs. Vorher setzte er
     * jedes Enum auf den ersten Fall, jedes Datum auf jetzt und jede ID auf 0.
     *
     * @param class-string<NamedEntity> $class
     */
    #[DataProvider('entityClasses')]
    public function test_empty_constructor_invents_no_values(string $class): void {
        $this->assertSame(
            self::REQUIRED_DEFAULTS[$class] ?? [],
            self::scalars((new $class)->toArray())
        );
    }

    /**
     * lexoffice-08: ein Wert, den das SDK noch nicht kennt, lässt weder die
     * Entity noch ihre Seite scheitern; der Text bleibt lesbar und geht beim
     * Zurückschreiben nicht verloren.
     *
     * @param class-string<NamedEntity> $class
     */
    #[DataProvider('entityClasses')]
    public function test_unknown_enum_values_stay_readable(string $class): void {
        $checked = 0;
        foreach ($this->properties($class) as $property) {
            $type = $property->getType();
            if (!$type instanceof ReflectionNamedType || !is_subclass_of($type->getName(), BackedEnum::class)
                || in_array($type->getName(), [CountryCode::class, CurrencyCode::class], true)) {
                continue;
            }

            $entity = new $class([$property->getName() => 'neuer-wert']);

            $this->assertNull($property->getValue($entity), "{$property->getName()} ist nicht nullbar");
            $this->assertSame('neuer-wert', $entity->toArray()[$property->getName()] ?? null, "{$property->getName()} geht verloren");
            $checked++;
        }

        if ($checked === 0) {
            $this->expectNotToPerformAssertions();
        }
    }

    /**
     * lexoffice-x1: Schlüssel der Antwort treffen nur Felder der Entity, nicht
     * die inneren Eigenschaften der Basisklasse.
     *
     * @param class-string<NamedEntity> $class
     */
    #[DataProvider('entityClasses')]
    public function test_response_keys_never_reach_internal_properties(string $class): void {
        $entity = new $class([
            'entityName' => 'fremd',
            'valueClassName' => stdClass::class,
            'logger' => 'fremd',
        ]);

        $this->assertSame((new $class([]))->getEntityName(), $entity->getEntityName());
        $this->assertSame((new $class([]))->toArray(), $entity->toArray());
    }

    /**
     * @param class-string<NamedEntity> $class
     * @return list<ReflectionProperty>
     */
    private function properties(string $class): array {
        return array_values(array_filter(
            (new ReflectionClass($class))->getProperties(ReflectionProperty::IS_PUBLIC | ReflectionProperty::IS_PROTECTED),
            static fn (ReflectionProperty $property): bool => !$property->isStatic()
        ));
    }

    /**
     * Alle gesetzten Einzelwerte, auch aus Unterobjekten.
     *
     * @param array<array-key, mixed> $data
     * @return array<string, mixed>
     */
    private static function scalars(array $data, string $prefix = ''): array {
        $result = [];
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $result += self::scalars($value, "{$prefix}{$key}.");
            } elseif (is_scalar($value)) {
                $result["{$prefix}{$key}"] = $value;
            }
        }

        return $result;
    }
}
