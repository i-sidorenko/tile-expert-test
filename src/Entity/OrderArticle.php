<?php
declare(strict_types=1);

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Ignore;

#[ORM\Entity]
#[ORM\Table(name: 'orders_article', options: ['comment' => 'Хранит информацию об артикулах заказа'])]
#[ORM\Index(name: 'idx_orders_article_order', columns: ['orders_id'])]
#[ORM\Index(name: 'idx_orders_article_article', columns: ['article_id'])]
class OrderArticle
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::INTEGER, options: ['unsigned' => true])]
    private ?int $id = null;

    #[ORM\Column(type: Types::INTEGER, options: ['unsigned' => true, 'comment' => 'ID артикула'])]
    private int $articleId;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 3, options: ['comment' => 'количество артикулов в ед. измерения'])]
    private string $amount;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 2, options: ['comment' => 'Цена на момент оплаты заказа'])]
    private string $price;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 2, nullable: true, options: ['comment' => 'Цена в Евро по заказу'])]
    private ?string $priceEur = null;

    #[ORM\Column(length: 3, nullable: true, options: ['fixed' => true, 'comment' => 'Валюта для которой установлена цена'])]
    private ?string $currency = null;

    #[ORM\Column(length: 3, nullable: true, options: ['comment' => 'Ед. изм. для которой установлена цена'])]
    private ?string $measure = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true, options: ['comment' => 'Минимальный срок доставки'])]
    private ?\DateTimeImmutable $deliveryTimeMin = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true, options: ['comment' => 'Максимальный срок доставки'])]
    private ?\DateTimeImmutable $deliveryTimeMax = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 3, options: ['comment' => 'вес упаковки, кг'])]
    private string $weight;

    #[ORM\Column(type: Types::SMALLINT, nullable: true, options: ['unsigned' => true, 'comment' => 'Кратность палете, 1 - кратно упаковке, 2 - кратно палете, 3 - не меньше палеты'])]
    private ?int $multiplePallet = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 3, options: ['comment' => 'Количество кратно которому можно добавлять товар в заказ'])]
    private string $packagingCount;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 3, options: ['comment' => 'количество в палете на момент заказа'])]
    private string $pallet;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 3, options: ['comment' => 'количество в упаковке'])]
    private string $packaging;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => false, 'comment' => 'Плитка специально для бассейна'])]
    private bool $swimmingPool = false;

    #[ORM\ManyToOne(targetEntity: Order::class, inversedBy: 'articles')]
    #[ORM\JoinColumn(name: 'orders_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private Order $order;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getArticleId(): int
    {
        return $this->articleId;
    }

    public function setArticleId(int $articleId): static
    {
        $this->articleId = $articleId;

        return $this;
    }

    public function getAmount(): ?string
    {
        return $this->amount;
    }

    public function setAmount(string $amount): static
    {
        $this->amount = $amount;

        return $this;
    }

    public function getPrice(): ?string
    {
        return $this->price;
    }

    public function setPrice(string $price): static
    {
        $this->price = $price;

        return $this;
    }

    public function getPriceEur(): ?string
    {
        return $this->priceEur;
    }

    public function setPriceEur(?string $priceEur): static
    {
        $this->priceEur = $priceEur;

        return $this;
    }

    public function getCurrency(): ?string
    {
        return $this->currency;
    }

    public function setCurrency(?string $currency): static
    {
        $this->currency = $currency;

        return $this;
    }

    public function getMeasure(): ?string
    {
        return $this->measure;
    }

    public function setMeasure(?string $measure): static
    {
        $this->measure = $measure;

        return $this;
    }

    public function getPackagingCount(): string
    {
        return $this->packagingCount;
    }

    public function setPackagingCount(string $packagingCount): static
    {
        $this->packagingCount = $packagingCount;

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

    public function getWeight(): ?string
    {
        return $this->weight;
    }

    public function setWeight(string $weight): static
    {
        $this->weight = $weight;

        return $this;
    }

    public function getMultiplePallet(): ?int
    {
        return $this->multiplePallet;
    }

    public function setMultiplePallet(?int $multiplePallet): static
    {
        $this->multiplePallet = $multiplePallet;

        return $this;
    }

    public function getPallet(): ?string
    {
        return $this->pallet;
    }

    public function setPallet(string $pallet): static
    {
        $this->pallet = $pallet;

        return $this;
    }

    public function getPackaging(): ?string
    {
        return $this->packaging;
    }

    public function setPackaging(string $packaging): static
    {
        $this->packaging = $packaging;

        return $this;
    }

    public function isSwimmingPool(): bool
    {
        return $this->swimmingPool;
    }

    public function setSwimmingPool(bool $swimmingPool): static
    {
        $this->swimmingPool = $swimmingPool;

        return $this;
    }

    #[Ignore]
    public function getOrder(): Order
    {
        return $this->order;
    }

    public function setOrder(Order $order): static
    {
        $this->order = $order;

        return $this;
    }
}
