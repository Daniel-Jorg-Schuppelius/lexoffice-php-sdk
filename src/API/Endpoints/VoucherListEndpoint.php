<?php
/*
 * Created on   : Sun Oct 06 2024
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : VoucherListEndpoint.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

namespace Lexoffice\API\Endpoints;

use APIToolkit\Entities\ID;
use InvalidArgumentException;
use Lexoffice\Contracts\Abstracts\PagedEndpointAbstract;
use Lexoffice\Contracts\Interfaces\API\SearchableEndpointInterface;
use Lexoffice\Entities\VoucherList\{VoucherListPage, Vouchers};
use RuntimeException;

class VoucherListEndpoint extends PagedEndpointAbstract implements SearchableEndpointInterface {
    protected string $endpoint = 'voucherlist';

    /**
     * Alle Belege, über sämtliche Seiten gelesen (eine Anfrage je 250 Belege).
     * Ab 10 000 Belegen lehnt Lexware ab; dann {@see searchAll()} je Zeitraum.
     *
     * @throws RuntimeException wenn Lexware vor der angekündigten letzten Seite endet
     */
    public function get(?ID $id = null): Vouchers {
        self::logDebug('Getting all vouchers');

        return new Vouchers(iterator_to_array($this->searchAll(['voucherType' => 'any', 'voucherStatus' => 'any'], self::MAX_PAGE_SIZE), false));
    }

    public function search(array $queryParams = [], array $options = []): VoucherListPage {
        if (!isset($queryParams['voucherType'])) {
            self::logErrorAndThrow(InvalidArgumentException::class, 'voucherType is required in $queryParams');
        } elseif (!isset($queryParams['voucherStatus'])) {
            self::logErrorAndThrow(InvalidArgumentException::class, 'voucherStatus is required in $queryParams');
        }

        self::logDebug('Searching voucher list', ['queryParams' => $queryParams]);

        return self::logDebugWithTimer(
            fn () => VoucherListPage::fromJson(parent::getContents(self::encodeSearchTexts($queryParams), $options)),
            'Voucher list search completed'
        );
    }
}
