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

namespace Magento\CatalogPermissions\ViewModel;

use Magento\CatalogPermissions\Block\Adminhtml\Catalog\Category\Tab\Permissions;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\View\Element\Block\ArgumentInterface;

class DataProvider implements ArgumentInterface
{
    /**
     * @param Json $json
     */
    public function __construct(
        private readonly Json $json
    ) {
    }

    /**
     * Get permissions data for UI in JSON format
     *
     * @param Permissions $block
     * @return string
     */
    public function toJson(Permissions $block): string
    {
        return $this->json->serialize([
            'parentPermissions' => $block->getParentPermissions(),
            'additionalData' => $block->getAdditionConfigData() ?? [],
            'isReadOnly' => (bool) $block->isReadonly(),
            'permissions' => $this->getPermissions($block),
        ]);
    }

    /**
     * Get permissions data
     *
     * @param Permissions $block
     * @return array
     */
    private function getPermissions(Permissions $block): array
    {
        $permissions = [];

        foreach ($block->getPermissionCollection() as $permission) {
            $permissionData = $permission->getData();
            $permissionData['id'] = $permissionData['permission_id'];
            $permissionData['website_id'] ??=  -1;
            $permissionData['customer_group_id'] ??=  -1;
            unset($permissionData['permission_id'], $permissionData['category_id']);
            $permissions[] = $permissionData;
        }

        return $permissions;
    }
}
