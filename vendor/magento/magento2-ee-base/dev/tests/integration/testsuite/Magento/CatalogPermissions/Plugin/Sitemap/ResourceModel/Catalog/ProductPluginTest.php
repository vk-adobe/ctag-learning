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
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\CatalogPermissions\App\ConfigInterface;
use Magento\CatalogPermissions\Model\Permission;
use Magento\CatalogPermissions\Test\Fixture\Permission as PermissionFixture;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Indexer\Test\Fixture\Indexer;
use Magento\Sitemap\Model\ResourceModel\Catalog\Product;
use \Magento\Store\Model\Store as DefaultStore;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorage;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

class ProductPluginTest extends TestCase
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
     * @throws LocalizedException
     * @throws NoSuchEntityException
     * @throws \Zend_Db_Statement_Exception
     */
    #[
        AppArea('adminhtml'),
        DbIsolation(false),
        Config('catalog/magento_catalogpermissions/enabled', 1, 'store', 'default'),
        Config('catalog/magento_catalogpermissions/grant_catalog_category_view', ConfigInterface::GRANT_ALL),
        DataFixture(CategoryFixture::class, as: 'category1'),
        DataFixture(CategoryFixture::class, as: 'category2'),
        DataFixture(CategoryFixture::class, ['parent_id' => '$category1.id$'], as: 'category3'),
        DataFixture(ProductFixture::class, ['category_ids' => ['$category1.id$']], as:'p1'),
        DataFixture(ProductFixture::class, ['category_ids' => ['$category2.id$']], as:'p2'),
        DataFixture(ProductFixture::class, ['category_ids' => ['$category3.id$']], as:'p3'),
        DataFixture(ProductFixture::class, as:'p4'),
        DataFixture(
            PermissionFixture::class,
            [
                'category_id' => 2,
                'customer_group_id' => 0,
                'grant_catalog_category_view' => Permission::PERMISSION_DENY,
                'grant_catalog_product_price' => Permission::PERMISSION_DENY,
                'grant_checkout_items' => Permission::PERMISSION_DENY,
            ]
        ),
        DataFixture(
            PermissionFixture::class,
            [
                'category_id' => '$category1.id$',
                'customer_group_id' => 0,
                'grant_catalog_category_view' => Permission::PERMISSION_ALLOW,
                'grant_catalog_product_price' => Permission::PERMISSION_ALLOW,
                'grant_checkout_items' => Permission::PERMISSION_ALLOW,
            ]
        ),
        DataFixture(Indexer::class, as: 'indexer')
    ]
    public function testGetCollectionBasedOnPermissionFromDefaultPublicSharedCatalog()
    {
        $p1 = $this->fixtures->get('p1');
        $p2 = $this->fixtures->get('p2');
        $p3 = $this->fixtures->get('p3');
        $p4 = $this->fixtures->get('p4');

        $model = Bootstrap::getObjectManager()->create(
            Product::class
        );
        $products = $model->getCollection(DefaultStore::DISTRO_STORE_ID);
        $this->assertCount(2, $products, 'Number of loaded products is incorrect');
        $this->assertArrayHasKey($p1->getId(), $products);
        $this->assertArrayNotHasKey($p2->getId(), $products);
        $this->assertArrayHasKey($p3->getId(), $products);
        $this->assertArrayNotHasKey($p4->getId(), $products);
    }
}
