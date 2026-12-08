<?php

namespace Hgabka\SeoBundle\Helper;

use function count;

/**
 * Simple helper class to do E-Commerce Tracking.
 * Create one of these objects and pass it along to the google_analytics_ecommerce_tracking Twig function.
 * It'll create the correct calls to the GA script for you.
 *
 * API: https://developers.google.com/analytics/devguides/collection/gajs/gaTrackingEcommerce?hl=nl
 *
 * Class Order
 */
class Order
{
    /**
     * @var array(of OrderItem) An array of OrderItem objects
     */
    public $orderItems = [];

    /**
     * @var string REQUIRED! The unique identifier for this Order/Transaction
     */
    protected ?string $transactionID = null;

    /**
     * @var string the name of the store that handled the Order/Transaction
     */
    protected string $storeName = '';

    protected float|string $shippingTotal = '';

    /**
     * @var string city the order was shipped to
     */
    protected string $city = '';

    /**
     * @var string state or province the order was shipped to
     */
    protected string $stateOrProvince = '';

    /**
     * @var string country the order was shipped to
     */
    protected string $country = '';

    /**
     * @param $id number The ID
     *
     * @return $this
     */
    public function setTransactionID(?string $id): static
    {
        $this->transactionID = $id;

        return $this;
    }

    public function getTransactionID(): ?string
    {
        return $this->transactionID;
    }

    /**
     * @param $name string The name of the store
     *
     * @return $this
     */
    public function setStoreName(string $name): static
    {
        $this->storeName = $name;

        return $this;
    }

    public function getStoreName(): string
    {
        return $this->storeName;
    }

    /**
     * REQUIREd!
     *
     * @return string The total. Calculated automatically and returned as string.
     */
    public function getTotal(): string|int|float
    {
        return $this->accumulatePropertyOnOrderItems('getValue');
    }

    /**
     * @return int|string
     */
    public function getTaxesTotal(): string|int|float
    {
        return $this->accumulatePropertyOnOrderItems('getTaxes');
    }

    /**
     * @param $total string|number
     *
     * @return $this
     */
    public function setShippingTotal($total): static
    {
        $this->shippingTotal = (float) $total;

        return $this;
    }

    /**
     * @return string
     */
    public function getShippingTotal(): float|string
    {
        return $this->shippingTotal;
    }

    /**
     * @param $city string
     *
     * @return $this
     */
    public function setCity(string $city): static
    {
        $this->city = $city;

        return $this;
    }

    public function getCity(): string
    {
        return $this->city;
    }

    /**
     * @param $stateOrProvince string
     *
     * @return $this
     */
    public function setStateOrProvince(string $stateOrProvince): static
    {
        $this->stateOrProvince = $stateOrProvince;

        return $this;
    }

    public function getStateOrProvince(): string
    {
        return $this->stateOrProvince;
    }

    /**
     * @param $country string
     *
     * @return $this
     */
    public function setCountry(string $country): static
    {
        $this->country = $country;

        return $this;
    }

    public function getCountry(): string
    {
        return $this->country;
    }

    /**
     * Loops over the OrderItems and accumulates the value of the given property. Can also be a getter.
     *
     * @param mixed $property
     *
     * @return int|string
     */
    private function accumulatePropertyOnOrderItems(string $property): string|int|float
    {
        if (0 === count($this->orderItems)) {
            return '';
        }

        $total = 0;
        foreach ($this->orderItems as $orderItem) {
            $total += $orderItem->$property();
        }

        return $total;
    }
}
