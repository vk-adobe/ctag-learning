<?php
/**
 * Copyright 2024 Adobe
 * All rights reserved.
 * See COPYING.txt for license details.
 */
namespace Magento\ElasticsearchCatalogPermissions\Model\ResourceModel;

use Magento\CatalogPermissions\App\ConfigInterface as PermissionsConfig;
use Magento\CatalogPermissions\Model\Permission as PermissionModel;
use Magento\Customer\Model\ResourceModel\Group\CollectionFactory as CustomerGroupCollectionFactory;

/**
 * Permissions index data provider.
 */
class Index
{
    /**
     * @var \Magento\CatalogPermissions\Model\ResourceModel\Permission\Index
     */
    private $categoryPermissionsIndex;

    /**
     * @var PermissionsConfig
     */
    private $permissionsConfig;

    /**
     * @var CustomerGroupCollectionFactory
     */
    private $customerGroupCollectionFactory;

    /**
     * @param \Magento\CatalogPermissions\Model\ResourceModel\Permission\Index $categoryPermissionsIndex
     * @param PermissionsConfig $permissionsConfig
     * @param CustomerGroupCollectionFactory $customerGroupCollectionFactory
     */
    public function __construct(
        \Magento\CatalogPermissions\Model\ResourceModel\Permission\Index $categoryPermissionsIndex,
        PermissionsConfig $permissionsConfig,
        CustomerGroupCollectionFactory $customerGroupCollectionFactory
    ) {
        $this->categoryPermissionsIndex = $categoryPermissionsIndex;
        $this->permissionsConfig = $permissionsConfig;
        $this->customerGroupCollectionFactory = $customerGroupCollectionFactory;
    }

    /**
     * Prepare system index data for products.
     *
     * @param array $productIds
     * @param int $storeId
     * @return array
     */
    public function getProductPermissionsIndexData(array $productIds, int $storeId)
    {
        $result = [];
        if (!$this->permissionsConfig->isEnabled($storeId)) {
            return $result;
        }

        $data = $this->categoryPermissionsIndex->getIndexForProduct($productIds, null, $storeId);
        foreach ($data as $row) {
            $result[$row['product_id']][$row['customer_group_id']] = (int) $row['grant_catalog_category_view'];
        }

        $categoryViewMode = (int) $this->permissionsConfig->getCatalogCategoryViewMode($storeId);
        if (PermissionsConfig::GRANT_ALL === $categoryViewMode) {
            return $result;
        }

        $customerGroupCollection = $this->customerGroupCollectionFactory->create();
        $customerGroupIds = $customerGroupCollection->getAllIds();
        if (PermissionsConfig::GRANT_CUSTOMER_GROUP === $categoryViewMode) {
            $allowViewGroups = $this->permissionsConfig->getCatalogCategoryViewGroups($storeId);
            $customerGroupIds = array_diff($customerGroupIds, $allowViewGroups);
        }
        $permissions = array_fill_keys($customerGroupIds, PermissionModel::PERMISSION_DENY);
        foreach ($productIds as $productId) {
            $result[$productId] = ($result[$productId] ?? []) + $permissions;
        }

        return $result;
    }
}
