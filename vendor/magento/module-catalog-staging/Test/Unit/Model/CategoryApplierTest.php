<?php
/************************************************************************
 *
 * ADOBE CONFIDENTIAL
 * ___________________
 *
 * Copyright 2016 Adobe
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

namespace Magento\CatalogStaging\Test\Unit\Model;

use Magento\Catalog\Model\Category;
use Magento\CatalogStaging\Helper\ReindexPool;
use Magento\CatalogStaging\Model\CategoryApplier;
use Magento\Framework\Indexer\CacheContext;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class CategoryApplierTest extends TestCase
{
    /**
     * @var ReindexPool|MockObject
     */
    private $reindexPool;

    /**
     * @var CacheContext|MockObject
     */
    private $cacheContext;

    /**
     * @var CategoryApplier
     */
    private $model;

    protected function setUp(): void
    {
        $this->reindexPool = $this->createMock(ReindexPool::class);
        $this->cacheContext = $this->createMock(CacheContext::class);

        $this->model = new CategoryApplier(
            $this->reindexPool,
            $this->cacheContext
        );
    }

    public function testExecute()
    {
        $entityIds = [1];

        $this->reindexPool->expects($this->once())
            ->method('reindexList')
            ->with($entityIds);
        $this->cacheContext->expects($this->once())
            ->method('registerEntities')
            ->with(Category::CACHE_TAG, $entityIds);

        $this->model->execute($entityIds);
    }

    public function testExecuteWithNoEntities()
    {
        $this->reindexPool->expects($this->never())->method('reindexList');
        $this->cacheContext->expects($this->never())->method('registerEntities');
        $this->model->execute([]);
    }
}
