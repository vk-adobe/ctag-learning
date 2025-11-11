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

namespace Magento\CatalogStagingPageBuilder\Test\Unit\Plugin\CatalogWidget\Block\Product;

use Magento\CatalogWidget\Block\Product\ProductsList;
use Magento\CatalogStaging\Model\Indexer\Category\Product\PreviewReindex;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Staging\Model\VersionManager;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Magento\CatalogStagingPageBuilder\Plugin\CatalogWidget\Block\Product\ProductsListPlugin;

class ProductsListPluginTest extends TestCase
{
    /**
     * @var VersionManager|MockObject
     */
    private $versionManager;

    /**
     * @var StoreManagerInterface|MockObject
     */
    private $storeManager;

    /**
     * @var StoreInterface|MockObject
     */
    private $store;

    /**
     * @var PreviewReindex|MockObject
     */
    private $previewReindex;
    /**
     * @var ProductsListPlugin
     */
    private $plugin;

    /**
     * @var ProductsList|MockObject
     */
    private $productsList;

    /**
     * @inheritdoc
     */
    protected function setUp(): void
    {
        $this->versionManager = $this->createMock(VersionManager::class);
        $this->storeManager = $this->createMock(StoreManagerInterface::class);
        $this->store = $this->createMock(StoreInterface::class);
        $this->previewReindex = $this->createMock(PreviewReindex::class);
        $this->productsList = $this->createMock(ProductsList::class);

        $this->plugin = new ProductsListPlugin(
            $this->versionManager,
            $this->storeManager,
            $this->previewReindex
        );
    }

    /**
     * Test when request is not for preview page
     *
     * @return void
     * @throws NoSuchEntityException
     */
    public function testBeforeCreateCollectionNotPreviewVersion(): void
    {
        $this->versionManager->expects($this->once())->method('isPreviewVersion')->willReturn(false);
        $this->previewReindex->expects($this->never())->method('reindex');
        $this->plugin->beforeCreateCollection($this->productsList);
    }

    /**
     * Test when `condition_option` is empty for category ID
     *
     * @return void
     * @throws NoSuchEntityException
     */
    public function testBeforeCreateCollectionNoCategoryId(): void
    {
        $this->assertStoreAndCategory();

        $this->productsList->expects($this->once())->method('getData')->willReturnMap([
            ['condition_option', null, null],
            ['condition_option_value', null, null]
        ]);
        $this->previewReindex->expects($this->never())->method('reindex');
        $this->plugin->beforeCreateCollection($this->productsList);
    }

    /**
     * Test when additional category ID associated with cms block and category
     *
     * @return void
     * @throws NoSuchEntityException
     */
    public function testBeforeCreateCollectionSuccess(): void
    {
        $this->assertStoreAndCategory();

        $this->productsList->expects($this->exactly(2))->method('getData')->willReturnMap([
            ['condition_option', null, 'category_ids'],
            ['condition_option_value', null, '123']
        ]);
        $this->previewReindex->expects($this->once())->method('reindex')->with(123, 1);

        $this->plugin->beforeCreateCollection($this->productsList);
    }

    /**
     * Store and category assertion for staging preview
     *
     * @return void
     */
    private function assertStoreAndCategory(): void
    {
        $this->versionManager->expects($this->once())->method('isPreviewVersion')->willReturn(true);
        $this->store->expects($this->once())->method('getId')->willReturn(1);
        $this->storeManager->expects($this->once())->method('getStore')->willReturn($this->store);
    }
}
