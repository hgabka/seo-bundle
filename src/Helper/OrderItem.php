<?php

namespace Hgabka\SeoBundle\Helper;

/**
 * Class OrderItem.
 */
class OrderItem
{
    /**
     * @var string REQUIRED! The unique productcode
     */
    protected ?string $sku = null;

    /**
     * @var string the name of the product
     */
    protected string $name = '';

    /**
     * @var string category or variation
     */
    protected string $categoryOrVariation = '';

    /**
     * @var number REQUIRED! The price of a single unity
     */
    protected int|float|null $unitPrice = null;

    /**
     * @var number REQUIRED! The quantity in which the item was ordered
     */
    protected int|float $quantity = 1;

    /**
     * @var number The amount of taxes. Not a percentage value but the actual value. In total. Not for a single item.
     */
    protected int|float|null $taxes = null;

    /**
     * @param $sku string
     *
     * @return $this
     */
    public function setSKU(?string $sku): static
    {
        $this->sku = $sku;

        return $this;
    }

    public function getSKU(): ?string
    {
        return $this->sku;
    }

    /**
     * @param mixed $name
     *
     * @return $this
     */
    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @param $catOrVar string
     *
     * @return $this
     */
    public function setCategoryOrVariation(string $catOrVar): static
    {
        $this->categoryOrVariation = $catOrVar;

        return $this;
    }

    public function getCategoryOrVariation(): string
    {
        return $this->categoryOrVariation;
    }

    /**
     * REQUIRED!
     *
     * @param $unitPrice number|string
     *
     * @return $this
     */
    public function setUnitPrice($unitPrice): static
    {
        $this->unitPrice = (float) $unitPrice;

        return $this;
    }

    /**
     * @return number
     */
    public function getUnitPrice(): int|float|null
    {
        return $this->unitPrice;
    }

    /**
     * REQUIRED!
     *
     * @param mixed $quantity
     *
     * @return $this
     */
    public function setQuantity($quantity): static
    {
        $this->quantity = (float) $quantity;

        return $this;
    }

    /**
     * @return int|number
     */
    public function getQuantity(): int|float
    {
        return $this->quantity;
    }

    /**
     * The total value of the OrderItem (excluding taxes).
     *
     * @return number
     */
    public function getValue(): int|float
    {
        return $this->unitPrice * $this->quantity;
    }

    /**
     * @param mixed $taxes
     *
     * @return $this
     */
    public function setTaxes($taxes): static
    {
        $this->taxes = (float) $taxes;

        return $this;
    }

    /**
     * @return number
     */
    public function getTaxes(): int|float|null
    {
        return $this->taxes;
    }
}
