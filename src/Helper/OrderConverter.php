<?php

namespace Hgabka\SeoBundle\Helper;

/**
 * Class OrderConverter.
 */
readonly class OrderConverter
{
    /**
     * Converts an Order object to an Array.
     *
     * @return array<string, mixed>
     */
    public function convert(Order $order): array
    {
        $orderItems = [];

        foreach ($order->orderItems as $orderItem) {
            // @var $orderItem OrderItem
            $orderItems[] = [
                'sku' => $orderItem->getSKU(),
                'quantity' => $this->formatNumber($orderItem->getQuantity()),
                'unit_price' => $this->formatNumber($orderItem->getUnitPrice()),
                'taxes' => $this->formatNumber($orderItem->getTaxes()),
                'category_or_variation' => $orderItem->getCategoryOrVariation(),
                'name' => $orderItem->getName(),
            ];
        }

        return [
            'transaction_id' => $order->getTransactionID(),
            'store_name' => $order->getStoreName(),
            'total' => $this->formatNumber($order->getTotal()),
            'taxes_total' => $this->formatNumber($order->getTaxesTotal()),
            'shipping_total' => $this->formatNumber($order->getShippingTotal()),
            'city' => $order->getCity(),
            'state_or_province' => $order->getStateOrProvince(),
            'country' => $order->getCountry(),
            'order_items' => $orderItems,
        ];
    }

    /**
     * Formats a number to a format google an easily comprehend.
     *
     * @param null|float|int|string $number
     */
    protected function formatNumber(float|int|string|null $number): string
    {
        return number_format((float) $number, 2, '.', '');
    }
}
