<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
namespace Magento\CatalogPermissions\Model\Plugin\Catalog\Category;

use Magento\CatalogPermissions\App\ConfigInterface;
use Magento\CatalogPermissions\Ui\DataProvider\Category\Form\Modifier\Permissions;
use Magento\Framework\AuthorizationInterface;

class DataProvider
{
    private const PERMISSIONS_GWS_PATH = 'Magento_CatalogPermissions::catalog_magento_catalogpermissions';
    private const DATA_PROVIDER_NAME = 'category_form_data_source';

    /**
     * @param ConfigInterface $permissionsConfig
     * @param AuthorizationInterface $authorization
     * @param Permissions $categoryFormModifier
     */
    public function __construct(
        private readonly ConfigInterface $permissionsConfig,
        private readonly AuthorizationInterface $authorization,
        private readonly Permissions $categoryFormModifier
    ) {
    }

    /**
     * Configure category permissions section
     *
     * @param \Magento\Catalog\Model\Category\DataProvider $subject
     * @param array $result
     * @return mixed
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterPrepareMeta(\Magento\Catalog\Model\Category\DataProvider $subject, $result)
    {
        $permissionsEnabled = $this->permissionsConfig->isEnabled();
        if (!$permissionsEnabled || !$this->authorization->isAllowed(self::PERMISSIONS_GWS_PATH)) {
            $result['category_permissions']['arguments']['data']['disabled'] = true;
            $result['category_permissions']['arguments']['data']['config']['componentType'] =
                \Magento\Ui\Component\Form\Fieldset::NAME;
        } elseif ($subject->getName() === self::DATA_PROVIDER_NAME) {
            $result = $this->categoryFormModifier->modifyMeta($result);
        }
        return $result;
    }
}
