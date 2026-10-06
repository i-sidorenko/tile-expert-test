<?php

declare(strict_types=1);

namespace App\Soap;

use App\Order\Create\CreatedOrder;
use App\Order\Create\CreateOrderInput;
use App\Order\Create\OrderCreator;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Exception\PartialDenormalizationException;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final readonly class OrderSoapService
{
    public function __construct(
        private DenormalizerInterface $denormalizer,
        private ValidatorInterface $validator,
        private OrderCreator $creator,
    ) {
    }

    /**
     *
     * @param \stdClass $request
     * @return array{id: int, number: string, hash: string, status: int, create_date: string}
     * @throws \SoapFault
     * @throws ExceptionInterface
     */
    public function createOrder(\stdClass $request): array
    {
        $data = self::toArray($request);
        $data['articles'] = $data['articles']['article'] ?? [];

        try {
            $input = $this->denormalizer->denormalize($data, CreateOrderInput::class, 'xml', [
                DenormalizerInterface::COLLECT_DENORMALIZATION_ERRORS => true,
            ]);
        } catch (PartialDenormalizationException $e) {
            throw new \SoapFault('Client', 'Invalid request: '.implode('; ', array_map(
                static fn ($error) => $error->getPath().': '.$error->getMessage(),
                $e->getErrors(),
            )));
        }

        $violations = $this->validator->validate($input);
        if (\count($violations) > 0) {
            $messages = [];
            foreach ($violations as $violation) {
                $messages[] = $violation->getPropertyPath().': '.$violation->getMessage();
            }
            throw new \SoapFault('Client', 'Validation failed: '.implode('; ', $messages));
        }

        $created = CreatedOrder::fromOrder($this->creator->create($input));

        return [
            'id' => $created->id,
            'number' => $created->number,
            'hash' => $created->hash,
            'status' => $created->status,
            'create_date' => $created->createDate,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function toArray(\stdClass $object): array
    {
        $result = [];
        foreach (get_object_vars($object) as $key => $value) {
            $result[$key] = match (true) {
                $value instanceof \stdClass => self::toArray($value),
                \is_array($value) => array_map(static fn ($v) => $v instanceof \stdClass ? self::toArray($v) : $v, $value),
                \is_bool($value) => $value ? 'true' : 'false',
                null === $value => null,
                default => (string) $value,
            };
        }

        return $result;
    }
}
