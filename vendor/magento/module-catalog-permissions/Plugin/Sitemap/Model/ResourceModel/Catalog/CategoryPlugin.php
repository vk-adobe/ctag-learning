<?php
/**
 * ADOBE CONFIDENTIAL
 *
 * Copyright 2023 Adobe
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
 */
declare(strict_types=1);

namespace Magento\CatalogPermissions\Plugin\Sitemap\Model\ResourceModel\Catalog;

use Magento\CatalogPermissions\App\Config;
use Magento\CatalogPermissions\Model\Permission\Index;
use Magento\Customer\Model\Group;
use Magento\Framework\DB\Select;
use Magento\Sitemap\Model\ResourceModel\Catalog\CategorySelectBuilder;
use Magento\Store\Api\Data\StoreInterface;

class CategoryPlugin
{

    /**
     * @param Config $config
     * @param Index $permissionIndex
     */
    public function __construct(
        private readonly Config $config,
        private readonly Index $permissionIndex
    ) {
    }

    /**
     * Allow only products from public shared catalog assigned to allowed categories
     *
     * @param CategorySelectBuilder $subject
     * @param Select $select
     * @param string $mainTableName
     * @param string $idField
     * @param StoreInterface $store
     * @param string $path
     * @return Select
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterExecute(
        CategorySelectBuilder $subject,
        Select $select,
        string $mainTableName,
        string $idField,
        StoreInterface $store,
        string $path
    ): Select {
        if (!$this->config->isEnabled($store->getId())) {
            return $select;
        }

        $restrictedCategoryIds = $this->permissionIndex->getRestrictedCategoryIds(
            Group::NOT_LOGGED_IN_ID,
            $store->getWebsiteId()
        );
        if (count($restrictedCategoryIds)) {
            $select->where('e.entity_id NOT IN (?)', $restrictedCategoryIds);
        }

        return $select;
    }
}
