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

namespace Magento\CatalogPermissions\Ui\DataProvider\Category\Form\Modifier;

use Magento\Customer\Model\ResourceModel\Group\CollectionFactory as GroupCollectionFactory;
use Magento\Store\Model\ResourceModel\Website\CollectionFactory as WebsiteCollectionFactory;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Store\Model\Website;
use Magento\Ui\Component\Container;
use Magento\Ui\Component\DynamicRows;
use Magento\Ui\Component\Form\Element\ActionDelete;
use Magento\Ui\Component\Form\Element\DataType\Text;
use Magento\Ui\Component\Form\Element\Hidden;
use Magento\Ui\Component\Form\Element\Input;
use Magento\Ui\Component\Form\Element\RadioSet;
use Magento\Ui\Component\Form\Element\Select;
use Magento\Ui\Component\Form\Field;
use Magento\Ui\DataProvider\Modifier\ModifierInterface;

/**
 * Configures category permissions section of category form.
 *
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)
 */
class Permissions implements ModifierInterface
{
    /**
     * @param WebsiteCollectionFactory $websiteCollectionFactory
     * @param GroupCollectionFactory $groupCollectionFactory
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        private readonly WebsiteCollectionFactory $websiteCollectionFactory,
        private readonly GroupCollectionFactory $groupCollectionFactory,
        private readonly StoreManagerInterface $storeManager,
    ) {
    }

    /**
     * @inheritDoc
     */
    public function modifyData(array $data)
    {
        return $data;
    }

    /**
     * @inheritDoc
     */
    public function modifyMeta(array $meta)
    {
        return array_replace_recursive(
            $meta,
            [
                'category_permissions' => [
                    'children' => [
                        'category_permissions_container' => [
                            'children' => [
                                ...$this->getPermissionsConfiguration()
                            ]
                        ]
                    ]
                ]
            ]
        );
    }

    /**
     * Returns permissions configuration.
     *
     * @return array
     */
    private function getPermissionsConfiguration()
    {
        return [
            'permissions' => [
                'arguments' => [
                    'data' => [
                        'config' => [
                            'addButtonLabel' => __('Add Permission'),
                            'componentType' => DynamicRows::NAME,
                            'component' => 'Magento_CatalogPermissions/js/dynamic-rows/permissions',
                            'template' => 'Magento_CatalogPermissions/dynamic-rows/permissions',
                            'additionalClasses' => 'admin__field-wide',
                            'deleteProperty' => '_deleted',
                            'deleteValue' => '1',
                            'renderDefaultRecord' => false,
                            'sortOrder' => 20,
                            'sizesConfig' => [
                                'enabled' => true
                            ],
                            'dndConfig' => [
                                'enabled' => false,
                            ],
                            'uniqueFields' => [
                                'website_id',
                                'customer_group_id',
                            ]
                        ],
                    ],
                ],
                'children' => [
                    ...$this->getRecordConfiguration()
                ]
            ]
        ];
    }

    /**
     * Returns record configuration.
     *
     * @return array
     */
    private function getRecordConfiguration(): array
    {
        return [
            'record' => [
                'arguments' => [
                    'data' => [
                        'config' => [
                            'componentType' => Container::NAME,
                            'component' => 'Magento_CatalogPermissions/js/dynamic-rows/permission',
                            'isTemplate' => true,
                            'is_collection' => true,
                        ],
                    ],
                ],
                'children' => [
                    ...(
                    !$this->storeManager->hasSingleStore()
                        ? $this->getWebsiteSelectConfig(10)
                        : $this->getWebsiteHiddenConfig(1020)
                    ),
                    ...$this->getCustomerGroupConfig(20),
                    ...array_merge(
                        ...array_map($this->getGrantConfig(...), $this->getGrants(30))
                    ),
                    ...$this->getDeleteButtonConfig(1000),
                    ...$this->getIdConfiguration(1010)
                ]
            ]
        ];
    }

    /**
     * Returns ID configuration.
     *
     * @param int $sortOrder
     * @return array
     */
    private function getIdConfiguration(int $sortOrder): array
    {
        return [
            'id' => [
                'arguments' => [
                    'data' => [
                        'config' => [
                            'formElement' => Input::NAME,
                            'componentType' => Hidden::NAME,
                            'dataScope' => 'id',
                            'sortOrder' => $sortOrder,
                        ],
                    ],
                ],
            ]
        ];
    }

    /**
     * Returns delete button configuration.
     *
     * @param int $sortOrder
     * @return array
     */
    private function getDeleteButtonConfig(int $sortOrder): array
    {
        return [
            'is_delete' => [
                'arguments' => [
                    'data' => [
                        'config' => [
                            'label' => __('Action'),
                            'componentType' => ActionDelete::NAME,
                            'template' => 'Magento_CatalogPermissions/dynamic-rows/cells/action-delete',
                            'fit' => true,
                            'sortOrder' => $sortOrder
                        ],
                    ],
                ],
            ]
        ];
    }

    /**
     * Returns website configuration.
     *
     * @param int $sortOrder
     * @return array
     */
    private function getWebsiteSelectConfig(int $sortOrder): array
    {
        return [
            'website_id' => [
                'arguments' => [
                    'data' => [
                        'config' => [
                            'label' => __('Website'),
                            'dataType' => Text::NAME,
                            'formElement' => Select::NAME,
                            'componentType' => Field::NAME,
                            'component' => 'Magento_CatalogPermissions/js/form/element/website',
                            'dataScope' => 'website_id',
                            'sortOrder' => $sortOrder,
                            'options' => [
                                [
                                    'value' => '',
                                    'label' => __('-- Please select --')
                                ],
                                [
                                    'label' => __('All Websites'),
                                    'value' => -1,
                                ],
                                ...array_map(
                                    fn(Website $website) => [
                                        'label' => $website->getName(),
                                        'value' => $website->getId(),
                                    ],
                                    $this->websiteCollectionFactory->create()->getItems()
                                ),
                            ],
                            'validation' => [
                                'required-entry' => true,
                                'validate-unique-category-permission' => true
                            ],
                        ],
                    ],
                ],
            ]
        ];
    }

