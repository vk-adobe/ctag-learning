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

namespace Magento\CatalogStagingPageBuilder\Plugin\CatalogWidget\Block\Product;

use Magento\CatalogStaging\Model\Indexer\Category\Product\PreviewReindex;
use Magento\CatalogWidget\Block\Product\ProductsList;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Staging\Model\VersionManager;
use Magento\Store\Model\StoreManagerInterface;

class ProductsListPlugin
{
    /**
     * @param VersionManager $versionManager
     * @param StoreManagerInterface $storeManager
     * @param PreviewReindex $previewReindex
     */
    public function __construct(
        private VersionManager $versionManager,
        private StoreManagerInterface $storeManager,
        private PreviewReindex $previewReindex
    ) {
    }

    /**
     * Reindex additional category
     *
     * @param ProductsList $subject
     * @throws NoSuchEntityException
     */
    public function beforeCreateCollection(ProductsList $subject): void
    {
        if ($this->versionManager->isPreviewVersion()) {
            $storeId = (int)$this->storeManager->getStore()->getId();
            $categoryId = $this->getCategoryId($subject);

            if ($categoryId !== null) {
                $this->previewReindex->reindex($categoryId, $storeId);
            }
        }
    }

    /**
     * Fetch category ID from block content
     *
     * @param ProductsList $subject
     * @return int|null
     */
    private function getCategoryId(ProductsList $subject): ?int
    {
        $conditionOption = $subject->getData('condition_option');
        if ($conditionOption === 'category_ids') {
            $conditionOptionValue = $subject->getData('condition_option_value');
            if ($conditionOptionValue) {
                return (int)$conditionOptionValue;
            }
        }
        return null;
    }
}
