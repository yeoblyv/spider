<?php

declare(strict_types=1);

namespace Tests\Unit\Compliance;

use PHPUnit\Framework\TestCase;
use Spider\Compliance\FieldEncrypter;
use Spider\Compliance\Pii;
use Spider\Security\Crypto\CryptoInterface;

/** A DTO with a mix of #[Pii]-tagged and untagged properties, for exercising FieldEncrypter's attribute scan. */
final class PiiTaggedEntity
{
    #[Pii]
    public string $email = 'test@example.com';

    #[Pii]
    public ?string $phone = null;

    public string $name = 'John Doe';
}

final class FieldEncrypterTest extends TestCase
{
    public function test_it_encrypts_only_pii_properties(): void
    {
        $crypto = $this->createMock(CryptoInterface::class);
        $crypto->expects($this->once())
            ->method('encrypt')
            ->with('test@example.com')
            ->willReturn('encrypted_test@example.com');

        $encrypter = new FieldEncrypter($crypto);
        $entity = new PiiTaggedEntity();

        $encrypter->encrypt($entity);

        self::assertSame('encrypted_test@example.com', $entity->email);
        // $phone is #[Pii] but null, and $name isn't tagged at all — neither is passed to encrypt().
        self::assertNull($entity->phone);
        self::assertSame('John Doe', $entity->name);
    }

    public function test_it_decrypts_only_pii_properties(): void
    {
        $crypto = $this->createMock(CryptoInterface::class);
        $crypto->expects($this->once())
            ->method('decrypt')
            ->with('encrypted_test@example.com')
            ->willReturn('test@example.com');

        $encrypter = new FieldEncrypter($crypto);
        $entity = new PiiTaggedEntity();
        $entity->email = 'encrypted_test@example.com';

        $encrypter->decrypt($entity);

        self::assertSame('test@example.com', $entity->email);
        self::assertNull($entity->phone);
        self::assertSame('John Doe', $entity->name);
    }
}
