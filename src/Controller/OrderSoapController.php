<?php

declare(strict_types=1);

namespace App\Controller;

use App\Soap\OrderSoapService;
use App\Soap\SoapRequestValidator;
use OpenApi\Attributes as OA;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final readonly class OrderSoapController
{
    private const string XML = 'text/xml; charset=utf-8';

    public function __construct(
        private OrderSoapService $service,
        private SoapRequestValidator $validator,
        private UrlGeneratorInterface $urls,
        #[Autowire('%kernel.project_dir%/config/soap/orders.wsdl')]
        private string $wsdlPath,
    ) {
    }

    #[Route('/soap/orders', name: 'soap_orders_wsdl', methods: ['GET'])]
    #[OA\Get(summary: 'WSDL сервиса заказов')]
    #[OA\Tag(name: 'SOAP')]
    #[OA\Response(response: 200, description: 'WSDL', content: new OA\MediaType(mediaType: 'text/xml'))]
    public function wsdl(): Response
    {
        $location = $this->urls->generate('soap_orders', [], UrlGeneratorInterface::ABSOLUTE_URL);
        $wsdl = str_replace('http://localhost/soap/orders', htmlspecialchars($location, \ENT_XML1), (string) file_get_contents($this->wsdlPath));

        return new Response($wsdl, headers: ['Content-Type' => self::XML]);
    }

    #[Route('/soap/orders', name: 'soap_orders', methods: ['POST'])]
    #[OA\Post(summary: 'SOAP: создать заказ (операция createOrder)')]
    #[OA\Tag(name: 'SOAP')]
    #[OA\RequestBody(content: new OA\MediaType(mediaType: 'text/xml', schema: new OA\Schema(type: 'string', example: <<<'XML'
        <soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="urn:tile-expert:orders">
          <soapenv:Body>
            <ord:createOrderRequest>
              <ord:name>Ordine Marca Corona Arteseta</ord:name>
              <ord:email>mario.rossi@example.com</ord:email>
              <ord:client_name>Mario</ord:client_name>
              <ord:client_surname>Rossi</ord:client_surname>
              <ord:locale>it</ord:locale>
              <ord:pay_type>1</ord:pay_type>
              <ord:delivery_city>Milano</ord:delivery_city>
              <ord:articles>
                <ord:article>
                  <ord:article_id>628660</ord:article_id>
                  <ord:amount>14.4</ord:amount>
                  <ord:price>59.99</ord:price>
                  <ord:weight>23.5</ord:weight>
                  <ord:packaging_count>1.44</ord:packaging_count>
                  <ord:pallet>57.6</ord:pallet>
                  <ord:packaging>1.44</ord:packaging>
                </ord:article>
              </ord:articles>
            </ord:createOrderRequest>
          </soapenv:Body>
        </soapenv:Envelope>
        XML)))]
    #[OA\Response(response: 200, description: 'createOrderResponse: id, number, hash, status, create_date', content: new OA\MediaType(mediaType: 'text/xml'))]
    #[OA\Response(response: 500, description: 'SOAP Fault (например, Client: Validation failed ...)', content: new OA\MediaType(mediaType: 'text/xml'))]
    public function handle(Request $request): Response
    {
        $errors = $this->validator->validate($request->getContent());
        if ([] !== $errors) {
            return $this->fault('Client', 'Invalid request: '.implode('; ', $errors));
        }

        $server = new \SoapServer($this->wsdlPath, [
            'cache_wsdl' => \WSDL_CACHE_MEMORY,
            'features' => \SOAP_SINGLE_ELEMENT_ARRAYS,
            'encoding' => 'UTF-8',
        ]);
        $server->setObject($this->service);

        ob_start();
        try {
            $server->handle($request->getContent());
        } finally {
            $body = (string) ob_get_clean();
        }


        if (!headers_sent()) {
            header_remove();
        }

        $status = str_contains($body, ':Fault>') ? Response::HTTP_INTERNAL_SERVER_ERROR : Response::HTTP_OK;

        return new Response($body, $status, ['Content-Type' => self::XML]);
    }

    private function fault(string $code, string $message): Response
    {
        $xml = \sprintf(
            '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<SOAP-ENV:Envelope xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/"><SOAP-ENV:Body>'
            .'<SOAP-ENV:Fault><faultcode>SOAP-ENV:%s</faultcode><faultstring>%s</faultstring></SOAP-ENV:Fault>'
            .'</SOAP-ENV:Body></SOAP-ENV:Envelope>',
            $code,
            htmlspecialchars($message, \ENT_XML1),
        );

        return new Response($xml, Response::HTTP_INTERNAL_SERVER_ERROR, ['Content-Type' => self::XML]);
    }
}
