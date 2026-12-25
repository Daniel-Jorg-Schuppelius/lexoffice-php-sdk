<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : WebhookSignature.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

namespace Lexoffice\API;

use CommonToolkit\Helper\Data\CryptoHelper;
use InvalidArgumentException;

/**
 * Echtheit eines eingehenden Lexware-Webhooks: RSA-SHA512 über den rohen Body,
 * base64 im Header `X-Lxo-Signature`, geprüft mit dem öffentlichen Schlüssel
 * von Lexware. Ein gemeinsames Secret gibt es nicht.
 *
 * Geprüft wird der Body so, wie er ankam: Lexware signiert das kompakte JSON,
 * ein neu kodierter Body passt nicht mehr.
 *
 * Eine gültige Signatur sagt nur „von Lexware“. Der Schlüssel ist für alle
 * Organisationen derselbe, und der Body nennt weder Empfänger noch Einmalwert.
 * Der Abnehmer vergleicht deshalb die `organizationId` mit der seiner
 * Verbindung ({@see \Lexoffice\API\Endpoints\ProfileEndpoint::get()}) und
 * verwirft Wiederholungen, etwa über einen Hash des Bodys.
 */
final class WebhookSignature {
    public const HEADER = 'X-Lxo-Signature';

    /** https://developers.lexware.io/webhookSignature/public/public_key.pub (Stand 2026-12-19) */
    public const PUBLIC_KEY = <<<'PEM'
        -----BEGIN PUBLIC KEY-----
        MIICIjANBgkqhkiG9w0BAQEFAAOCAg8AMIICCgKCAgEAtCkZXZqT2zFRmA83KsBC
        tQSv9t+AaWiZpRWvzE4wiQEh0aHzNYkT/DlP419pngqoLxnqW9SsgWfKOG3utoEV
        z+Lru9odZntW/n/yaRK3f0AcMtuWs/Z1PZ4BbN/RlFYyqlPg0VfuAvZMAa+J9WAl
        Fuy0T4Y0EdO0d+EL8BpzSLqj3XLI+YuK4hUhlTOxHmdDtNUkugnT9b9khb+oPDmB
        3yxRP6Rmo2qo6waSc+pihCdOiZKzwA4fA1HT8DM54OaNQ4qd9NRf5uECijFlpQu6
        vZdW7Z+LZ8HTgGQVSsJdCzUtM1wiWOERrHvd8IpBMvUAvGM/qaJnAmwsEr4J/El4
        yCmur8wwYBtSUH0Xue42YysdmSS0pOMMUAAvr70HQMDHagYkErMtu6FAyAmPz8p/
        tAqJJpwAhxITbnc5WsmZOu0Ke255nXQ/2Go1TKv+45mSb7RLsvpmhVZ4nFByFt24
        vG6IwNReuLhJJL468jrdTpxyZRn0QqkxiQV7jDd9Dp1NVd/W3+n86Aos9LnJa+ut
        kN+jOOWmJdJjnQetJlbDVg3ex+XHVmCjiRYggCGPlpXVJwdEUNGzxhPGKjxmeiQT
        ahwFA9iHtwBw7yK5VfM/hA+JeF2FXYhTdehfClAQt1YCYXkgUEFxm9idRdBoCY6U
        bmFUXQLdi7tZyDor8Rxoq2MCAwEAAQ==
        -----END PUBLIC KEY-----
        PEM;

    /**
     * Fail closed: fehlende, unlesbare oder falsche Signatur und ein
     * unbrauchbarer Schlüssel ergeben false. `$publicKey` nur setzen, wenn
     * Lexware den Schlüssel wechselt und das SDK ihn noch nicht kennt; der Wert
     * kommt aus der Konfiguration, nie aus der Anfrage.
     */
    public static function verify(string $rawBody, ?string $signature, ?string $publicKey = null): bool {
        $signature = trim($signature ?? '');
        if ($rawBody === '' || $signature === '') {
            return false;
        }

        $publicKey = trim($publicKey ?? '');

        try {
            return CryptoHelper::rsaVerify($rawBody, $signature, $publicKey !== '' ? $publicKey : self::PUBLIC_KEY, 'SHA512');
        } catch (InvalidArgumentException) {
            return false;
        }
    }
}
