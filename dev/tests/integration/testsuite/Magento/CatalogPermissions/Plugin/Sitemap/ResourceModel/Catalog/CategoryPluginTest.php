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

namespace Magento\CatalogPermissions\Plugin\Sitemap\ResourceModel\Catalog;

use Magento\Catalog\Test\Fixture\Category as CategoryFixture;
use Magento\CatalogPermissions\App\ConfigInterface;
use Magento\CatalogPermissions\Model\Permission as CatalogPermissions;
use Magento\CatalogPermissions\Test\Fixture\Permission;
use Magento\Indexer\Test\Fixture\Indexer;
use Magento\Sitemap\Model\ResourceModel\Catalog\Category;
use \Magento\Store\Model\Store as DefaultStore;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorage;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

class CategoryPluginTest extends TestCase
{
    /**
     * @var DataFixtureStorage
     */
    private $fixtures;

    /**
     * @inheritDoc
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->fixtures = DataFixtureStorageManager::getStorage();
    }

    /**
     * @return void
     */
    #[
        AppArea('adminhtml'),
        DbIsolation(false),
        Config('catalog/magento_catalogpermissions/enabled', 1, 'store', 'default'),
        Config('catalog/magento_catalogpermissions/grant_catalog_category_view', ConfigInterface::GRANT_ALL),
        DataFixture(CategoryFixture::class, as: 'category1'),
        DataFixture(CategoryFixture::class, as: 'category2'),
        DataFixture(CategoryFixture::class, ['parent_id' => '$category1.id$'], as: 'category3'),
        DataFixture(
            Permission::class,
            [
                'category_id' => 2,
                'customer_group_id' => 0,
                'grant_catalog_category_view' => CatalogPermissions::PERMISSION_DENY,
                'grant_catalog_product_price' => CatalogPermissions::PERMISSION_DENY,
                'grant_checkout_items' => CatalogPermissions::PERMISSION_DENY,
            ]
        ),
        DataFixture(
            Permission::class,
            [
                'category_id' => '$category1.id$',
                'customer_group_id' => 0,
                'grant_catalog_category_view' => CatalogPermissions::PERMISSION_ALLOW,
                'grant_catalog_product_price' => CatalogPermissions::PERMISSION_ALLOW,
                'grant_checkout_items' => CatalogPermissions::PERMISSION_ALLOW,
            ]
        ),
        DataFixture(Indexer::class, as: 'indexer')
    ]
    public function testGetCollectionAllDefaultStoreCustomPublicSharedCatalog()
    {
        $c1 = $this->fixtures->get('category1');
        $c2 = $this->fixtures->get('category2');
        $c3 = $this->fixtures->get('category3');

        $model = Bootstrap::getObjectManager()->create(
            Category::class
        );

        $categories = $model->getCollection(DefaultStore::DISTRO_STORE_ID);
        $this->assertCount(2, $categories, 'Number of loaded categories is incorrect');
        $this->assertArrayHasKey($c1->getId(), $categories);
        $this->assertArrayNotHasKey($c2->getId(), $categories);
        $this->assertArrayHasKey($c3->getId(), $categories);
    }
}
