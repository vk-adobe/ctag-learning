<?php
/************************************************************************
 *
 * ADOBE CONFIDENTIAL
 * ___________________
 *
 * Copyright 2024 Adobe
 * All Rights Reserved.
 *
 * NOTICE: All information contained herein is, and remains
 * the property of Adobe and its suppliers, if any. The intellectual
 * and technical concepts contained herein are proprietary to Adobe
 * and its suppliers and are protected by all applicable intellectual
 * property laws, including trade secret and copyright laws.
 * Dissemination of this information or reproduction of this material
 * is strictly forbidden unless prior written permission is obtained
 * from Adobe.
 * ************************************************************************
 */
declare(strict_types=1);

namespace Magento\TargetRule\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Serialize\SerializerInterface;

class AttributeSelector
{
    /**
     * @param ResourceConnection $resource
     * @param SerializerInterface $serializer
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private SerializerInterface $serializer
    ) {
    }

    /**
     * Collect product attribute codes used in target rules.
     *
     * @return array
     */
    public function getActiveAttributes(): array
    {
        $connection = $this->resource->getConnection();

        $selector = "JSON_EXTRACT(actions_serialized, '$.conditions[*].attribute')";
        $select = $connection->select();
        $select->reset();
        $select->from($this->resource->getTableName('magento_targetrule'), [new \Zend_Db_Expr($selector)])
            ->where('is_active', 1)
            ->where(new \Zend_Db_Expr($selector) . ' IS NOT NULL');

        $attributeCodes = [];
        foreach ($connection->fetchCol($select) as $result) {
            $attributeCodes[] = $this->serializer->unserialize($result);
        }

        if (!$attributeCodes) {
            return $attributeCodes;
        }

        return $this->fetchEavAttributes(array_merge([], ...$attributeCodes));
    }

    /**
     * Fetch the actual EAV attribute codes that exist as per the wishlist.
     *
     * @param array $attributeCodes
     * @return array
     */
    private function fetchEavAttributes(array $attributeCodes): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()->from(
            $this->resource->getTableName('eav_attribute'),
            ['attribute_code']
        )->where(
            'attribute_code IN (?)',
            $attributeCodes
        );

        return $connection->fetchCol($select);
    }
}
