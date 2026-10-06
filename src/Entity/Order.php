<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\OrderRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Ignore;

#[ORM\Entity(repositoryClass: OrderRepository::class)]
#[ORM\Table(name: 'orders', options: ['comment' => 'Хранит информацию о заказах'])]
#[ORM\UniqueConstraint(name: 'uniq_orders_hash', columns: ['hash'])]
#[ORM\UniqueConstraint(name: 'uniq_orders_number', columns: ['number'])]
#[ORM\Index(name: 'idx_orders_user', columns: ['user_id'])]
#[ORM\Index(name: 'idx_orders_token', columns: ['token'])]
#[ORM\Index(name: 'idx_orders_email', columns: ['email'])]
#[ORM\Index(name: 'idx_orders_delivery_country', columns: ['delivery_country'])]
#[ORM\Index(name: 'idx_orders_create_date_status', columns: ['create_date', 'status'])]
#[ORM\HasLifecycleCallbacks]
class Order
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::INTEGER, options: ['unsigned' => true])]
    private ?int $id = null;

    #[ORM\Column(type: Types::STRING, length: 32, options: ['fixed' => true, 'comment' => 'hash заказа'])]
    private string $hash;

    #[ORM\Column(type: Types::INTEGER, nullable: true, options: ['unsigned' => true, 'comment' => 'ID пользователя (users.id)'])]
    private ?int $userId = null;

    #[ORM\Column(type: Types::STRING, length: 64, options: ['comment' => 'уникальный хеш пользователя'])]
    private string $token;

    #[ORM\Column(type: Types::STRING, length: 10, nullable: true, options: ['comment' => 'Номер заказа'])]
    private ?string $number = null;

    #[ORM\Column(type: Types::SMALLINT, options: ['unsigned' => true, 'default' => 1, 'comment' => 'Статус заказа'])]
    private int $status = 1;

    #[ORM\Column(type: Types::STRING, length: 254, nullable: true, options: ['comment' => 'контактный E-mail'])]
    private ?string $email = null;

    #[ORM\Column(type: Types::SMALLINT, options: ['unsigned' => true, 'default' => 0, 'comment' => 'Частное лицо или плательщик НДС'])]
    private int $vatType = 0;

    #[ORM\Column(type: Types::STRING, length: 100, nullable: true, options: ['comment' => 'НДС-номер'])]
    private ?string $vatNumber = null;

    #[ORM\Column(type: Types::STRING, length: 50, nullable: true, options: ['comment' => 'Индивидуальный налоговый номер налогоплательщика'])]
    private ?string $taxNumber = null;

    #[ORM\Column(type: Types::SMALLINT, nullable: true, options: ['unsigned' => true, 'comment' => 'Процент скидки (0..100)'])]
    private ?int $discount = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 2, nullable: true, options: ['comment' => 'Стоимость доставки'])]
    private ?string $delivery = null;

    #[ORM\Column(type: Types::SMALLINT, options: ['unsigned' => true, 'default' => 0, 'comment' => 'Тип доставки: 0 - адрес клиента, 1 - адрес склада'])]
    private int $deliveryType = 0;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true, options: ['comment' => 'Минимальный срок доставки'])]
    private ?\DateTimeImmutable $deliveryTimeMin = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true, options: ['comment' => 'Максимальный срок доставки'])]
    private ?\DateTimeImmutable $deliveryTimeMax = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true, options: ['comment' => 'Минимальный срок доставки подтверждённый производителем'])]
    private ?\DateTimeImmutable $deliveryTimeConfirmMin = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true, options: ['comment' => 'Максимальный срок доставки подтверждённый производителем'])]
    private ?\DateTimeImmutable $deliveryTimeConfirmMax = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true, options: ['comment' => 'Минимальный срок доставки при быстрой оплате'])]
    private ?\DateTimeImmutable $deliveryTimeFastPayMin = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true, options: ['comment' => 'Максимальный срок доставки при быстрой оплате'])]
    private ?\DateTimeImmutable $deliveryTimeFastPayMax = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true, options: ['comment' => 'Прошлый минимальный срок доставки'])]
    private ?\DateTimeImmutable $deliveryOldTimeMin = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true, options: ['comment' => 'Прошлый максимальный срок доставки'])]
    private ?\DateTimeImmutable $deliveryOldTimeMax = null;

    #[ORM\Column(type: Types::STRING, length: 20, nullable: true, options: ['comment' => 'Почтовый индекс доставки'])]
    private ?string $deliveryIndex = null;

    #[ORM\Column(type: Types::INTEGER, nullable: true, options: ['unsigned' => true, 'comment' => 'ID страны доставки'])]
    private ?int $deliveryCountry = null;

    #[ORM\Column(type: Types::STRING, length: 50, nullable: true, options: ['comment' => 'Регион доставки'])]
    private ?string $deliveryRegion = null;

    #[ORM\Column(type: Types::STRING, length: 200, nullable: true, options: ['comment' => 'Город доставки'])]
    private ?string $deliveryCity = null;

    #[ORM\Column(type: Types::STRING, length: 300, nullable: true, options: ['comment' => 'Адрес доставки'])]
    private ?string $deliveryAddress = null;

    #[ORM\Column(type: Types::STRING, length: 200, nullable: true, options: ['comment' => 'Дом/строение'])]
    private ?string $deliveryBuilding = null;

    #[ORM\Column(type: Types::STRING, length: 20, nullable: true, options: ['comment' => 'Телефонный код страны'])]
    private ?string $deliveryPhoneCode = null;

    #[ORM\Column(type: Types::STRING, length: 20, nullable: true, options: ['comment' => 'Телефон получателя'])]
    private ?string $deliveryPhone = null;

    #[ORM\Column(type: Types::SMALLINT, nullable: true, options: ['unsigned' => true, 'comment' => 'Пол клиента'])]
    private ?int $sex = null;

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true, options: ['comment' => 'Имя клиента'])]
    private ?string $clientName = null;

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true, options: ['comment' => 'Фамилия клиента'])]
    private ?string $clientSurname = null;

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true, options: ['comment' => 'Название компании'])]
    private ?string $companyName = null;

    #[ORM\Column(type: Types::SMALLINT, options: ['unsigned' => true, 'comment' => 'Выбранный тип оплаты'])]
    private int $payType;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true, options: ['comment' => 'Дата до которой действует текущая цена заказа'])]
    private ?\DateTimeImmutable $payDateExecution = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true, options: ['comment' => 'Дата сдвига предполагаемого расчета доставки'])]
    private ?\DateTimeImmutable $offsetDate = null;

    #[ORM\Column(type: Types::SMALLINT, nullable: true, options: ['unsigned' => true, 'comment' => 'тип причина сдвига сроков 1 - каникулы на фабрике, 2 - фабрика уточняет сроки пр-ва, 3 - другое'])]
    private ?int $offsetReason = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true, options: ['comment' => 'Предполагаемая дата поставки'])]
    private ?\DateTimeImmutable $proposedDate = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true, options: ['comment' => 'Предполагаемая дата отгрузки'])]
    private ?\DateTimeImmutable $shipDate = null;

    #[ORM\Column(type: Types::STRING, length: 50, nullable: true, options: ['comment' => 'Номер треккинга'])]
    private ?string $trackingNumber = null;

    #[ORM\Column(type: Types::STRING, length: 100, nullable: true, options: ['comment' => 'Имя менеджера сопровождающего заказ'])]
    private ?string $managerName = null;

    #[ORM\Column(type: Types::STRING, length: 254, nullable: true, options: ['comment' => 'Email менеджера сопровождающего заказ'])]
    private ?string $managerEmail = null;

    #[ORM\Column(type: Types::STRING, length: 20, nullable: true, options: ['comment' => 'Телефон менеджера сопровождающего заказ'])]
    private ?string $managerPhone = null;

    #[ORM\Column(type: Types::STRING, length: 50, nullable: true, options: ['comment' => 'Название транспортной компании'])]
    private ?string $carrierName = null;

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true, options: ['comment' => 'Контактные данные транспортной компании'])]
    private ?string $carrierContactData = null;

    #[ORM\Column(type: Types::STRING, length: 5, options: ['comment' => 'локаль из которой был оформлен заказ'])]
    private string $locale;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 6, options: ['default' => '1.000000', 'comment' => 'курс на момент оплаты'])]
    private string $curRate = '1.000000';

    #[ORM\Column(type: Types::STRING, length: 3, options: ['fixed' => true, 'default' => 'EUR', 'comment' => 'валюта при которой был оформлен заказ (ISO 4217)'])]
    private string $currency = 'EUR';

    #[ORM\Column(type: Types::STRING, length: 3, options: ['default' => 'm', 'comment' => 'ед. изм. в которой был оформлен заказ'])]
    private string $measure = 'm';

    #[ORM\Column(type: Types::STRING, length: 200, options: ['comment' => 'Название заказа'])]
    private string $name;

    #[ORM\Column(type: Types::STRING, length: 1000, nullable: true, options: ['comment' => 'Дополнительная информация'])]
    private ?string $description = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, options: ['default' => 'CURRENT_TIMESTAMP', 'comment' => 'Дата создания'])]
    private \DateTimeImmutable $createDate;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true, options: ['comment' => 'Дата изменения'])]
    private ?\DateTimeImmutable $updateDate = null;

    /** @var array<string, mixed>|null */
    #[ORM\Column(type: Types::JSON, nullable: true, options: ['comment' => 'Данные склада: адрес, название, часы работы'])]
    private ?array $warehouseData = null;

    #[ORM\Column(type: Types::SMALLINT, options: ['unsigned' => true, 'default' => 1, 'comment' => 'Шаг оформления заказа'])]
    private int $step = 1;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => true, 'comment' => 'Адреса плательщика и получателя совпадают'])]
    private bool $addressEqual = true;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => false, 'comment' => 'Запрашивался ли счет на банковский перевод'])]
    private bool $bankTransferRequested = false;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => false, 'comment' => 'Если true то заказ отправлен в работу'])]
    private bool $acceptPay = false;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true, options: ['comment' => 'Конечная дата согласования сроков поставки'])]
    private ?\DateTimeImmutable $cancelDate = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 3, nullable: true, options: ['comment' => 'Общий вес брутто заказа, кг'])]
    private ?string $weightGross = null;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => false, 'comment' => 'Оставлен отзыв по коллекциям в заказе'])]
    private bool $productReview = false;

    #[ORM\Column(type: Types::SMALLINT, nullable: true, options: ['unsigned' => true, 'comment' => 'Метка зеркала на котором создается заказ'])]
    private ?int $mirror = null;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => false, 'comment' => 'метка массовой обработки'])]
    private bool $process = false;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true, options: ['comment' => 'Фактическая дата поставки'])]
    private ?\DateTimeImmutable $factDate = null;

    #[ORM\Column(type: Types::SMALLINT, nullable: true, options: ['unsigned' => true, 'comment' => 'Фиксирует вход клиента на страницу отзыва и последующие клики'])]
    private ?int $entranceReview = null;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => false, 'comment' => 'Если true, то оплату посчитать в евро'])]
    private bool $paymentEuro = false;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => false, 'comment' => 'установлена спец цена по заказу'])]
    private bool $specPrice = false;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => false, 'comment' => 'Показывать спец. сообщение'])]
    private bool $showMsg = false;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 2, nullable: true, options: ['comment' => 'Стоимость доставки в евро'])]
    private ?string $deliveryPriceEuro = null;

    #[ORM\Column(type: Types::INTEGER, nullable: true, options: ['unsigned' => true, 'comment' => 'ID адреса плательщика'])]
    private ?int $addressPayer = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true, options: ['comment' => 'Расчетная дата поставки'])]
    private ?\DateTimeImmutable $sendingDate = null;

    #[ORM\Column(type: Types::SMALLINT, options: ['unsigned' => true, 'default' => 0, 'comment' => 'Тип расчета: 0 - ручной, 1 - автоматический'])]
    private int $deliveryCalculateType = 0;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true, options: ['comment' => 'Дата полной оплаты заказа'])]
    private ?\DateTimeImmutable $fullPaymentDate = null;

    #[ORM\Column(type: Types::TEXT, nullable: true, options: ['comment' => 'Реквизиты банка для возврата средств'])]
    private ?string $bankDetails = null;

    #[ORM\Column(type: Types::STRING, length: 30, nullable: true, options: ['comment' => 'Квартира/офис'])]
    private ?string $deliveryApartmentOffice = null;

    /** @var Collection<int, OrderArticle> */
    #[ORM\OneToMany(targetEntity: OrderArticle::class, mappedBy: 'order', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['id' => 'ASC'])]
    private Collection $articles;

    public function __construct(string $token, string $name, string $locale, int $payType)
    {
        $this->hash = bin2hex(random_bytes(16));
        $this->token = $token;
        $this->name = $name;
        $this->locale = $locale;
        $this->payType = $payType;
        $this->createDate = new \DateTimeImmutable();
        $this->articles = new ArrayCollection();
    }

    public function assignNumber(): void
    {
        if (null === $this->id) {
            throw new \LogicException('Order must be persisted before a number can be assigned.');
        }
        $this->number ??= \sprintf('TE%08d', $this->id);
    }

    #[ORM\PreUpdate]
    public function touch(): void
    {
        $this->updateDate = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getHash(): string
    {
        return $this->hash;
    }

    public function getUserId(): ?int
    {
        return $this->userId;
    }

    public function setUserId(?int $userId): static
    {
        $this->userId = $userId;

        return $this;
    }
    #[Ignore]
    public function getToken(): string
    {
        return $this->token;
    }

    public function setToken(string $token): static
    {
        $this->token = $token;

        return $this;
    }

    public function getNumber(): ?string
    {
        return $this->number;
    }

    public function setNumber(?string $number): static
    {
        $this->number = $number;

        return $this;
    }

    public function getStatus(): int
    {
        return $this->status;
    }

    public function setStatus(int $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): static
    {
        $this->email = $email;

        return $this;
    }

    public function getVatType(): int
    {
        return $this->vatType;
    }

    public function setVatType(int $vatType): static
    {
        $this->vatType = $vatType;

        return $this;
    }

    public function getVatNumber(): ?string
    {
        return $this->vatNumber;
    }

    public function setVatNumber(?string $vatNumber): static
    {
        $this->vatNumber = $vatNumber;

        return $this;
    }

    public function getTaxNumber(): ?string
    {
        return $this->taxNumber;
    }

    public function setTaxNumber(?string $taxNumber): static
    {
        $this->taxNumber = $taxNumber;

        return $this;
    }

    public function getDiscount(): ?int
    {
        return $this->discount;
    }

    public function setDiscount(?int $discount): static
    {
        $this->discount = $discount;

        return $this;
    }

    public function getDelivery(): ?string
    {
        return $this->delivery;
    }

    public function setDelivery(?string $delivery): static
    {
        $this->delivery = $delivery;

        return $this;
    }

    public function getDeliveryType(): int
    {
        return $this->deliveryType;
    }

    public function setDeliveryType(int $deliveryType): static
    {
        $this->deliveryType = $deliveryType;

        return $this;
    }

    public function getDeliveryTimeMin(): ?\DateTimeImmutable
    {
        return $this->deliveryTimeMin;
    }

    public function setDeliveryTimeMin(?\DateTimeImmutable $deliveryTimeMin): static
    {
        $this->deliveryTimeMin = $deliveryTimeMin;

        return $this;
    }

    public function getDeliveryTimeMax(): ?\DateTimeImmutable
    {
        return $this->deliveryTimeMax;
    }

    public function setDeliveryTimeMax(?\DateTimeImmutable $deliveryTimeMax): static
    {
        $this->deliveryTimeMax = $deliveryTimeMax;

        return $this;
    }

    public function getDeliveryTimeConfirmMin(): ?\DateTimeImmutable
    {
        return $this->deliveryTimeConfirmMin;
    }

    public function setDeliveryTimeConfirmMin(?\DateTimeImmutable $deliveryTimeConfirmMin): static
    {
        $this->deliveryTimeConfirmMin = $deliveryTimeConfirmMin;

        return $this;
    }

    public function getDeliveryTimeConfirmMax(): ?\DateTimeImmutable
    {
        return $this->deliveryTimeConfirmMax;
    }

    public function setDeliveryTimeConfirmMax(?\DateTimeImmutable $deliveryTimeConfirmMax): static
    {
        $this->deliveryTimeConfirmMax = $deliveryTimeConfirmMax;

        return $this;
    }

    public function getDeliveryTimeFastPayMin(): ?\DateTimeImmutable
    {
        return $this->deliveryTimeFastPayMin;
    }

    public function setDeliveryTimeFastPayMin(?\DateTimeImmutable $deliveryTimeFastPayMin): static
    {
        $this->deliveryTimeFastPayMin = $deliveryTimeFastPayMin;

        return $this;
    }

    public function getDeliveryTimeFastPayMax(): ?\DateTimeImmutable
    {
        return $this->deliveryTimeFastPayMax;
    }

    public function setDeliveryTimeFastPayMax(?\DateTimeImmutable $deliveryTimeFastPayMax): static
    {
        $this->deliveryTimeFastPayMax = $deliveryTimeFastPayMax;

        return $this;
    }

    public function getDeliveryOldTimeMin(): ?\DateTimeImmutable
    {
        return $this->deliveryOldTimeMin;
    }

    public function setDeliveryOldTimeMin(?\DateTimeImmutable $deliveryOldTimeMin): static
    {
        $this->deliveryOldTimeMin = $deliveryOldTimeMin;

        return $this;
    }

    public function getDeliveryOldTimeMax(): ?\DateTimeImmutable
    {
        return $this->deliveryOldTimeMax;
    }

    public function setDeliveryOldTimeMax(?\DateTimeImmutable $deliveryOldTimeMax): static
    {
        $this->deliveryOldTimeMax = $deliveryOldTimeMax;

        return $this;
    }

    public function getDeliveryIndex(): ?string
    {
        return $this->deliveryIndex;
    }

    public function setDeliveryIndex(?string $deliveryIndex): static
    {
        $this->deliveryIndex = $deliveryIndex;

        return $this;
    }

    public function getDeliveryCountry(): ?int
    {
        return $this->deliveryCountry;
    }

    public function setDeliveryCountry(?int $deliveryCountry): static
    {
        $this->deliveryCountry = $deliveryCountry;

        return $this;
    }

    public function getDeliveryRegion(): ?string
    {
        return $this->deliveryRegion;
    }

    public function setDeliveryRegion(?string $deliveryRegion): static
    {
        $this->deliveryRegion = $deliveryRegion;

        return $this;
    }

    public function getDeliveryCity(): ?string
    {
        return $this->deliveryCity;
    }

    public function setDeliveryCity(?string $deliveryCity): static
    {
        $this->deliveryCity = $deliveryCity;

        return $this;
    }

    public function getDeliveryAddress(): ?string
    {
        return $this->deliveryAddress;
    }

    public function setDeliveryAddress(?string $deliveryAddress): static
    {
        $this->deliveryAddress = $deliveryAddress;

        return $this;
    }

    public function getDeliveryBuilding(): ?string
    {
        return $this->deliveryBuilding;
    }

    public function setDeliveryBuilding(?string $deliveryBuilding): static
    {
        $this->deliveryBuilding = $deliveryBuilding;

        return $this;
    }

    public function getDeliveryPhoneCode(): ?string
    {
        return $this->deliveryPhoneCode;
    }

    public function setDeliveryPhoneCode(?string $deliveryPhoneCode): static
    {
        $this->deliveryPhoneCode = $deliveryPhoneCode;

        return $this;
    }

    public function getDeliveryPhone(): ?string
    {
        return $this->deliveryPhone;
    }

    public function setDeliveryPhone(?string $deliveryPhone): static
    {
        $this->deliveryPhone = $deliveryPhone;

        return $this;
    }

    public function getSex(): ?int
    {
        return $this->sex;
    }

    public function setSex(?int $sex): static
    {
        $this->sex = $sex;

        return $this;
    }

    public function getClientName(): ?string
    {
        return $this->clientName;
    }

    public function setClientName(?string $clientName): static
    {
        $this->clientName = $clientName;

        return $this;
    }

    public function getClientSurname(): ?string
    {
        return $this->clientSurname;
    }

    public function setClientSurname(?string $clientSurname): static
    {
        $this->clientSurname = $clientSurname;

        return $this;
    }

    public function getCompanyName(): ?string
    {
        return $this->companyName;
    }

    public function setCompanyName(?string $companyName): static
    {
        $this->companyName = $companyName;

        return $this;
    }

    public function getPayType(): int
    {
        return $this->payType;
    }

    public function setPayType(int $payType): static
    {
        $this->payType = $payType;

        return $this;
    }

    public function getPayDateExecution(): ?\DateTimeImmutable
    {
        return $this->payDateExecution;
    }

    public function setPayDateExecution(?\DateTimeImmutable $payDateExecution): static
    {
        $this->payDateExecution = $payDateExecution;

        return $this;
    }

    public function getOffsetDate(): ?\DateTimeImmutable
    {
        return $this->offsetDate;
    }

    public function setOffsetDate(?\DateTimeImmutable $offsetDate): static
    {
        $this->offsetDate = $offsetDate;

        return $this;
    }

    public function getOffsetReason(): ?int
    {
        return $this->offsetReason;
    }

    public function setOffsetReason(?int $offsetReason): static
    {
        $this->offsetReason = $offsetReason;

        return $this;
    }

    public function getProposedDate(): ?\DateTimeImmutable
    {
        return $this->proposedDate;
    }

    public function setProposedDate(?\DateTimeImmutable $proposedDate): static
    {
        $this->proposedDate = $proposedDate;

        return $this;
    }

    public function getShipDate(): ?\DateTimeImmutable
    {
        return $this->shipDate;
    }

    public function setShipDate(?\DateTimeImmutable $shipDate): static
    {
        $this->shipDate = $shipDate;

        return $this;
    }

    public function getTrackingNumber(): ?string
    {
        return $this->trackingNumber;
    }

    public function setTrackingNumber(?string $trackingNumber): static
    {
        $this->trackingNumber = $trackingNumber;

        return $this;
    }

    public function getManagerName(): ?string
    {
        return $this->managerName;
    }

    public function setManagerName(?string $managerName): static
    {
        $this->managerName = $managerName;

        return $this;
    }

    public function getManagerEmail(): ?string
    {
        return $this->managerEmail;
    }

    public function setManagerEmail(?string $managerEmail): static
    {
        $this->managerEmail = $managerEmail;

        return $this;
    }

    public function getManagerPhone(): ?string
    {
        return $this->managerPhone;
    }

    public function setManagerPhone(?string $managerPhone): static
    {
        $this->managerPhone = $managerPhone;

        return $this;
    }

    public function getCarrierName(): ?string
    {
        return $this->carrierName;
    }

    public function setCarrierName(?string $carrierName): static
    {
        $this->carrierName = $carrierName;

        return $this;
    }

    public function getCarrierContactData(): ?string
    {
        return $this->carrierContactData;
    }

    public function setCarrierContactData(?string $carrierContactData): static
    {
        $this->carrierContactData = $carrierContactData;

        return $this;
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function setLocale(string $locale): static
    {
        $this->locale = $locale;

        return $this;
    }

    public function getCurRate(): string
    {
        return $this->curRate;
    }

    public function setCurRate(string $curRate): static
    {
        $this->curRate = $curRate;

        return $this;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function setCurrency(string $currency): static
    {
        $this->currency = $currency;

        return $this;
    }

    public function getMeasure(): string
    {
        return $this->measure;
    }

    public function setMeasure(string $measure): static
    {
        $this->measure = $measure;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getCreateDate(): \DateTimeImmutable
    {
        return $this->createDate;
    }

    public function setCreateDate(\DateTimeImmutable $createDate): static
    {
        $this->createDate = $createDate;

        return $this;
    }

    public function getUpdateDate(): ?\DateTimeImmutable
    {
        return $this->updateDate;
    }

    public function setUpdateDate(?\DateTimeImmutable $updateDate): static
    {
        $this->updateDate = $updateDate;

        return $this;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getWarehouseData(): ?array
    {
        return $this->warehouseData;
    }

    /**
     * @param array<string, mixed>|null $warehouseData
     */
    public function setWarehouseData(?array $warehouseData): static
    {
        $this->warehouseData = $warehouseData;

        return $this;
    }

    public function getStep(): int
    {
        return $this->step;
    }

    public function setStep(int $step): static
    {
        $this->step = $step;

        return $this;
    }

    public function isAddressEqual(): bool
    {
        return $this->addressEqual;
    }

    public function setAddressEqual(bool $addressEqual): static
    {
        $this->addressEqual = $addressEqual;

        return $this;
    }

    public function isBankTransferRequested(): bool
    {
        return $this->bankTransferRequested;
    }

    public function setBankTransferRequested(bool $bankTransferRequested): static
    {
        $this->bankTransferRequested = $bankTransferRequested;

        return $this;
    }

    public function isAcceptPay(): bool
    {
        return $this->acceptPay;
    }

    public function setAcceptPay(bool $acceptPay): static
    {
        $this->acceptPay = $acceptPay;

        return $this;
    }

    public function getCancelDate(): ?\DateTimeImmutable
    {
        return $this->cancelDate;
    }

    public function setCancelDate(?\DateTimeImmutable $cancelDate): static
    {
        $this->cancelDate = $cancelDate;

        return $this;
    }

    public function getWeightGross(): ?string
    {
        return $this->weightGross;
    }

    public function setWeightGross(?string $weightGross): static
    {
        $this->weightGross = $weightGross;

        return $this;
    }

    public function isProductReview(): bool
    {
        return $this->productReview;
    }

    public function setProductReview(bool $productReview): static
    {
        $this->productReview = $productReview;

        return $this;
    }

    public function getMirror(): ?int
    {
        return $this->mirror;
    }

    public function setMirror(?int $mirror): static
    {
        $this->mirror = $mirror;

        return $this;
    }

    public function isProcess(): bool
    {
        return $this->process;
    }

    public function setProcess(bool $process): static
    {
        $this->process = $process;

        return $this;
    }

    public function getFactDate(): ?\DateTimeImmutable
    {
        return $this->factDate;
    }

    public function setFactDate(?\DateTimeImmutable $factDate): static
    {
        $this->factDate = $factDate;

        return $this;
    }

    public function getEntranceReview(): ?int
    {
        return $this->entranceReview;
    }

    public function setEntranceReview(?int $entranceReview): static
    {
        $this->entranceReview = $entranceReview;

        return $this;
    }

    public function isPaymentEuro(): bool
    {
        return $this->paymentEuro;
    }

    public function setPaymentEuro(bool $paymentEuro): static
    {
        $this->paymentEuro = $paymentEuro;

        return $this;
    }

    public function isSpecPrice(): bool
    {
        return $this->specPrice;
    }

    public function setSpecPrice(bool $specPrice): static
    {
        $this->specPrice = $specPrice;

        return $this;
    }

    public function isShowMsg(): bool
    {
        return $this->showMsg;
    }

    public function setShowMsg(bool $showMsg): static
    {
        $this->showMsg = $showMsg;

        return $this;
    }

    public function getDeliveryPriceEuro(): ?string
    {
        return $this->deliveryPriceEuro;
    }

    public function setDeliveryPriceEuro(?string $deliveryPriceEuro): static
    {
        $this->deliveryPriceEuro = $deliveryPriceEuro;

        return $this;
    }

    public function getAddressPayer(): ?int
    {
        return $this->addressPayer;
    }

    public function setAddressPayer(?int $addressPayer): static
    {
        $this->addressPayer = $addressPayer;

        return $this;
    }

    public function getSendingDate(): ?\DateTimeImmutable
    {
        return $this->sendingDate;
    }

    public function setSendingDate(?\DateTimeImmutable $sendingDate): static
    {
        $this->sendingDate = $sendingDate;

        return $this;
    }

    public function getDeliveryCalculateType(): int
    {
        return $this->deliveryCalculateType;
    }

    public function setDeliveryCalculateType(int $deliveryCalculateType): static
    {
        $this->deliveryCalculateType = $deliveryCalculateType;

        return $this;
    }

    public function getFullPaymentDate(): ?\DateTimeImmutable
    {
        return $this->fullPaymentDate;
    }

    public function setFullPaymentDate(?\DateTimeImmutable $fullPaymentDate): static
    {
        $this->fullPaymentDate = $fullPaymentDate;

        return $this;
    }

    #[Ignore]
    public function getBankDetails(): ?string
    {
        return $this->bankDetails;
    }

    public function setBankDetails(?string $bankDetails): static
    {
        $this->bankDetails = $bankDetails;

        return $this;
    }

    public function getDeliveryApartmentOffice(): ?string
    {
        return $this->deliveryApartmentOffice;
    }

    public function setDeliveryApartmentOffice(?string $deliveryApartmentOffice): static
    {
        $this->deliveryApartmentOffice = $deliveryApartmentOffice;

        return $this;
    }

    /**
     * @return Collection<int, OrderArticle>
     */
    public function getArticles(): Collection
    {
        return $this->articles;
    }

    public function addArticle(OrderArticle $article): static
    {
        if (!$this->articles->contains($article)) {
            $this->articles->add($article);
            $article->setOrder($this);
        }

        return $this;
    }
}