    /**
     * Returns hidden website configuration.
     *
     * @param int $sortOrder
     * @return array
     */
    private function getWebsiteHiddenConfig(int $sortOrder): array
    {
        return [
            'website_id' => [
                'arguments' => [
                    'data' => [
                        'config' => [
                            'formElement' => Hidden::NAME,
                            'componentType' => Field::NAME,
                            'dataScope' => 'website_id',
                            'sortOrder' => $sortOrder,
                            'default' => $this->storeManager->getWebsites(false)
                                ? current($this->storeManager->getWebsites(false))->getId()
                                : 0,
                        ],
                    ],
                ],
            ]
        ];
    }

    /**
     * Returns customer group configuration.
     *
     * @param int $sortOrder
     * @return array
     */
    private function getCustomerGroupConfig(int $sortOrder): array
    {
        return [
            'customer_group_id' => [
                'arguments' => [
                    'data' => [
                        'config' => [
                            'label' => __('Customer Group'),
                            'dataType' => Text::NAME,
                            'formElement' => Select::NAME,
                            'componentType' => Field::NAME,
                            'dataScope' => 'customer_group_id',
                            'visible' => true,
                            'sortOrder' => $sortOrder,
                            'component' => 'Magento_CatalogPermissions/js/form/element/customer-group',
                            'elementTmpl' => 'ui/grid/filters/elements/ui-select',
                            'selectedPlaceholders' => [
                                'defaultPlaceholder' => __('-- Please select --'),
                            ],
                            'multiple' => false,
                            'searchOptions' => true,
                            'disableLabel' => true,
                            'filterOptions' => true,
                            'selectType' => 'optgroup',
                            'pageLimit' => 20,
                            'options' => [
                                [
                                    'label' => __('All Customer Groups'),
                                    'value' => -1,
                                    '__disableTmpl' => true
                                ],
                                ...array_map(
                                    fn(array $group) => [
                                        'label' => $group['customer_group_code'],
                                        'value' => (int) $group['customer_group_id'],
                                        '__disableTmpl' => true
                                    ],
                                    $this->groupCollectionFactory->create()->getData()
                                ),
                            ],
                            'validation' => [
                                'required-entry' => true,
                                'validate-unique-category-permission' => true
                            ]
                        ],
                    ],
                ],
            ]
        ];
    }

    /**
     * Returns grant configuration.
     *
     * @param array $grant
     * @return array
     */
    private function getGrantConfig(array $grant): array
    {
        return [
            $grant['code'] => [
                'arguments' => [
                    'data' => [
                        'config' => [
                            'label' => $grant['title'],
                            'dataType' => Text::NAME,
                            'formElement' => RadioSet::NAME,
                            'componentType' => Field::NAME,
                            'template' => 'Magento_CatalogPermissions/form/element/checkbox-set',
                            'component' => 'Magento_CatalogPermissions/js/form/element/checkbox-set',
                            'dataScope' => $grant['code'],
                            'visible' => true,
                            'value' => '0',
                            'options' => [
                                [
                                    'value' => '-1',
                                    'label' => __('Allow'),
                                    'secondaryLabel' => __('(Allow)'),
                                    'code' => 'allow',
                                ],
                                [
                                    'value' => '-2',
                                    'label' => __('Deny'),
                                    'secondaryLabel' => __('(Deny)'),
                                    'code' => 'deny',
                                ],
                                [
                                    'value' => '0',
                                    'label' => __('Use parent'),
                                    'secondaryLabel' => '',
                                    'code' => 'default',
                                ],
                            ],
                            ...$grant['config'],
                            'validation' => [
                                'required-entry' => true
                            ],
                        ],
                    ],
                ],
            ]
        ];
    }

    /**
     * Returns grants with their specific configurations.
     *
     * @param int $sortOrder
     * @return array
     */
    private function getGrants(int $sortOrder): array
    {
        return [
            [
                'code' => 'grant_catalog_category_view',
                'title' => __('Browsing Category'),
                'config' => [
                    'sortOrder' => $sortOrder,
                    'grantCode' => 'category'
                ],
            ],
            [
                'code' => 'grant_catalog_product_price',
                'title' => __('Display Product Prices'),
                'config' => [
                    'sortOrder' => $sortOrder + 10,
                    'grantCode' => 'product',
                    'exports' => [
                        'value' => '${ $.parentName }.grant_checkout_items:toggleDisabled',
                        '__disableTmpl' => ['value' => false],
                    ],
                    'imports' => [
                        'toggleDisabled' => '${ $.parentName }.grant_catalog_category_view:value',
                        '__disableTmpl' => ['toggleDisabled' => false,],
                    ]
                ]
            ],
            [
                'code' => 'grant_checkout_items',
                'title' => __('Add to Cart'),
                'config' => [
                    'sortOrder' => $sortOrder + 20,
                    'grantCode' => 'checkout',
                    'imports' => [
                        'toggleDisabled' => '${ $.parentName }.grant_catalog_category_view:value',
                        '__disableTmpl' => ['toggleDisabled' => false,],
                    ]
                ]
            ]
        ];
    }
}
