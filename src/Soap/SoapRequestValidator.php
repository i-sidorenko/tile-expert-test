<?php

declare(strict_types=1);

namespace App\Soap;

final class SoapRequestValidator
{
    private const string SOAP_ENV = 'http://schemas.xmlsoap.org/soap/envelope/';
    private const string XSD = 'http://www.w3.org/2001/XMLSchema';

    private ?string $schema = null;

    public function __construct(private readonly string $wsdlPath)
    {
    }

    /**
     * @return list<string> ошибки; пустой список — запрос валиден
     */
    public function validate(string $xml): array
    {
        $previous = libxml_use_internal_errors(true);
        try {
            $envelope = new \DOMDocument();
            if ('' === trim($xml) || !$envelope->loadXML($xml, \LIBXML_NONET)) {
                return ['Malformed XML'];
            }

            $body = $envelope->getElementsByTagNameNS(self::SOAP_ENV, 'Body')->item(0);
            $payload = null;
            foreach (null === $body ? [] : $body->childNodes as $node) {
                if ($node instanceof \DOMElement) {
                    $payload = $node;
                    break;
                }
            }
            if (null === $payload) {
                return ['SOAP Body is empty'];
            }

            $document = new \DOMDocument();
            $document->appendChild($document->importNode($payload, true));
            libxml_clear_errors();

            if ($document->schemaValidateSource($this->schema())) {
                return [];
            }

            return array_values(array_unique(array_map(
                static fn (\LibXMLError $e): string => trim($e->message),
                libxml_get_errors(),
            )));
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    private function schema(): string
    {
        if (null !== $this->schema) {
            return $this->schema;
        }

        $wsdl = new \DOMDocument();
        $wsdl->load($this->wsdlPath, \LIBXML_NONET);
        $root = $wsdl->documentElement ?? throw new \LogicException('Empty WSDL');
        $schema = $wsdl->getElementsByTagNameNS(self::XSD, 'schema')->item(0) ?? throw new \LogicException('WSDL has no schema');

        $xsd = new \DOMDocument();
        /** @var \DOMElement $imported */
        $imported = $xsd->importNode($schema, true);
        $imported->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:tns', $root->getAttribute('targetNamespace'));
        $imported->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:xsd', self::XSD);
        $xsd->appendChild($imported);

        return $this->schema = (string) $xsd->saveXML();
    }
}
