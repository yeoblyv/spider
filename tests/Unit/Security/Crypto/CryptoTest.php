<?php

declare(strict_types=1);

namespace Tests\Unit\Security\Crypto;

use PHPUnit\Framework\TestCase;
use Spider\Security\Crypto\Crypto;
use Spider\Security\Crypto\CryptoException;
use Spider\Security\Crypto\KeyRing;

final class CryptoTest extends TestCase
{
    /** @param array<int, string>|null $keys */
    private function crypto(int $currentVersion = 1, ?array $keys = null): Crypto
    {
        $keys ??= [1 => str_repeat('a', 32)];

        return new Crypto(new KeyRing($keys, $currentVersion));
    }

    public function test_encrypted_data_decrypts_back_to_the_original_plaintext(): void
    {
        $crypto = $this->crypto();

        $ciphertext = $crypto->encrypt('secret payload');

        self::assertSame('secret payload', $crypto->decrypt($ciphertext));
    }

    public function test_ciphertext_is_not_the_plaintext_and_is_base64(): void
    {
        $crypto = $this->crypto();

        $ciphertext = $crypto->encrypt('secret payload');

        self::assertStringNotContainsString('secret payload', $ciphertext);
        self::assertNotFalse(base64_decode($ciphertext, true));
    }

    public function test_two_encryptions_of_the_same_plaintext_differ(): void
    {
        $crypto = $this->crypto();

        self::assertNotSame($crypto->encrypt('same'), $crypto->encrypt('same'));
    }

    public function test_decrypting_under_the_wrong_context_fails(): void
    {
        $crypto = $this->crypto();
        $ciphertext = $crypto->encrypt('secret payload', 'context-a');

        $this->expectException(CryptoException::class);
        $crypto->decrypt($ciphertext, 'context-b');
    }

    public function test_a_tampered_ciphertext_fails_to_decrypt(): void
    {
        $crypto = $this->crypto();
        $ciphertext = $crypto->encrypt('secret payload');
        $raw = base64_decode($ciphertext, true);
        $tampered = base64_encode(substr($raw, 0, -1) . chr(ord(substr($raw, -1)) ^ 1));

        $this->expectException(CryptoException::class);
        $crypto->decrypt($tampered);
    }

    public function test_malformed_ciphertext_is_rejected(): void
    {
        $crypto = $this->crypto();

        $this->expectException(CryptoException::class);
        $crypto->decrypt('not valid base64 or too short');
    }

    public function test_decrypting_with_an_unknown_key_version_fails(): void
    {
        $crypto = $this->crypto(currentVersion: 1, keys: [1 => str_repeat('a', 32)]);
        $ciphertext = $crypto->encrypt('secret payload');

        // A different KeyRing that never had version 1 — simulates a fully retired key.
        $otherCrypto = $this->crypto(currentVersion: 2, keys: [2 => str_repeat('b', 32)]);

        $this->expectException(CryptoException::class);
        $otherCrypto->decrypt($ciphertext);
    }

    public function test_rotation_keeps_old_ciphertext_decryptable_under_the_new_key_version(): void
    {
        $keys = [1 => str_repeat('a', 32), 2 => str_repeat('b', 32)];
        $before = $this->crypto(currentVersion: 1, keys: $keys);
        $ciphertext = $before->encrypt('secret payload');

        $after = $this->crypto(currentVersion: 2, keys: $keys);

        self::assertSame('secret payload', $after->decrypt($ciphertext));
    }

    public function test_a_valid_signature_verifies(): void
    {
        $crypto = $this->crypto();

        $signature = $crypto->sign('message');

        self::assertTrue($crypto->verify('message', $signature));
    }

    public function test_verification_fails_for_a_different_message(): void
    {
        $crypto = $this->crypto();
        $signature = $crypto->sign('message');

        self::assertFalse($crypto->verify('a different message', $signature));
    }

    public function test_verification_fails_for_garbage_input(): void
    {
        $crypto = $this->crypto();

        self::assertFalse($crypto->verify('message', 'not a real signature'));
    }

    public function test_a_signature_from_a_retired_key_version_fails_to_verify(): void
    {
        $signed = $this->crypto(currentVersion: 1, keys: [1 => str_repeat('a', 32)]);
        $signature = $signed->sign('message');

        $withoutThatVersion = $this->crypto(currentVersion: 2, keys: [2 => str_repeat('b', 32)]);

        self::assertFalse($withoutThatVersion->verify('message', $signature));
    }

    public function test_hmac_is_deterministic_and_verifiable(): void
    {
        $crypto = $this->crypto();

        $mac = $crypto->hmac('message');

        self::assertSame($mac, $crypto->hmac('message'));
        self::assertTrue($crypto->hmacVerify('message', $mac));
    }

    public function test_hmac_verify_fails_for_a_wrong_mac(): void
    {
        $crypto = $this->crypto();

        self::assertFalse($crypto->hmacVerify('message', 'v1:' . str_repeat('0', 64)));
        self::assertFalse($crypto->hmacVerify('message', str_repeat('0', 64)));
    }

    public function test_hmac_names_the_key_version(): void
    {
        $mac = $this->crypto(7, [7 => str_repeat('a', 32)])->hmac('message');

        self::assertMatchesRegularExpression('/^v7:[0-9a-f]{64}$/', $mac);
        self::assertLessThanOrEqual(80, strlen($mac));
    }

    public function test_hmac_candidates_cover_every_key_current_first(): void
    {
        $old = $this->crypto(1, [1 => str_repeat('a', 32)]);
        $ring = $this->crypto(2, [1 => str_repeat('a', 32), 2 => str_repeat('b', 32)]);

        $candidates = $ring->hmacCandidates('message');

        self::assertCount(2, $candidates);
        self::assertStringStartsWith('v2:', $candidates[0]);
        self::assertSame($old->hmac('message'), $candidates[1]);
    }

    public function test_a_mac_made_with_a_previous_key_still_verifies(): void
    {
        $mac = $this->crypto(1, [1 => str_repeat('a', 32)])->hmac('message');

        self::assertTrue($this->crypto(2, [1 => str_repeat('a', 32), 2 => str_repeat('b', 32)])->hmacVerify('message', $mac));
        self::assertFalse($this->crypto(2, [2 => str_repeat('b', 32)])->hmacVerify('message', $mac));
    }

    public function test_a_tampered_or_relabelled_mac_fails(): void
    {
        $crypto = $this->crypto(2, [1 => str_repeat('a', 32), 2 => str_repeat('b', 32)]);
        $mac = $crypto->hmac('message');

        self::assertFalse($crypto->hmacVerify('message', substr($mac, 0, -1) . ($mac[-1] === '0' ? '1' : '0')));
        self::assertFalse($crypto->hmacVerify('message', 'v1:' . substr($mac, 3)));
        self::assertFalse($crypto->hmacVerify('message', 'v9:' . substr($mac, 3)));
    }
}
