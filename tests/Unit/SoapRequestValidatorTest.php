<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Soap\SoapRequestValidator;
use PHPUnit\Framework\TestCase;

final class SoapRequestValidatorTest extends TestCase
{
    private SoapRequestValidator $validator;
    private string $envelope;

    protected function setUp(): void
    {
        $this->validator = new SoapRequestValidator(__DIR__.'/../../config/soap/orders.wsdl');
        $this->envelope = (string) file_get_contents(__DIR__.'/../Fixtures/soap-create-order.xml');
    }

    public function testValidEnvelope(): void
    {
        self::assertSame([], $this->validator->validate($this->envelope));
    }

    public function testTypeMismatch(): void
    {
        $errors = $this->validator->validate(str_replace('<ord:amount>14.4</ord:amount>', '<ord:amount>many</ord:amount>', $this->envelope));

        self::assertCount(1, $errors);
        self::assertStringContainsString('amount', $errors[0]);
    }

    public function testMissingRequiredElement(): void
    {
        $errors = $this->validator->validate(str_replace('<ord:locale>it</ord:locale>', '', $this->envelope));

        self::assertNotEmpty($errors);
    }

    public function testEmptyAndMalformed(): void
    {
        self::assertSame(['Malformed XML'], $this->validator->validate(''));
        self::assertSame(['Malformed XML'], $this->validator->validate('<a>'));
        self::assertSame(['SOAP Body is empty'], $this->validator->validate('<e:Envelope xmlns:e="http://schemas.xmlsoap.org/soap/envelope/"><e:Body/></e:Envelope>'));
    }
}
