<?php

namespace VerifySpeed\Tests;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use VerifySpeed\VerifySpeed;

class VerifySpeedTest extends TestCase
{
    /** @var array<int, array{request: \Psr\Http\Message\RequestInterface}> */
    private array $sent = [];

    protected function setUp(): void
    {
        VerifySpeed::setServerKey('test-server-key');
    }

    protected function tearDown(): void
    {
        self::setHttpClient(null);
    }

    #[DataProvider('acceptedOtpCodes')]
    public function testValidateOtpSendsCodeToApi(string $code): void
    {
        $this->respondWith(['succeed' => true, 'token' => 'token']);

        $result = VerifySpeed::validateOtp($code, 'verification-key');

        $this->assertTrue($result->getSucceed());
        $this->assertCount(1, $this->sent);
        $this->assertSame(
            ['code' => $code, 'verificationKey' => 'verification-key'],
            json_decode((string) $this->sent[0]['request']->getBody(), true)
        );
    }

    public static function acceptedOtpCodes(): array
    {
        return ['5 digits' => ['12345'], '6 digits' => ['123456']];
    }

    public function testValidateOtpRejectsCodeLongerThanSixCharacters(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('OTP code must be at most 6 characters');

        VerifySpeed::validateOtp('1234567', 'verification-key');
    }

    public function testCreateVerificationWorksWithoutClientIp(): void
    {
        $this->respondWith(['methodName' => 'sms-otp', 'verificationKey' => 'key']);

        $result = VerifySpeed::createVerification('sms-otp', language: 'en', phoneNumber: '+9647701234567');

        $this->assertSame('key', $result->getVerificationKey());
        $this->assertCreateRequestSent();
    }

    public function testCreateVerificationStillAcceptsClientIpButDoesNotSendIt(): void
    {
        $this->respondWith(['methodName' => 'sms-otp', 'verificationKey' => 'key']);

        VerifySpeed::createVerification('sms-otp', '203.0.113.7', 'en', '+9647701234567');

        $this->assertCreateRequestSent();
    }

    private function assertCreateRequestSent(): void
    {
        $this->assertCount(1, $this->sent);
        $request = $this->sent[0]['request'];
        $this->assertSame('test-server-key', $request->getHeaderLine('server-key'));
        $this->assertFalse($request->hasHeader('client-ipv4-address'));
        $this->assertSame(
            ['methodName' => 'sms-otp', 'language' => 'en', 'phoneNumber' => '+9647701234567'],
            json_decode((string) $request->getBody(), true)
        );
    }

    private function respondWith(array $body): void
    {
        $stack = HandlerStack::create(new MockHandler([new Response(200, [], json_encode($body))]));
        $stack->push(Middleware::history($this->sent));
        self::setHttpClient(new Client(['handler' => $stack, 'base_uri' => 'https://api.example.test/v1/']));
    }

    /** The SDK keeps its HTTP client private, so tests swap it to avoid real requests. */
    private static function setHttpClient(?Client $client): void
    {
        (new \ReflectionClass(VerifySpeed::class))->setStaticPropertyValue('httpClient', $client);
    }
}
