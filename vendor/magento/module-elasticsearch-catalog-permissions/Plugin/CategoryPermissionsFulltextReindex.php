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
 * **********************************************************************
 */
declare(strict_types=1);

namespace Magento\ElasticsearchCatalogPermissions\Plugin;

use Magento\CatalogPermissions\Helper\Index as IndexHelper;
use Magento\CatalogPermissions\Model\Indexer\Category\Action\Rows;
use Magento\CatalogSearch\Model\Indexer\Fulltext\Processor as FulltextProcessor;

class CategoryPermissionsFulltextReindex
{
    /**
     * @param IndexHelper $indexHelper
     * @param FulltextProcessor $fulltextProcessor
     */
    public function __construct(
        private readonly IndexHelper $indexHelper,
        private readonly FulltextProcessor $fulltextProcessor
    ) {
    }

    /**
     * Perform catalog search reindex after reindexing category permissions.
     *
     * @param Rows $subject
     * @param void $result
     * @param int[] $entityIds
     * @param bool $useIndexTempTable
     * @return void
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterExecute(Rows $subject, $result, array $entityIds = [], $useIndexTempTable = false): void
    {
        $productIds = $this->indexHelper->getProductList($entityIds);
        $this->fulltextProcessor->reindexList($productIds);
    }
}
