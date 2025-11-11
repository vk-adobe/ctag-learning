<?php
/**
 * Copyright 2020 Adobe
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

namespace Magento\GiftWrappingGraphQl\Model\Resolver\Cart;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\Resolver\ContextInterface;
use Magento\Framework\GraphQl\Query\Resolver\Value;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\Quote\Api\Data\CartInterface;
use Magento\Quote\Model\Quote;

class GiftOptionsPrices implements ResolverInterface
{
    /**
     * Get information about gift wrapping prices
     *
     * @param Field            $field
     * @param ContextInterface $context
     * @param ResolveInfo      $info
     * @param array|null       $value
     * @param array|null       $args
     *
     * @return Value|mixed|void
     *
     * @throws LocalizedException
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function resolve(
        Field $field,
        $context,
        ResolveInfo $info,
        ?array $value = null,
        ?array $args = null
    ) {
        if (!(($value['model'] ?? null) instanceof CartInterface)) {
            throw new LocalizedException(__('"model" value should be specified'));
        }

        /** @var Quote $quote */
        $quote = $value['model'];
        $currency = $quote->getQuoteCurrencyCode();
        $shippingAddress = $quote->getShippingAddress();

        return [
            'gift_wrapping_for_order' => [
                'value' => $shippingAddress->getGwPrice(),
                'currency' => $currency
            ],
            'gift_wrapping_for_items' => [
                'value' => $shippingAddress->getGwItemsPrice(),
                'currency' => $currency
            ],
            'printed_card' => [
                'value' => $shippingAddress->getGwCardPrice(),
                'currency' => $currency
            ],
            'gift_wrapping_for_order_incl_tax' => [
                'value' => $shippingAddress->getGwPriceInclTax(),
                'currency' => $currency
            ],
            'gift_wrapping_for_items_incl_tax' => [
                'value' => $shippingAddress->getGwItemsPriceInclTax(),
                'currency' => $currency
            ],
            'printed_card_incl_tax' => [
                'value' => $shippingAddress->getGwCardPriceInclTax(),
                'currency' => $currency
            ]
        ];
    }
}
