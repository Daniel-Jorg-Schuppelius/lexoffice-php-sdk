<?php
/*
 * Created on   : Fri Dec 25 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : EndpointRequestCoverageTest.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

namespace Tests\API;

use APIToolkit\Contracts\Interfaces\NamedEntityInterface;
use APIToolkit\Entities\ID;
use APIToolkit\Exceptions\NotAllowedException;
use FilesystemIterator;
use GuzzleHttp\Psr7\Response;
use Lexoffice\API\Client;
use Lexoffice\Entities\Files\File;
use Lexoffice\Entities\Vouchers\VoucherID;
use PHPUnit\Framework\Attributes\DataProvider;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;
use SplFileInfo;
use Tests\Contracts\TransportTestCase;
use Throwable;

/**
 * Gegenrichtung zu {@see ApiReferenceCoverageTest}: jede Anfrage, die ein
 * Endpunkt sendet, steht in docs/lexware-api-reference.json oder ist hier mit
 * Grund als nicht dokumentiert geführt.
 */
class EndpointRequestCoverageTest extends TransportTestCase {
    private const REFERENCE = __DIR__ . '/../../docs/lexware-api-reference.json';
    private const ENDPOINT_DIR = __DIR__ . '/../../src/API/Endpoints';
    private const ID = 'e9066f04-8cc7-4616-93f8-ac9ecc8479c8';

    /** Anfrage => Grund */
    private const UNDOCUMENTED = [
        'POST delivery-notes/{id}/sendmail' => 'nur in der Postman-Sammlung von Lexware, siehe docs/NOTES.md',
    ];

    /**
     * @return array<string, array{class-string, string}>
     */
    public static function endpointMethods(): array {
        $methods = [];
        /** @var SplFileInfo $file */
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(self::ENDPOINT_DIR, FilesystemIterator::SKIP_DOTS)) as $file) {
            $class = 'Lexoffice\\API\\Endpoints\\' . str_replace('/', '\\', substr($file->getPathname(), strlen(self::ENDPOINT_DIR) + 1, -4));
            if (!class_exists($class)) {
                continue;
            }
            $reflection = new ReflectionClass($class);
            foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                // searchAll() läuft über search().
                if ($method->isStatic() || $method->isConstructor() || $method->getName() === 'searchAll'
                    || !str_starts_with($method->getDeclaringClass()->getName(), 'Lexoffice\\')) {
                    continue;
                }
                $methods["{$reflection->getShortName()}::{$method->getName()}"] = [$class, $method->getName()];
            }
        }
        ksort($methods);

        return $methods;
    }

    /**
     * lexoffice-11: `PUT event-subscriptions/{id}` gab es nur im SDK.
     *
     * @param class-string $class
     */
    #[DataProvider('endpointMethods')]
    public function test_every_request_is_documented(string $class, string $method): void {
        $this->handler->append(new Response(418, [], '{}'));
        $reflection = new ReflectionMethod($class, $method);

        try {
            $reflection->invokeArgs(
                (new ReflectionClass($class))->newInstance($this->client()),
                array_map($this->argument(...), $reflection->getParameters())
            );
        } catch (NotAllowedException) {
            $this->assertSame(0, $this->requestCount());

            return;
        } catch (Throwable $e) {
            $this->assertGreaterThan(0, $this->requestCount(), "Keine Anfrage gesendet: {$e->getMessage()}");
        }

        $request = $this->lastRequest();
        $path = str_replace([Client::DEFAULT_BASE_URL . '/v1/', self::ID], ['', '{id}'], (string) $request->getUri()->withQuery(''));

        $this->assertContains("{$request->getMethod()} {$path}", [...self::documentedRequests(), ...array_keys(self::UNDOCUMENTED)]);
    }

    private function argument(ReflectionParameter $parameter): mixed {
        $type = $parameter->getType();
        $name = $type instanceof ReflectionNamedType ? $type->getName() : '';

        return match (true) {
            $name === ID::class => new ID(self::ID),
            $name === VoucherID::class => new VoucherID(self::ID),
            $name === File::class => new File(['filePath' => __FILE__, 'fileName' => 'beleg.pdf']),
            $name === NamedEntityInterface::class => $this->validEntity(),
            $parameter->getName() === 'queryParams' => ['voucherType' => 'any', 'voucherStatus' => 'any', 'voucherNumber' => 'RE1'],
            $parameter->isOptional() => $parameter->getDefaultValue(),
            $name === 'array' => ['kunde@example.org'],
            default => sys_get_temp_dir(),
        };
    }

    private function validEntity(): NamedEntityInterface {
        $entity = $this->createStub(NamedEntityInterface::class);
        $entity->method('isValid')->willReturn(true);
        $entity->method('toArray')->willReturn([]);

        return $entity;
    }

    /**
     * @return list<string>
     */
    private static function documentedRequests(): array {
        $json = file_get_contents(self::REFERENCE);
        self::assertIsString($json);
        $reference = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($reference);
        self::assertIsArray($reference['requests'] ?? null);

        $requests = [];
        foreach ($reference['requests'] as $request) {
            self::assertIsString($request);
            [$method, $url] = explode(' ', $request, 2);
            $path = (string) preg_replace(['#^/v1/#', '#\{\w+\}#'], ['', '{id}'], rtrim(substr($url, 0, strcspn($url, '?[')), '.'));
            $requests[] = "{$method} {$path}";
        }

        return $requests;
    }
}
