<?php

namespace VerifySpeed\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use VerifySpeed\EncryptionTool;

class EncryptionToolTest extends TestCase
{
    private const SERVER_KEY = 'test-server-key';

    private string $originalTimeZone;

    protected function setUp(): void
    {
        $this->originalTimeZone = date_default_timezone_get();
    }

    protected function tearDown(): void
    {
        date_default_timezone_set($this->originalTimeZone);
    }

    public static function timeZones(): array
    {
        return [
            'UTC' => ['UTC'],
            'east of UTC' => ['Asia/Baghdad'],
            'west of UTC' => ['America/New_York'],
        ];
    }

    #[DataProvider('timeZones')]
    public function testDecryptsFreshTokenInAnyDefaultTimeZone(string $timeZone): void
    {
        date_default_timezone_set($timeZone);
        $issuedAt = time();

        $result = EncryptionTool::verifyVerificationToken(self::createToken($issuedAt), self::SERVER_KEY);

        $this->assertSame('+9647701234567', $result->getPhoneNumber());
        $this->assertSame('sms-otp', $result->getMethodName());
        $this->assertSame('verification-key', $result->getVerificationKey());
        $this->assertSame($issuedAt, $result->getDateOfVerification()->getTimestamp());
    }

    #[DataProvider('timeZones')]
    public function testRejectsTenMinuteOldTokenInAnyDefaultTimeZone(string $timeZone): void
    {
        date_default_timezone_set($timeZone);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('The verification token has expired');

        EncryptionTool::verifyVerificationToken(self::createToken(time() - 600), self::SERVER_KEY);
    }

    /**
     * Builds a token the way the API does: Base64 of a 16-byte IV followed by the
     * AES-256-CBC ciphertext, with the date written in UTC and no time zone marker.
     */
    private static function createToken(int $issuedAt): string
    {
        $payload = implode('|', [
            '+9647701234567',
            gmdate('m/d/Y H:i:s', $issuedAt),
            'sms-otp',
            'verification-key',
        ]);
        $iv = random_bytes(16);
        $key = hash('sha256', self::SERVER_KEY, true);

        return base64_encode($iv . openssl_encrypt($payload, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv));
    }
}
