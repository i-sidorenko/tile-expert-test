<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Symfony\Bundle\FrameworkBundle\KernelBrowser;

/**
 * Настоящий \SoapClient (по нашему WSDL), но запросы уходят не в сеть, а в ядро Symfony.
 */
final class KernelSoapClient extends \SoapClient
{
    private KernelBrowser $browser;

    public static function create(KernelBrowser $browser, string $wsdl): self
    {
        $client = new self($wsdl, ['trace' => true, 'exceptions' => true, 'cache_wsdl' => \WSDL_CACHE_NONE, 'features' => \SOAP_SINGLE_ELEMENT_ARRAYS]);
        $client->browser = $browser;

        return $client;
    }

    public function __doRequest(string $request, string $location, string $action, int $version, bool $oneWay = false, ?string $uriParserClass = null): string
    {
        $this->browser->request('POST', '/soap/orders', server: ['CONTENT_TYPE' => 'text/xml; charset=utf-8', 'HTTP_SOAPACTION' => $action], content: $request);

        return (string) $this->browser->getResponse()->getContent();
    }
}
