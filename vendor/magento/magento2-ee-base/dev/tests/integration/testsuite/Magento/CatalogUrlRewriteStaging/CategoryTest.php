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

namespace Magento\CatalogUrlRewriteStaging;

use Magento\Catalog\Api\Data\CategoryInterface;
use Magento\Catalog\Model\CategoryFactory;
use Magento\Catalog\Test\Fixture\AssignProducts as AssignProductsFixture;
use Magento\Catalog\Test\Fixture\Category as CategoryFixture;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\CatalogStaging\Api\CategoryStagingInterface;
use \Magento\CatalogUrlRewrite\Model\ResourceModel\Category\Product as CatalogUrlRewriteResource;
use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Staging\Model\VersionManager;
use Magento\Staging\Test\Fixture\Update as UpdateFixture;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorage;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Helper\Bootstrap;
use Monolog\Test\TestCase;

class CategoryTest extends TestCase
{
    /**
     * @var MutableScopeConfigInterface
     */
    private $mutableConfig;

    /**
     * @var VersionManager
     */
    private $versionManager;

    /**
     * @var CategoryStagingInterface
     */
    private $categoryStaging;

    /**
     * @var CategoryFactory
     */
    private $categoryFactory;

    /**
     * @var CatalogUrlRewriteResource
     */
    private $catalogUrlRewriteResource;

    /**
     * @var DataFixtureStorage
     */
    private $fixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $objectManager = Bootstrap::getObjectManager();
        $this->mutableConfig = $objectManager->get(MutableScopeConfigInterface::class);
        $this->versionManager = $objectManager->get(VersionManager::class);
        $this->categoryStaging = $objectManager->get(CategoryStagingInterface::class);
        $this->categoryFactory = $objectManager->get(CategoryFactory::class);
        $this->catalogUrlRewriteResource = $objectManager->get(CatalogUrlRewriteResource::class);
        $this->fixtures = DataFixtureStorageManager::getStorage();
    }

    public function tearDown(): void
    {
        $this->mutableConfig->setValue('catalog/seo/generate_category_product_rewrites', 0);
        parent::tearDown();
    }

    #[
        DataFixture(CategoryFixture::class, as: 'category'),
        DataFixture(UpdateFixture::class, as: 'schedule'),
        DataFixture(ProductFixture::class, as: 'product'),
        DataFixture(AssignProductsFixture::class, ['category' => '$category$', 'products' => ['$product$']]),

    ]
    public function testShouldNotGenerateUrlRewrites(): void
    {
        $category = $this->fixtures->get('category');
        $update = $this->fixtures->get('schedule');
        $select  = $this->catalogUrlRewriteResource->getConnection()
            ->select()
            ->from($this->catalogUrlRewriteResource->getMainTable(), 'COUNT(*)')
            ->where('category_id = ?', $category->getId());
        $this->assertEquals(0, $this->catalogUrlRewriteResource->getConnection()->fetchOne($select));
        $this->mutableConfig->setValue('catalog/seo/generate_category_product_rewrites', 1);
        $this->schedule((int) $category->getId(), (int) $update->getId(), ['name' => 'Category Updated']);
        $this->assertEquals(0, $this->catalogUrlRewriteResource->getConnection()->fetchOne($select));
    }

    private function schedule(int $categoryId, int $updateId, array $data): CategoryInterface
    {
        $currentVersionId = $this->versionManager->getCurrentVersion()->getId();
        $category = $this->categoryFactory->create();
        $category->setStoreId(0);
        $category->load($categoryId);
        $category->addData($data);
        $category = $this->categoryFactory->create(['data' => $category->getData()]);
        $category->isObjectNew(true);
        $this->versionManager->setCurrentVersionId($updateId);
        try {
            $this->categoryStaging->schedule($category, $updateId);
            $category = $this->categoryFactory->create();
            $category->setStoreId(0);
            $category->load($categoryId);
            return $category;
        } finally {
            $this->versionManager->setCurrentVersionId($currentVersionId);
        }
    }
}
