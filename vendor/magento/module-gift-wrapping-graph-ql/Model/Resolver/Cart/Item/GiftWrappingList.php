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

namespace Magento\GiftWrappingGraphQl\Model\Resolver\Cart\Item;

use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\GiftWrapping\Api\Data\WrappingInterface;
use Magento\GiftWrapping\Api\WrappingRepositoryInterface;
use Magento\GiftWrappingGraphQl\Model\GiftWrapping;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\Store;

/**
 * Class gets data about available gift wrappings for cart items
 */
class GiftWrappingList implements ResolverInterface
{
    private const ENABLE_STATUS = 1;

    /**
     * GiftWrappingList constructor
     *
     * @param WrappingRepositoryInterface $wrappingRepository
     * @param SearchCriteriaBuilder       $searchCriteriaBuilder
     * @param GiftWrapping                $giftWrapping
     */
    public function __construct(
        private readonly WrappingRepositoryInterface $wrappingRepository,
        private readonly SearchCriteriaBuilder       $searchCriteriaBuilder,
        private readonly GiftWrapping                $giftWrapping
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
    ): array {
        if (!$this->giftWrapping->isGiftWrappingAvailable($value['product'])) {
            return [];
        }

        /** @var StoreInterface $store */
        $store = $context->getExtensionAttributes()->getStore();

        $giftWrappingsList = $this->wrappingRepository->getList(
            $this->searchCriteriaBuilder
                ->addFilter(WrappingInterface::STATUS, self::ENABLE_STATUS)
                ->addFilter(Store::STORE_ID, $store->getStoreId())
                ->addFilter(WrappingInterface::WEBSITE_IDS, [$store->getWebsiteId()], 'in')
                ->create()
        )->getItems();

        return array_map(
            fn ($item) => $this->giftWrapping->getGiftWrappingItemData($item, $store),
            $giftWrappingsList
        );
    }
}
