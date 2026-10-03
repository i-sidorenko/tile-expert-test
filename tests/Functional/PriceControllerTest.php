<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class PriceControllerTest extends WebTestCase
{
    public function testReturnsPriceInRequiredFormat(): void
    {
        $client = self::createClient();
        $client->request('GET', '/api/price', [
            'factory' => 'marca-corona',
            'collection' => 'arteseta',
            'article' => 'k263-arteseta-camoscio-s000628660',
        ]);

        self::assertResponseIsSuccessful();
        self::assertJsonStringEqualsJsonString(
            '{"price": 59.99, "factory": "marca-corona", "collection": "arteseta", "article": "k263-arteseta-camoscio-s000628660"}',
            (string) $client->getResponse()->getContent(),
        );
    }

    public function testUnknownProductReturns404(): void
    {
        $client = self::createClient();
        $client->request('GET', '/api/price', ['factory' => 'marca-corona', 'collection' => 'arteseta', 'article' => 'unknown']);

        self::assertResponseStatusCodeSame(404);
        self::assertStringContainsString('was not found', json_decode((string) $client->getResponse()->getContent(), true)['detail']);
    }

    public function testInvalidParametersReturn400(): void
    {
        $client = self::createClient();
        $client->request('GET', '/api/price', ['factory' => '../etc/passwd', 'collection' => 'arteseta']);

        self::assertResponseStatusCodeSame(400);
        $violations = array_column(json_decode((string) $client->getResponse()->getContent(), true)['violations'], 'propertyPath');
        self::assertEqualsCanonicalizing(['factory', 'article'], $violations);
    }
}
