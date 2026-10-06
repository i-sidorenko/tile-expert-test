<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Order;
use App\Tests\Support\KernelSoapClient;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class OrderSoapControllerTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
    }

    public function testWsdlIsServedWithAbsoluteLocation(): void
    {
        $this->client->request('GET', '/soap/orders');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'text/xml; charset=utf-8');
        self::assertStringContainsString('<soap:address location="http://localhost/soap/orders"/>', (string) $this->client->getResponse()->getContent());
    }

    public function testCreatesOrderFromRawEnvelope(): void
    {
        $response = $this->post((string) file_get_contents(__DIR__.'/../Fixtures/soap-create-order.xml'));

        self::assertResponseIsSuccessful();
        $xml = simplexml_load_string($response);
        $xml->registerXPathNamespace('o', 'urn:tile-expert:orders');
        $id = (int) $xml->xpath('//o:createOrderResponse/o:id')[0];
        self::assertSame(\sprintf('TE%08d', $id), (string) $xml->xpath('//o:createOrderResponse/o:number')[0]);

        $order = $this->em()->find(Order::class, $id);
        self::assertNotNull($order);
        self::assertSame('mario.rossi@example.com', $order->getEmail());
        self::assertSame('it', $order->getLocale());
        self::assertSame(1, $order->getPayType());
        self::assertCount(1, $order->getArticles());
        $article = $order->getArticles()->first();
        self::assertSame('59.99', $article->getPrice());
        self::assertSame('14.400', $article->getAmount());
        self::assertTrue($article->isSwimmingPool());
    }

    public function testWorksWithPhpSoapClient(): void
    {
        $this->client->request('GET', '/soap/orders');
        $wsdl = 'data://text/xml;base64,'.base64_encode((string) $this->client->getResponse()->getContent());
        $soap = KernelSoapClient::create($this->client, $wsdl);

        $result = $soap->createOrder([
            'name' => 'Ordine via SoapClient',
            'email' => 'soap@example.com',
            'client_name' => 'Luca',
            'locale' => 'it',
            'pay_type' => 0,
            'articles' => ['article' => [
                ['article_id' => 1, 'amount' => 2.88, 'price' => 10.5, 'weight' => 5, 'packaging_count' => 1.44, 'pallet' => 57.6, 'packaging' => 1.44],
                ['article_id' => 2, 'amount' => 1, 'price' => 3, 'weight' => 1, 'packaging_count' => 1, 'pallet' => 100, 'packaging' => 1, 'multiple_pallet' => 1],
            ]],
        ]);

        self::assertSame(1, $result->status);
        self::assertCount(2, $this->em()->find(Order::class, $result->id)->getArticles());
    }

    public function testValidationErrorsBecomeClientFault(): void
    {
        $envelope = str_replace(
            ['<ord:email>mario.rossi@example.com</ord:email>', '<ord:price>59.99</ord:price>'],
            ['<ord:email>not-an-email</ord:email>', '<ord:price>-1</ord:price>'],
            (string) file_get_contents(__DIR__.'/../Fixtures/soap-create-order.xml'),
        );

        $response = $this->post($envelope);

        self::assertResponseStatusCodeSame(500);
        self::assertStringContainsString('<faultcode>SOAP-ENV:Client</faultcode>', $response);
        self::assertStringContainsString('email: This value is not a valid email address.', $response);
        self::assertStringContainsString('articles[0].price', $response);
    }

    public function testSchemaViolationBecomesClientFaultInsteadOfFatalError(): void
    {
        $envelope = str_replace('<ord:pay_type>1</ord:pay_type>', '<ord:pay_type>abc</ord:pay_type>', (string) file_get_contents(__DIR__.'/../Fixtures/soap-create-order.xml'));

        $response = $this->post($envelope);

        self::assertResponseStatusCodeSame(500);
        self::assertStringContainsString("'abc' is not a valid value of the atomic type 'xs:int'", $response);
    }

    public function testMalformedXmlBecomesClientFault(): void
    {
        self::assertStringContainsString('Malformed XML', $this->post('<not-closed'));
        self::assertResponseStatusCodeSame(500);
    }

    private function post(string $xml): string
    {
        $this->client->request('POST', '/soap/orders', server: ['CONTENT_TYPE' => 'text/xml; charset=utf-8'], content: $xml);

        return (string) $this->client->getResponse()->getContent();
    }

    private function em(): EntityManagerInterface
    {
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $em->clear();

        return $em;
    }
}
