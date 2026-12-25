<?php
/*
 * Created on   : Fri Dec 25 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : Address.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

namespace Lexoffice\Entities;

use APIToolkit\Entities\Common\Address as CommonAddress;
use CommonToolkit\Enums\CountryCode;
use DateTime;
use Lexoffice\Contracts\Traits\LexwareEntityTrait;
use ReflectionNamedType;

/**
 * Anschrift eines Kontakts oder Belegs.
 *
 * Neben den Ländern nach ISO 3166 kennt Lexware Gebiete mit eigener
 * Steuerbehandlung (`ES_CN` Kanarische Inseln, `GR_69` Berg Athos). Für sie
 * liefert {@see getCountryCode()} das Land und {@see getCountryRegionCode()}
 * den vollständigen Code, der auch beim Zurückschreiben erhalten bleibt.
 */
class Address extends CommonAddress {
    use LexwareEntityTrait {
        handleComplexType as private handleLexwareType;
        getArray as private getLexwareArray;
        getEntityProperties as private getLexwareProperties;
    }

    protected ?string $supplement = null;
    protected ?string $street = null;
    protected ?string $zip = null;
    protected ?string $city = null;

    private ?string $countryRegionCode = null;

    /** Gebietscode wie `ES_CN`; null bei einem gewöhnlichen Land. */
    public function getCountryRegionCode(): ?string {
        return $this->countryRegionCode;
    }

    public function setCountryCode(CountryCode $countryCode): void {
        parent::setCountryCode($countryCode);
        $this->countryRegionCode = null;
    }

    protected function handleComplexType(string $key, mixed $val, ReflectionNamedType $type): void {
        if ($key !== 'countryCode') {
            $this->handleLexwareType($key, $val, $type);

            return;
        }

        $this->countryRegionCode = null;
        if (is_string($val) && preg_match('/^([A-Z]{2})_[A-Z0-9]+$/', $val, $matches) === 1) {
            $this->countryRegionCode = $val;
            $val = $matches[1];
        }
        $this->handleLexwareType($key, $val, $type);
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
        $properties = $this->getLexwareProperties($noNullValues);
        unset($properties['countryRegionCode']);

        return $properties;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getArray(bool $asStringValues = false, bool $dateAsStringValues = true, string $dateFormat = DateTime::RFC3339_EXTENDED): array {
        $result = $this->getLexwareArray($asStringValues, $dateAsStringValues, $dateFormat);
        if ($this->countryRegionCode !== null && isset($result['countryCode'])) {
            $result['countryCode'] = $this->countryRegionCode;
        }

        return $result;
    }
}
