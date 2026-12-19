<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : ResourceID.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

namespace Lexoffice\Entities\EventSubscriptions;

use Lexoffice\Contracts\Abstracts\UuidID;
use Psr\Log\LoggerInterface;

/** ID der Ressource, die ein Webhook meldet; welche es ist, sagt der Ereignistyp. */
class ResourceID extends UuidID {
    /**
     * @param mixed $data
     */
    public function __construct($data = null, ?LoggerInterface $logger = null) {
        $this->entityName = 'resourceId';
        parent::__construct($data, $logger);
    }
}
