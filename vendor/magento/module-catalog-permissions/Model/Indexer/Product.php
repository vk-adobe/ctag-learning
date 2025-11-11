<?php
/**
 * Copyright 2024 Adobe
 * All rights reserved.
 * See COPYING.txt for license details.
 */
namespace Magento\CatalogPermissions\Model\Indexer;

use Magento\Catalog\Model\ResourceModel\Product\GetCategories as GetProductCategories;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\Indexer\CacheContext;

/**
 * @api
 * @since 100.0.2
 */
class Product extends Category
{
    /**
     * Indexer ID in configuration
     */
    public const INDEXER_ID = 'catalogpermissions_product';

    /**
     * @var GetProductCategories
     */
    private $getProductsCategories;

    /**
     * @param Category\Action\FullFactory $fullActionFactory
     * @param Product\Action\RowsFactory $rowsActionFactory
     * @param \Magento\Framework\Indexer\IndexerRegistry $indexerRegistry
     * @param CacheContext|null $cacheContext
     * @param GetProductCategories|null $getProductsCategories
     */
    public function __construct(
        Category\Action\FullFactory $fullActionFactory,
        Product\Action\RowsFactory $rowsActionFactory,
        \Magento\Framework\Indexer\IndexerRegistry $indexerRegistry,
        ?CacheContext $cacheContext = null,
        ?GetProductCategories $getProductsCategories = null
    ) {
        parent::__construct($fullActionFactory, $rowsActionFactory, $indexerRegistry, $cacheContext);
        $this->getProductsCategories = $getProductsCategories
            ?? ObjectManager::getInstance()->get(GetProductCategories::class);
    }

    /**
     * Add tags to cache context
     *
     * @return void
     * @since 100.0.6
     */
    protected function registerTags()
    {
        $this->cacheContext->registerTags(
            [
                \Magento\Catalog\Model\Category::CACHE_TAG,
                \Magento\Catalog\Model\Product::CACHE_TAG
            ]
        );
    }

    /**
     * Add entities to cache context
     *
     * @param int[] $ids
     * @return void
     * @since 100.0.6
     */
    protected function registerEntities($ids)
    {
        $this->cacheContext->registerEntities(\Magento\Catalog\Model\Product::CACHE_TAG, $ids);
        $this->cacheContext->registerEntities(
            \Magento\Catalog\Model\Category::CACHE_TAG,
            $this->getProductsCategories->execute($ids)
        );
    }
}
