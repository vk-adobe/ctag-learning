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

namespace Magento\GiftWrappingGraphQl\Model\Resolver;

use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\StoreGraphQl\Model\Resolver\Store\StoreConfigDataProvider;

/**
 * Returns price of gift wrapping for a product
 */
class GiftWrappingPrice implements ResolverInterface
{
    private const GIFT_WRAPPING_PRICE = 'gift_wrapping_price';

    /**
     * GiftWrappingPrice Constructor
     *
     * @param StoreConfigDataProvider $storeConfigDataProvider
     */
    public function __construct(
        private readonly StoreConfigDataProvider $storeConfigDataProvider,
    ) {
    }

    /**
     * @inheritdoc
     */
    public function resolve(
        Field $field,
        $context,
        ResolveInfo $info,
        ?array $value = null,
        ?array $args = null
    ): ?array {
        if (!isset($value['model'])) {
            throw new LocalizedException(__('"model" value should be specified'));
        }

        /** @var ProductInterface $product */
        $product = $value['model'];

        $storeConfig = $this->storeConfigDataProvider->getStoreConfigData(
            $context->getExtensionAttributes()->getStore()
        );

        return $product->getCustomAttribute(self::GIFT_WRAPPING_PRICE) ? [
            'value' => (float)$product->getCustomAttribute(self::GIFT_WRAPPING_PRICE)->getValue(),
            'currency' => $storeConfig['base_currency_code']
        ] : null;
    }
}
