<?php
/*
 * Created on   : Fri Dec 25 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : LexwareEntityTrait.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

namespace Lexoffice\Contracts\Traits;

use APIToolkit\Contracts\Abstracts\{NamedEntity, NamedValues};
use APIToolkit\Contracts\Interfaces\NamedEntityInterface;
use BackedEnum;
use DateTime;
use ReflectionClass;
use ReflectionNamedType;

/**
 * Gemeinsames Verhalten aller Entities dieses SDK:
 *
 * - `new X()` belegt nichts vor. Nur Pflicht-Unterobjekte und -Listen entstehen
 *   leer, damit der Setter-Weg sie füllen kann.
 * - Ein Enum-Wert, den das SDK noch nicht kennt, liest sich als null; der Text
 *   steht in {@see getEnumValue()} und bleibt in `toArray()` erhalten.
 * - Schlüssel der Antwort erreichen nur Felder der Entity, nie die inneren
 *   Eigenschaften der Basisklasse.
 *
 * Für Klassen, die von einer Entity des api-toolkit erben; alle übrigen
 * erweitern {@see \Lexoffice\Contracts\Abstracts\NamedEntity}.
 */
trait LexwareEntityTrait {
    /** @var array<string, string> Feld => gelieferter Text ohne passenden Enum-Fall */
    private array $unknownEnumValues = [];

    /**
     * @param array<string, mixed>|object $data
     */
    public function setData(array|object $data): NamedEntityInterface {
        $data = (array) $data;
        $reflectionClass = new ReflectionClass($this);

        foreach (array_keys($data) as $key) {
            if (is_string($key) && $reflectionClass->hasProperty($key) && !$this->isEntityProperty($reflectionClass, $key)) {
                self::logDebug("Ignoring payload key '$key': internal property of " . static::class);
                unset($data[$key]);
            }
        }

        return parent::setData($data);
    }

    /**
     * Text eines Enum-Feldes, auch wenn das SDK den Wert noch nicht kennt und
     * der Getter deshalb null liefert.
     *
     * @param string $property Feldname laut API, z. B. `voucherType`
     */
    public function getEnumValue(string $property): ?string {
        $value = $this->getEntityProperties()[$property]['value'] ?? null;

        return $value instanceof BackedEnum ? (string) $value->value : ($this->unknownEnumValues[$property] ?? null);
    }

    /**
     * @return array<string, string> Property name => Error message
     */
    public function getValidationErrors(): array {
        $errors = parent::getValidationErrors();

        foreach ($this->requiredEnums() as $name) {
            if ($this->getEnumValue($name) === null) {
                $errors[$name] = "Property '{$name}' is not initialized";
            }
        }

        return $errors;
    }

    public function equals(NamedEntityInterface $other): bool {
        return parent::equals($other)
            && $other instanceof self
            && $this->unknownEnumValues === $other->unknownEnumValues;
    }

    /**
     * Pflichtfelder, die nur zum Lesen nullbar sind (neuer Enum-Wert).
     *
     * @return list<string>
     */
    protected function requiredEnums(): array {
        return [];
    }

    /** Verwirft den Text eines unbekannten Enum-Werts, bevor ein Setter das Feld leert. */
    protected function forgetEnumValue(string $property): void {
        unset($this->unknownEnumValues[$property]);
    }

    protected function handleComplexType(string $key, mixed $val, ReflectionNamedType $type): void {
        $this->forgetEnumValue($key);

        if (!is_subclass_of($type->getName(), BackedEnum::class)) {
            parent::handleComplexType($key, $val, $type);

            return;
        }

        if ($val instanceof BackedEnum) {
            $val = $val->value;
        }
        if ($val === null && $type->allowsNull()) {
            $this->{$key} = null;

            return;
        }

        parent::handleComplexType($key, $val, $type);
        if ($this->{$key} === null && is_scalar($val)) {
            $this->unknownEnumValues[$key] = (string) $val;
        }
    }

    protected function initialize(): void {
        foreach ($this->getEntityProperties() as $name => $property) {
            if ($property['allowsNull'] || $property['isInitialized']) {
                continue;
            }

            $className = $name === 'content' && $this->valueClassName !== '' ? $this->valueClassName : $property['valueClass'];
            if (is_subclass_of($className, NamedEntity::class) || is_subclass_of($className, NamedValues::class)) {
                $this->{$name} = new $className(null, self::$logger);
            }
        }
    }

    /**
     * @return array<string, array{
     *     class: class-string,
     *     type: \ReflectionType|null,
     *     value: mixed,
     *     valueClass: string,
     *     visibility: array<string>,
     *     allowsNull: bool,
     *     isInitialized: bool
     * }>
     */
    protected function getEntityProperties(bool $noNullValues = false): array {
        $properties = parent::getEntityProperties($noNullValues);
        unset($properties['unknownEnumValues']);

        return $properties;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getArray(bool $asStringValues = false, bool $dateAsStringValues = true, string $dateFormat = DateTime::RFC3339_EXTENDED): array {
        // Union: ein inzwischen gesetzter Wert geht vor dem gelieferten Text.
        return parent::getArray($asStringValues, $dateAsStringValues, $dateFormat) + $this->unknownEnumValues;
    }

    /**
     * @param ReflectionClass<$this> $reflectionClass
     */
    private function isEntityProperty(ReflectionClass $reflectionClass, string $key): bool {
        $property = $reflectionClass->getProperty($key);

        return !$property->isStatic() && !$property->isPrivate() && $property->getDeclaringClass()->getName() !== NamedEntity::class;
    }
}
