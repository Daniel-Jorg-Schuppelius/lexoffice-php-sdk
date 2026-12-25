<?php
/*
 * Created on   : Wed Jul 29 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : PagedEndpointAbstract.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

namespace Lexoffice\Contracts\Abstracts;

use APIToolkit\API\Pagination\OffsetPage;
use APIToolkit\Contracts\Abstracts\API\PagedEndpointAbstract as APIToolkitPagedEndpointAbstract;

/**
 * Basis für Endpoints mit seitenweiser Suche.
 *
 * Lexoffice adressiert Seiten nullbasiert über page/size und erlaubt maximal
 * 250 Einträge je Seite; searchAll() kommt aus dem api-toolkit.
 */
abstract class PagedEndpointAbstract extends APIToolkitPagedEndpointAbstract {
    public const MAX_PAGE_SIZE = 250;

    /**
     * @param array<string, mixed> $queryParams
     * @param array<string, mixed> $options
     */
    abstract public function search(array $queryParams = [], array $options = []): NamedPage;

    /**
     * Ob eine weitere Seite folgt, sagen `last`/`totalPages` der Antwort — die
     * Zahl der Einträge taugt dafür nicht, weil Lexware kleinere Seiten liefern
     * darf. Mehr als 10 000 Treffer lehnt Lexware mit einem Fehler ab; dann den
     * Zeitraum eingrenzen.
     *
     * @param array<string, mixed> $queryParams
     * @param array<string, mixed> $options
     */
    protected function loadPage(array $queryParams, int $pageSize, array $options): OffsetPage {
        $result = $this->search($queryParams, $options);
        $page = $queryParams['page'] ?? static::FIRST_PAGE;

        return new OffsetPage($result->getValues(), last: !$result->hasNextPage(is_int($page) ? $page : static::FIRST_PAGE, $pageSize));
    }

    /**
     * Lexware speichert `&`, `<` und `>` HTML-kodiert und vergleicht Suchtexte in
     * dieser Form — bei Kontakten, Belegen und Belegliste, nicht bei den übrigen
     * Endpunkten. Bereits kodierte Texte bleiben unverändert.
     *
     * @param array<string, mixed> $queryParams
     * @return array<string, mixed>
     */
    protected static function encodeSearchTexts(array $queryParams): array {
        return array_map(
            static fn (mixed $value): mixed => is_string($value)
                ? htmlspecialchars($value, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8', false)
                : $value,
            $queryParams
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function pageQueryParams(int $page, int $pageSize): array {
        return ['page' => $page, 'size' => $pageSize];
    }

    /**
     * @param array<string, mixed> $queryParams
     * @param array<string, mixed> $options
     * @return array<int, mixed>
     */
    protected function pageItems(array $queryParams, array $options): array {
        return $this->search($queryParams, $options)->getValues();
    }
}
