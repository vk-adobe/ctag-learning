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

namespace Magento\GiftWrappingGraphQl\Model\Resolver\Cart\Item;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\GiftWrapping\Api\WrappingRepositoryInterface;
use Magento\GiftWrappingGraphQl\Model\GiftWrapping as Wrapping;
use Magento\Quote\Api\Data\CartItemInterface;
use Magento\Store\Api\Data\StoreInterface;

/**
 * Class gets data about gift wrapping for cart
 */
class GiftWrapping implements ResolverInterface
{
    /**
     * GiftWrapping constructor
     *
     * @param WrappingRepositoryInterface $giftWrappingRepository
     * @param Wrapping $giftWrapping
     */
    public function __construct(
        private readonly WrappingRepositoryInterface $giftWrappingRepository,
        private readonly Wrapping                    $giftWrapping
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
    ) {
        if (!(($value['model'] ?? null) instanceof CartItemInterface)) {
            throw new GraphQlInputException(__('"model" value should be specified'));
        }

        if (!$this->giftWrapping->isGiftWrappingAvailable($value['product']) || empty($value['model']->getGwId())) {
            return null;
        }

        /** @var StoreInterface $store */
        $store = $context->getExtensionAttributes()->getStore();

        try {
            $wrapping = $this->giftWrappingRepository->get((int)$value['model']->getGwId(), (int)$store->getStoreId());
        } catch (LocalizedException $e) {
            throw new GraphQlInputException(__('Can\'t load gift wrapping for item.'));
        }

        return $this->giftWrapping->getGiftWrappingItemData($wrapping, $store);
    }
}
