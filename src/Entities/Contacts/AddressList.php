<?php
/*
 * Created on   : Sun Oct 06 2024
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : AddressList.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

namespace Lexoffice\Entities\Contacts;

use APIToolkit\Contracts\Abstracts\NamedValues;
use APIToolkit\Entities\Common\Address;
use Lexoffice\Entities\Address as LexwareAddress;
use Psr\Log\LoggerInterface;

/**
 * @extends NamedValues<Address>
 */
class AddressList extends NamedValues {
    /**
     * @param mixed $data
     */
    public function __construct($data = null, ?LoggerInterface $logger = null) {
        $this->valueClassName = Address::class;
        parent::__construct($data, $logger);
    }

    /**
     * Gelieferte Anschriften werden zu {@see LexwareAddress}; angenommen wird
     * weiterhin jede Anschrift des api-toolkit.
     *
     * @return array<int, Address>
     */
    protected function validateData(mixed $data): array {
        if (is_array($data)) {
            $data = array_map(static fn (mixed $item): mixed => is_array($item) ? new LexwareAddress($item, self::$logger) : $item, $data);
        }

        return parent::validateData($data);
    }
}
