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

namespace Magento\GiftWrappingGraphQl\Model;

use Magento\Catalog\Model\Product\Type as Virtual;
use Magento\Downloadable\Model\Product\Type as Downloadable;
use Magento\Framework\GraphQl\Query\Uid;
use Magento\GiftCard\Model\Catalog\Product\Type\Giftcard as GiftCard;
use Magento\GiftCard\Model\Giftcard as GiftCardType;
use Magento\GiftWrapping\Api\Data\WrappingInterface;
use Magento\GiftWrapping\Helper\Data as GiftWrappingHelper;
use Magento\Store\Api\Data\StoreInterface;

class GiftWrapping
{
    /**
     * GiftWrapping constructor
     *
     * @param GiftWrappingHelper $giftWrappingData
     * @param Uid $uidEncoder
     */
    public function __construct(
        private readonly GiftWrappingHelper $giftWrappingData,
        private readonly Uid                $uidEncoder
    ) {
    }

    /**
     * Check gift wrapping available or not
     *
     * @param array $product
     * @return bool
     */
    public function isGiftWrappingAvailable(array $product): bool
    {
        if (in_array(
            $product['type_id'],
            [Virtual::TYPE_VIRTUAL, Downloadable::TYPE_DOWNLOADABLE],
            true
        )
            || !$this->giftWrappingData->isGiftWrappingAvailableForProduct($product['gift_wrapping_available'] ?? null)
            || (
                $product['type_id'] == GiftCard::TYPE_GIFTCARD &&
                $product['giftcard_type'] == GiftCardType::TYPE_VIRTUAL
            )
        ) {
            return false;
        }
        return true;
    }

    /**
     * Get data for gift wrapping item
     *
     * @param WrappingInterface $wrapping
     * @param StoreInterface $store
     *
     * @return array
     */
    public function getGiftWrappingItemData(WrappingInterface $wrapping, StoreInterface $store): array
    {
        return [
            'id' => $wrapping->getWrappingId() ?? '',
            'uid' => $wrapping->getWrappingId() ? $this->uidEncoder->encode((string)$wrapping->getWrappingId()) : '',
            'design' => $wrapping->getDesign() ?? '',
            'price' => [
                'value' => $wrapping->getBasePrice() ?? '',
                'currency' => $store->getCurrentCurrencyCode()
            ],
            'image' => [
                'label' => $wrapping->getImageName() ?: $wrapping->getImage() ?: '',
                'url' => $wrapping->getImageUrl() ?? ''
            ]
        ];
    }
}
