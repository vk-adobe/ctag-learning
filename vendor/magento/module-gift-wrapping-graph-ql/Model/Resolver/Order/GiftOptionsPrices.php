<?php
/**
 * Copyright 2025 Adobe
 * All Rights Reserved.
 *
 * NOTICE: All information contained herein is, and remains
 * the property of Adobe and its suppliers, if any. The intellectual
 * and technical concepts contained herein are proprietary to Adobe
 * and its suppliers and are protected by all applicable intellectual
 * property laws, including trade secret and copyright laws.
 * Dissemination of this information or reproduction of this material
 * is strictly forbidden unless prior written permission is obtained from
 * Adobe.
 */
declare(strict_types=1);

namespace Magento\GiftWrappingGraphQl\Model\Resolver\Order;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\Sales\Api\Data\OrderInterface;

/**
 * Get information about gift wrapping prices
 */
class GiftOptionsPrices implements ResolverInterface
{
    /**
     * @inheritdoc
     */
    public function resolve(
        Field $field,
        $context,
        ResolveInfo $info,
        ?array $value = null,
        ?array $args = null
    ): array {
        if (!(($value['model'] ?? null) instanceof OrderInterface)) {
            throw new LocalizedException(__('"model" value should be specified'));
        }

        /** @var OrderInterface $order */
        $order = $value['model'];
        $currency = $order->getOrderCurrencyCode();

        return [
            'gift_wrapping_for_order' => [
                'value' => $order->getGwPrice(),
                'currency' => $currency
            ],
            'gift_wrapping_for_items' => [
                'value' => $order->getGwItemsPrice(),
                'currency' => $currency
            ],
            'printed_card' => [
                'value' => $order->getGwCardPrice(),
                'currency' => $currency
            ],
            'gift_wrapping_for_order_incl_tax' => [
                'value' => $order->getGwPriceInclTax(),
                'currency' => $currency
            ],
            'gift_wrapping_for_items_incl_tax' => [
                'value' => $order->getGwItemsPriceInclTax(),
                'currency' => $currency
            ],
            'printed_card_incl_tax' => [
                'value' => $order->getGwCardPriceInclTax(),
                'currency' => $currency
            ]
        ];
    }
}
