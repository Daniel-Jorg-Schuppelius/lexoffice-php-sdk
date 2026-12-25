<?php
/*
 * Created on   : Sun Jul 26 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : UnitPriceTest.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

namespace Tests\Entities\Documents;

use CommonToolkit\Enums\CurrencyCode;
use Lexoffice\Entities\Articles\Price;
use Lexoffice\Entities\Documents\UnitPrice;
use PHPUnit\Framework\TestCase;

class UnitPriceTest extends TestCase {
    public function test_derives_net_from_gross(): void {
        $price = new UnitPrice([
            'currency' => 'EUR',
            'grossAmount' => 11.90,
            'taxRatePercentage' => 19.0,
        ]);

        $this->assertSame('10.00', $price->getNetAmount()?->getAmount());
        $this->assertSame('11.90', $price->getGrossAmount()?->getAmount());
    }

    public function test_derives_gross_from_net(): void {
        $price = new UnitPrice([
            'currency' => 'EUR',
            'netAmount' => 10.00,
            'taxRatePercentage' => 19.0,
        ]);

        $this->assertSame('11.90', $price->getGrossAmount()?->getAmount());
        $this->assertSame('10.00', $price->getNetAmount()?->getAmount());
    }

    /**
     * Ohne Steuersatz wird nichts abgeleitet (bis v1.3.2 galten dann 0 %) und
     * der Preis ist ungültig, weil Lexware den Satz verlangt.
     */
    public function test_amount_without_tax_rate_derives_nothing(): void {
        $net = new UnitPrice(['currency' => 'EUR', 'netAmount' => 10.00]);
        $this->assertSame('10.00', $net->getNetAmount()?->getAmount());
        $this->assertNull($net->getGrossAmount());
        $this->assertNull($net->getTaxRatePercentage());
        $this->assertFalse($net->isValid());

        $gross = new UnitPrice(['currency' => 'EUR', 'grossAmount' => 10.00]);
        $this->assertNull($gross->getNetAmount());
        $this->assertSame('10.00', $gross->getGrossAmount()?->getAmount());
    }

    /**
     * Regression: getCurrency() griff auf eine uninitialisierte Property zu,
     * wenn die Antwort kein Währungsfeld enthielt.
     */
    public function test_currency_falls_back_to_euro(): void {
        $price = new UnitPrice(['netAmount' => 10.00, 'taxRatePercentage' => 19.0]);

        $this->assertSame(CurrencyCode::Euro, $price->getCurrency());
        $this->assertSame('11.90', $price->getGrossAmount()?->getAmount());
    }

    /** Bis v1.3.2 wurde ein leerer Preis zu 0,00 netto und brutto. */
    public function test_empty_price_has_no_amounts(): void {
        $price = new UnitPrice([]);

        $this->assertNull($price->getNetAmount());
        $this->assertNull($price->getGrossAmount());
        $this->assertSame([], $price->toArray());
        $this->assertSame(CurrencyCode::Euro, $price->getCurrency());
    }

    /**
     * lexoffice-04: Lexware führt Einzelpreise mit bis zu vier Nachkommastellen.
     * Vorher wurden aus 10 000 Stück zu 0,0125 € 100,00 € statt 125,00 €.
     */
    public function test_unit_price_keeps_four_decimals(): void {
        $price = new UnitPrice(['currency' => 'EUR', 'netAmount' => 0.0125, 'grossAmount' => 15.946, 'taxRatePercentage' => 19.0]);

        $this->assertSame('0.0125', $price->getNetAmount()?->getAmount());
        $this->assertSame('125.0000', $price->getNetAmount()->times(10000)->getAmount());
        $this->assertSame('15.9460', $price->getGrossAmount()?->getAmount());
        $this->assertSame('0.0049', (new UnitPrice(['netAmount' => 0.0049]))->getNetAmount()?->getAmount());
        $this->assertSame('-1.2345', (new UnitPrice(['netAmount' => -1.2345]))->getNetAmount()?->getAmount());
    }

    /** Die Ableitung rechnet ebenso genau; glatte Beträge bleiben zweistellig. */
    public function test_derived_unit_price_keeps_four_decimals(): void {
        $this->assertSame('0.0149', (new UnitPrice(['netAmount' => 0.0125, 'taxRatePercentage' => 19.0]))->getGrossAmount()?->getAmount());
        $this->assertSame('13.4034', (new UnitPrice(['grossAmount' => 15.95, 'taxRatePercentage' => 19.0]))->getNetAmount()?->getAmount());
        $this->assertSame('10.00', (new UnitPrice(['grossAmount' => 11.90, 'taxRatePercentage' => 19.0]))->getNetAmount()?->getAmount());
    }

    public function test_article_price_keeps_four_decimals(): void {
        $price = new Price(['netPrice' => 0.0049, 'grossPrice' => 61.90, 'leadingPrice' => 'NET', 'taxRate' => 19]);

        $this->assertSame('0.0049', $price->getNetPrice()?->getAmount());
        $this->assertSame('61.90', $price->getGrossPrice()?->getAmount());
        $this->assertSame(0.0049, $price->toArray()['netPrice']);
    }

    /**
     * Netto → brutto → netto muss auf den Ausgangswert zurückführen; die
     * Ableitung läuft über Money und rundet damit wie das Lesen.
     */
    public function test_round_trip_stays_stable(): void {
        foreach ([19.0, 7.0, 0.0] as $rate) {
            foreach ([0.01, 9.99, 10.00, 123.45, 9999.99] as $net) {
                $gross = (new UnitPrice([
                    'currency' => 'EUR',
                    'netAmount' => $net,
                    'taxRatePercentage' => $rate,
                ]))->getGrossAmount()?->toFloat();

                $back = new UnitPrice([
                    'currency' => 'EUR',
                    'grossAmount' => $gross,
                    'taxRatePercentage' => $rate,
                ]);

                $this->assertEqualsWithDelta(
                    $net,
                    $back->getNetAmount()?->toFloat(),
                    0.01,
                    "netto $net bei $rate %"
                );
            }
        }
    }
}
