<?php
/************************************************************************
 *
 * ADOBE CONFIDENTIAL
 * ___________________
 *
 * Copyright 2016 Adobe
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
namespace Magento\CatalogStaging\Model;

use Magento\Catalog\Model\Category;
use Magento\CatalogStaging\Helper\ReindexPool;
use Magento\Framework\Indexer\CacheContext;
use Magento\Staging\Model\StagingApplierInterface;

class CategoryApplier implements StagingApplierInterface
{
    /**
     * @param ReindexPool $indexerPool
     * @param CacheContext $cacheContext
     */
    public function __construct(
        private readonly ReindexPool $indexerPool,
        private readonly CacheContext $cacheContext
    ) {
    }

    /**
     * @inheritdoc
     */
    public function execute(array $entityIds)
    {
        if ($entityIds) {
            $this->indexerPool->reindexList($entityIds);
            $this->cacheContext->registerEntities(Category::CACHE_TAG, $entityIds);
        }
    }
}
