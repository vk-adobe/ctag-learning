<?php
/************************************************************************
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
 ***********************************************************************/
namespace Magento\CatalogStaging\Model\Indexer\Category\Product;

use Magento\Catalog\Model\Config;
use Magento\Catalog\Model\Indexer\Category\Product\AbstractAction;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Query\Generator as QueryGenerator;
use Magento\Framework\DB\Select;
use Magento\Framework\EntityManager\MetadataPool;
use Magento\Catalog\Model\Indexer\Category\Product\TableMaintainer;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Search\Request\Dimension;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\Search\Request\IndexScopeResolverInterface as TableResolver;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;

class Preview extends AbstractAction
{
    /**
     * @var int|null
     */
    protected $categoryId;

    /**
     * @var array
     */
    protected $productIds = [];

    /**
     * Prefix for temporary table name
     */
    public const TMP_PREFIX = '_catalog_staging_tmp';

    /**
     * @var TableResolver
     */
    private $tableResolver;

    /**
     * @var StoreManagerInterface
     */
    protected $storeManager;

    /**
     * @param ResourceConnection $resource
     * @param StoreManagerInterface $storeManager
     * @param Config $config
     * @param QueryGenerator|null $queryGenerator
     * @param MetadataPool|null $metadataPool
     * @param TableMaintainer|null $tableMaintainer
     * @param TableResolver|null $tableResolver
     */
    public function __construct(
        ResourceConnection $resource,
        StoreManagerInterface $storeManager,
        Config $config,
        ?QueryGenerator $queryGenerator = null,
        ?MetadataPool $metadataPool = null,
        ?TableMaintainer $tableMaintainer = null,
        ?TableResolver $tableResolver = null
    ) {
        $this->storeManager = $storeManager;
        parent::__construct($resource, $storeManager, $config, $queryGenerator, $metadataPool, $tableMaintainer);
        $this->tableResolver = $tableResolver ?: ObjectManager::getInstance()->get(TableResolver::class);
    }

    /**
     * Executes preview indexers
     *
     * @param int|null $categoryId
     * @param array $productIds
     * @return void
     *
     * @deprecated
     * @see executeScoped()
     */
    public function execute($categoryId = null, array $productIds = [])
    {
        $this->categoryId = $categoryId;
        $this->productIds = $productIds;
        $this->prepareTemporaryStorage();
        $this->reindex();
    }

    /**
     * Executes preview indexers
     *
     * @param int|null $categoryId
     * @param int|null $storeId
     * @return void
     */
    public function executeScoped($categoryId = null, ?int $storeId = null)
    {
        $this->categoryId = $categoryId;
        $this->prepareTemporaryStorage($storeId);
        $this->reindex($storeId);
    }

    /**
     * Run reindexation
     *
     * @param int|null $storeId
     * @return void
     */
    protected function reindex(?int $storeId = null): void
    {
        $store = $this->storeManager->getStore($storeId);
        if ($this->getPathFromCategoryId($store->getRootCategoryId())) {
            $this->reindexRootCategory($store);
            $this->reindexAnchorCategories($store);
            $this->reindexNonAnchorCategories($store);
        }
    }

    /**
     * Get temporary index table name
     *
     * @param int $storeId
     * @return string
     */
    public function getTemporaryTable($storeId)
    {
        $catalogCategoryProductDimension = new Dimension(Store::ENTITY, $storeId);

        $indexTable = $this->tableResolver->resolve(
            AbstractAction::MAIN_INDEX_TABLE,
            [
                $catalogCategoryProductDimension
            ]
        );

        if (!str_ends_with($indexTable, static::TMP_PREFIX)) {
            return $indexTable . static::TMP_PREFIX;
        }
        return $indexTable;
    }

    /**
     * Creates temporary table
     *
     * @param int|null $storeId
     * @return void
     */
    protected function prepareTemporaryStorage(?int $storeId = null): void
    {
        $storeId = $storeId ?: $this->storeManager->getStore()->getId();
        $catalogCategoryProductDimension = new Dimension(Store::ENTITY, $storeId);

        $indexTable = $this->tableResolver->resolve(
            AbstractAction::MAIN_INDEX_TABLE,
            [
                $catalogCategoryProductDimension
            ]
        );

        $indexTableTmp = $this->resource->getTableName($this->getTemporaryTable($storeId));
        // Create a temporary table if it hasn't been created yet.
        if ($indexTable !== $indexTableTmp) {
            $this->resource->getConnection()->createTemporaryTableLike($indexTableTmp, $indexTable);
        }
    }

    /**
     * Return index table name
     *
     * @param int $storeId
     * @return string
     */
    protected function getIndexTable($storeId): string
    {
        return $this->getTemporaryTable($storeId);
    }

    /**
     * Builds select for anchor categories for a given store
     *
     * @param Store $store
     * @return Select
     * @throws NoSuchEntityException
     */
    protected function getAnchorCategoriesSelect(Store $store)
    {
        $anchorSelect = clone parent::getAnchorCategoriesSelect($store);

        if ((int) $store->getRootCategoryId() !== $this->categoryId) {
            $anchorSelect->where('cc.entity_id IN (?)', $this->categoryId);
        }
        return $anchorSelect;
    }

    /**
     * Builds select for non anchor categories for a given store
     *
     * @param Store $store
     * @return Select
     * @throws NoSuchEntityException
     */
    protected function getNonAnchorCategoriesSelect(Store $store)
    {
        $nonAnchorSelect = clone parent::getNonAnchorCategoriesSelect($store);

        if ((int) $store->getRootCategoryId() !== $this->categoryId) {
            $nonAnchorSelect->where('cc.entity_id IN (?)', $this->categoryId);
        }
        return $nonAnchorSelect;
    }
}
