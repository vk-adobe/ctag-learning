<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magento\CatalogStaging\Model\ResourceModel;

use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\EntityManager\MetadataPool;
use Magento\Staging\Model\VersionManager;

class ProductUpdateRetriever
{
    /**
     * @param ResourceConnection $resource
     * @param MetadataPool $metadataPool
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly MetadataPool $metadataPool
    ) {
    }

    /**
     * Retrieve product linkId in provided date range.
     *
     * @param string $sku
     * @param string|null $startTime
     * @param string|null $endTime
     * @return int|null
     * @throws \Zend_Db_Select_Exception
     */
    public function retrieveLinkId(string $sku, ?string $startTime, ?string $endTime): ?int
    {
        if (!$startTime && $endTime) {
            return null;
        }
        $linkFieldId = $this->metadataPool->getMetadata(ProductInterface::class)->getLinkField();
        $connection = $this->resource->getConnection();
        $select = $connection->select();
        if (!$startTime && !$endTime) {
            $select->from($this->resource->getTableName('catalog_product_entity'), [$linkFieldId])
                ->where('sku = ?', $sku);
        } elseif ($startTime) {
            $select->from(['s' => $this->resource->getTableName('staging_update')], [])
                ->join(
                    ['e' => $this->resource->getTableName('catalog_product_entity')],
                    'e.created_in = s.id',
                    [$linkFieldId]
                )
                ->where('e.sku = ?', $sku)
                ->where('s.start_time = ?', $startTime)
                ->setPart('disable_staging_preview', true);
            if ($endTime) {
                $select->join(
                    ['r' => $this->resource->getTableName('staging_update')],
                    'r.id = s.rollback_id',
                    []
                );
                $select->where('r.start_time = ?', $endTime);
            } else {
                $select->where('s.rollback_id IS NULL');
            }
        }

        $select->limit(1);
        $linkId = $connection->fetchOne($select);

        return $linkId ? (int)$linkId : null;
    }

    /**
     * Retrieve update for product.
     *
     * @param string $sku
     * @param string|null $startTime
     * @param string|null $endTime
     * @return int|null
     */
    public function retrieveUpdateId(string $sku, ?string $startTime, ?string $endTime): ?int
    {
        if (!$startTime && !$endTime) {
            return VersionManager::MIN_VERSION;
        }

        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from(
                ['s' => $this->resource->getTableName('staging_update')],
                ['id']
            )->join(
                ['e' => $this->resource->getTableName('catalog_product_entity')],
                'e.created_in = s.id',
                []
            )
            ->where('e.sku = ?', $sku)
            ->where('s.start_time = ?', $startTime)
            ->limit(1)
            ->setPart('disable_staging_preview', true);
        if ($endTime) {
            $select->join(
                ['r' => $this->resource->getTableName('staging_update')],
                'r.id = s.rollback_id',
                []
            );
            $select->where('r.start_time = ?', $endTime);
        } else {
            $select->where('s.rollback_id IS NULL');
        }
        $updateId = $connection->fetchOne($select);

        return $updateId ? (int) $updateId : null;
    }
}
