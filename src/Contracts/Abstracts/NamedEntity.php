<?php
/*
 * Created on   : Fri Dec 25 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : NamedEntity.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

namespace Lexoffice\Contracts\Abstracts;

use APIToolkit\Contracts\Abstracts\NamedEntity as APIToolkitNamedEntity;
use Lexoffice\Contracts\Traits\LexwareEntityTrait;

/**
 * Basis aller Entities dieses SDK; das Verhalten beschreibt {@see LexwareEntityTrait}.
 */
abstract class NamedEntity extends APIToolkitNamedEntity {
    use LexwareEntityTrait;
}
