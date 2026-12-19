#!/usr/bin/env php
<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : extract-api-reference.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

/**
 * Zieht aus der HTML-Referenz von Lexware Feldtabellen, Filterparameter,
 * Anfragen, Ereignistypen und den jüngsten Changelog-Eintrag nach
 * docs/lexware-api-reference.json. tests/API/ApiReferenceCoverageTest.php
 * prüft das SDK gegen diese Datei; `git diff` zeigt, was sich in der Doku
 * geändert hat. Lexware veröffentlicht kein OpenAPI, und die Postman-Sammlung
 * hinkt der Referenz hinterher.
 *
 * Aufruf: php tools/extract-api-reference.php [Pfad-oder-URL der Referenz]
 */
const SOURCE = 'https://developers.lexware.io/docs/';
const TARGET = __DIR__ . '/../docs/lexware-api-reference.json';

$input = $argv[1] ?? SOURCE;
$html = @file_get_contents($input);
if ($html === false || $html === '') {
    fwrite(STDERR, "Referenz nicht lesbar: {$input}\n");
    exit(1);
}

libxml_use_internal_errors(true);
$dom = new DOMDocument;
$dom->loadHTML('<?xml encoding="UTF-8">' . $html);
libxml_clear_errors();
$xpath = new DOMXPath($dom);

function text(DOMNode $node): string {
    return trim((string) preg_replace('/\s+/u', ' ', str_replace("\u{00A0}", ' ', $node->textContent)));
}

/** Name und Typ stehen in getrennten Elementen derselben Zelle; textContent klebte sie zusammen. */
function cellText(DOMNode $cell): string {
    $parts = [];
    foreach ((new DOMXPath($cell->ownerDocument))->query('.//text()', $cell) as $node) {
        $parts[] = $node->nodeValue;
    }
    return trim((string) preg_replace('/\s+/u', ' ', str_replace("\u{00A0}", ' ', implode(' ', $parts))));
}

/** @return list<string> */
function cells(DOMNode $row): array {
    $out = [];
    foreach ($row->childNodes as $cell) {
        if ($cell instanceof DOMElement && in_array($cell->nodeName, ['td', 'th'], true)) {
            $out[] = cellText($cell);
        }
    }
    return $out;
}

/**
 * Beschriftung ist ein Absatz, der mit Fettdruck beginnt und sonst keinen
 * eigenen Fließtext hat („**Files Details**“ samt Warnkasten); „**Note** that …“ nicht.
 */
function captionOf(DOMElement $paragraph): ?string {
    $caption = null;
    foreach ($paragraph->childNodes as $child) {
        if ($child instanceof DOMText) {
            if (trim(str_replace("\u{00A0}", ' ', $child->nodeValue ?? '')) !== '') {
                return null;
            }
            continue;
        }
        if ($caption === null) {
            if (!($child instanceof DOMElement) || $child->nodeName !== 'strong') {
                return null;
            }
            $caption = text($child);
        }
    }
    return $caption;
}

/** @return list<list<string>> */
function rows(DOMElement $table): array {
    $out = [];
    foreach ((new DOMXPath($table->ownerDocument))->query('.//tr', $table) as $row) {
        $out[] = cells($row);
    }
    return $out;
}

$properties = [];
$parameters = [];
$eventTypes = [];
$path = [1 => '', 2 => '', 3 => '', 4 => ''];
$caption = '';

foreach ($xpath->query('//h1|//h2|//h3|//h4|//p[strong]|//table') as $node) {
    /** @var DOMElement $node */
    if (preg_match('/^h([1-4])$/', $node->nodeName, $m) === 1) {
        $level = (int) $m[1];
        $path[$level] = text($node);
        for ($i = $level + 1; $i <= 4; $i++) {
            $path[$i] = '';
        }
        $caption = '';
        continue;
    }
    if ($node->nodeName === 'p') {
        $caption = captionOf($node) ?? $caption;
        continue;
    }

    $rows = rows($node);
    $head = $rows[0] ?? [];
    $title = implode(' > ', array_filter([$path[1], $path[2], $path[3], $path[4], $caption], fn (string $part) => $part !== ''));
    $first = static fn (array $row): string => explode(' ', $row[0] ?? '')[0];

    if (($head[0] ?? '') === 'Resource' && ($head[1] ?? '') === 'Event type') {
        foreach (array_slice($rows, 1) as $row) {
            if (($row[1] ?? '') !== '') {
                $eventTypes[] = $row[1];
            }
        }
        continue;
    }
    // Anlegen und Pflichtfelder sind Teilmengen der lesenden Tabellen.
    if (($head[0] ?? '') !== 'Property' || ($head[1] ?? '') !== 'Description' || str_starts_with($path[2], 'Create ')) {
        if (str_starts_with($head[0] ?? '', 'Parameter') && $title !== '') {
            $parameters[$title] = array_values(array_filter(array_map($first, array_slice($rows, 1))));
        }
        continue;
    }
    if (isset($properties[$title])) {
        fwrite(STDERR, "Zwei Feldtabellen unter demselben Titel, Gliederung der Referenz prüfen: {$title}\n");
        exit(1);
    }
    $properties[$title] = array_values(array_filter(array_map($first, array_slice($rows, 1))));
}

$plain = text($dom->documentElement);
preg_match_all('#\b(GET|POST|PUT|DELETE|PATCH) (?:\{resourceurl\})?(/v1/\S+)#', $plain, $matches, PREG_SET_ORDER);
$requests = [];
foreach ($matches as [, $method, $url]) {
    $requests[] = $method . ' ' . preg_replace('/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/', '{id}', $url);
}
$requests = array_values(array_unique($requests));
sort($requests);

preg_match('/API Changes (\d{2}\.\d{2}\.\d{4} - [^.]+\.)/', $plain, $latest);

$reference = [
    'source' => SOURCE,
    'retrieved' => date('Y-m-d'),
    'latestChange' => $latest[1] ?? null,
    'requests' => $requests,
    'eventTypes' => array_values(array_unique($eventTypes)),
    'properties' => $properties,
    'parameters' => $parameters,
];

file_put_contents(TARGET, json_encode($reference, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
printf("%d Anfragen, %d Ereignistypen, %d Feldtabellen, %d Parametertabellen -> %s\n", count($requests), count($reference['eventTypes']), count($properties), count($parameters), realpath(TARGET));
