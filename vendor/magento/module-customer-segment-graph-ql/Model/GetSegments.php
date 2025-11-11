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

namespace Magento\CustomerSegmentGraphQl\Model;

use Magento\CustomerSegment\Model\ResourceModel\Segment\CollectionFactory;
use Magento\CustomerSegment\Model\Segment;
use Magento\Framework\GraphQl\Query\EnumLookup;

/**
 * Provides customer segments
 */
class GetSegments
{
    /**
     * GetSegments constructor
     *
     * @param CollectionFactory $collectionFactory
     * @param EnumLookup $enumLookup
     */
    public function __construct(
        private readonly CollectionFactory $collectionFactory,
        private readonly EnumLookup $enumLookup
    ) {
    }

    /**
     * Retrieve formatted segments for customer or visitor
     *
     * @param int $websiteId
     * @param int[] $applyTo
     * @param callable $filter
     * @return string[]
     */
    public function execute(int $websiteId, array $applyTo, callable $filter): array
    {
        $collection = $this->collectionFactory->create();
        $collection->addIsActiveFilter(1);
        $collection->addWebsiteFilter($websiteId);
        $collection->addFieldToFilter('apply_to', $applyTo);

        return array_map(
            function (Segment $segment) {
                return [
                    'name' => (string) $segment->getName(),
                    'description' => (string) $segment->getDescription(),
                    'apply_to' => $this->enumLookup->getEnumValueFromField(
                        'CustomerSegmentApplyTo',
                        $segment->getApplyTo()
                    )
                ];
            },
            array_filter($collection->getItems(), $filter)
        );
    }
}
