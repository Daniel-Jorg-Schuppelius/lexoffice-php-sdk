<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : WebhookSignatureTest.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

namespace Tests\API;

use CommonToolkit\Helper\Data\CryptoHelper;
use Lexoffice\API\WebhookSignature;
use PHPUnit\Framework\TestCase;

/**
 * Payload und Signatur sind Lexwares eigenes Beispiel
 * (developers.lexware.io/webhookSignature/public/sample_payload.json und
 * sample_signature_base64), signiert mit dem Schlüssel aus dem SDK.
 */
class WebhookSignatureTest extends TestCase {
    private const PAYLOAD = '{"organizationId":"5b46f90f-2783-489a-9019-1111ff968645","eventType":"contact.created","resourceId":"9bb7c7c5-c7f9-41c1-abf9-82023f08bc43","eventDate":"2018-07-03T17:11:21.348+02:00"}';

    private const SIGNATURE = 'UYgOJSXMjHbX9kPv5bp9dVD1JR3s4+nqCeye0hhmyeTIY5WW8wZx+Lo7ZGCVVnwOwAuqUmBUg6GK'
        . 'dyoexP5NTbzvw1uQZ7Sy2mTDk0uDGUru8ZjJYhen2B9SExXK4HkGxkp+FcVqP+EtVcaitY/mmFcl'
        . 'SiXK++c4SFD1xT/mXwVCdismat93l+QCijQ9pMCS/BfDZmL7Yz/hmt/aBibtaE4qngrqNG0qV41T'
        . 'DGnAKOhjVeAcHjPnrlOVIW72KMSaR7r/fVz3DAfjTwHbpaY0xeQWwL2l0M2LY1TXEwNNEbvsjsag'
        . 'hnkwfMX1kL/R3qLAMnXEn1yYDcG7j/5jqhgPH/AxY8WDFkoXegFW9n0wv7CparKUupG9VEZoj9SE'
        . 'gYMMxK1Z5mHwGRy2amAxX49Jz7zaPPp7+UQ3EW2GtGNkVtn1xYEOnmVFeaWfXYU5vIpFUktSprjo'
        . 'gizYJHFvWjkpHsRcDlKZlNZ99fhfeiEHVGU9SXZSCBsXD81b3ln1qmS16Q18tGz7x9qdTydy9P2p'
        . '15C2rEvr83YKgr08qW5VplCCxrTzFZtYIxJdJZvFGFMIQJw6r0wFXMHqcQSPMX8c6O7H+tZaRCoU'
        . 'mveglRXAxTOYnT2e7RtIc6cM4pgI9C+0tciFhVImjsveEkJelmRKSuSGmi+jaTizP4Rfwc8e6Gs=';

    public function test_lexware_sample_is_genuine(): void {
        $this->assertTrue(WebhookSignature::verify(self::PAYLOAD, self::SIGNATURE));
        $this->assertTrue(WebhookSignature::verify(self::PAYLOAD, ' ' . self::SIGNATURE . "\n"), 'Leerraum am Header-Rand zählt nicht');
    }

    public function test_changed_body_is_rejected(): void {
        $this->assertFalse(WebhookSignature::verify(str_replace('contact.created', 'contact.deleted', self::PAYLOAD), self::SIGNATURE));
    }

    public function test_reencoded_body_is_rejected(): void {
        $reencoded = json_encode(json_decode(self::PAYLOAD), JSON_PRETTY_PRINT);
        $this->assertIsString($reencoded);
        $this->assertFalse(WebhookSignature::verify($reencoded, self::SIGNATURE), 'Nur der rohe Body ist signiert');
    }

    public function test_missing_or_unreadable_signature_fails_closed(): void {
        $this->assertFalse(WebhookSignature::verify(self::PAYLOAD, null));
        $this->assertFalse(WebhookSignature::verify(self::PAYLOAD, ''));
        $this->assertFalse(WebhookSignature::verify(self::PAYLOAD, 'kein base64!'));
        $this->assertFalse(WebhookSignature::verify('', self::SIGNATURE));
    }

    public function test_unusable_key_fails_closed(): void {
        $this->assertFalse(WebhookSignature::verify(self::PAYLOAD, self::SIGNATURE, "-----BEGIN PUBLIC KEY-----\nkaputt\n-----END PUBLIC KEY-----"));
    }

    public function test_replacement_key_takes_precedence(): void {
        $pair = CryptoHelper::generateRsaKeyPair();
        $signature = CryptoHelper::rsaSign(self::PAYLOAD, $pair['private_key'], 'SHA512');

        $this->assertTrue(WebhookSignature::verify(self::PAYLOAD, $signature, $pair['public_key']));
        $this->assertFalse(WebhookSignature::verify(self::PAYLOAD, $signature), 'Der Lexware-Schlüssel kennt die fremde Signatur nicht');
        $this->assertTrue(WebhookSignature::verify(self::PAYLOAD, self::SIGNATURE, ''), 'Leerer Ersatzschlüssel heißt Lexware-Schlüssel');
    }
}
