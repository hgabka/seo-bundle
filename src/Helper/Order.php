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

    protected $shippingTotal = '';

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
    public function setTransactionID($id): static
    {
        $this->transactionID = $id;

        return $this;
    }

    /**
     * @return string
     */
    public function getTransactionID()
    {
        return $this->transactionID;
    }

    /**
     * @param $name string The name of the store
     *
     * @return $this
     */
    public function setStoreName($name): static
    {
        $this->storeName = $name;

        return $this;
    }

    /**
     * @return string
     */
    public function getStoreName()
    {
        return $this->storeName;
    }

    /**
     * REQUIREd!
     *
     * @return string The total. Calculated automatically and returned as string.
     */
    public function getTotal()
    {
        return $this->accumulatePropertyOnOrderItems('getValue');
    }

    /**
     * @return int|string
     */
    public function getTaxesTotal()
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
    public function getShippingTotal()
    {
        return $this->shippingTotal;
    }

    /**
     * @param $city string
     *
     * @return $this
     */
    public function setCity($city): static
    {
        $this->city = $city;

        return $this;
    }

    /**
     * @return string
     */
    public function getCity()
    {
        return $this->city;
    }

    /**
     * @param $stateOrProvince string
     *
     * @return $this
     */
    public function setStateOrProvince($stateOrProvince): static
    {
        $this->stateOrProvince = $stateOrProvince;

        return $this;
    }

    /**
     * @return string
     */
    public function getStateOrProvince()
    {
        return $this->stateOrProvince;
    }

    /**
     * @param $country string
     *
     * @return $this
     */
    public function setCountry($country): static
    {
        $this->country = $country;

        return $this;
    }

    /**
     * @return string
     */
    public function getCountry()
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
    private function accumulatePropertyOnOrderItems($property)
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
