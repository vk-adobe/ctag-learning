<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magento\CatalogStaging\Test\Unit\Model\Indexer\Category\Product;

use Magento\Catalog\Api\CategoryRepositoryInterface;
use Magento\Catalog\Model\Category;
use Magento\CatalogStaging\Model\Indexer\Category\Product\Preview;
use Magento\CatalogStaging\Model\Indexer\Category\Product\PreviewReindex;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Search\Request\IndexScopeResolverInterface as TableResolver;
use Magento\Framework\TestFramework\Unit\Helper\ObjectManager;
use PHPUnit\Framework\MockObject\Exception;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)
 */
class PreviewReindexTest extends TestCase
{
    /**
     * @var MockObject
     */
    private $resourceConnectionMock;

    /**
     * @var MockObject
     */
    private $previewMock;

    /**
     * @var MockObject
     */
    private $categoryRepositoryMock;

    /**
     * @var MockObject
     */
    private $requestMock;

    /**
     * @var PreviewReindex
     */
    private $model;

    /**
     * @var TableResolver
     */
    private $tableResolverMock;

    /**
     * @inheritdoc
     */
    protected function setUp(): void
    {
        $this->resourceConnectionMock = $this->createMock(ResourceConnection::class);
        $this->resourceConnectionMock->method('getTableName')
            ->willReturnArgument(0);
        $this->previewMock = $this->getMockBuilder(
            Preview::class
        )->disableOriginalConstructor()
            ->getMock();
        $this->categoryRepositoryMock = $this->getMockBuilder(CategoryRepositoryInterface::class)
            ->disableOriginalConstructor()
            ->getMockForAbstractClass();
        $this->requestMock = $this->getMockBuilder(RequestInterface::class)
            ->disableOriginalConstructor()
            ->getMockForAbstractClass();
        $objectManager = new ObjectManager($this);

        $connection = $this->getMockBuilder(AdapterInterface::class)
            ->disableOriginalConstructor()
            ->getMockForAbstractClass();

        $resource = $this->getMockBuilder(ResourceConnection::class)
            ->onlyMethods([
                'getConnection',
                'getTableName'
            ])
            ->disableOriginalConstructor()
            ->getMock();
        $resource->expects($this->any())
            ->method('getConnection')
            ->willReturn($connection);
        $resource->expects($this->any())->method('getTableName')->willReturnArgument(0);

        $this->tableResolverMock =
            $this->createMock(TableResolver::class);

        $this->model = $objectManager->getObject(
            PreviewReindex::class,
            [
                'resourceConnection' => $this->resourceConnectionMock,
                'preview' => $this->previewMock,
                'categoryRepository' => $this->categoryRepositoryMock,
                'tableResolver' => $this->tableResolverMock
            ]
        );
    }

    /**
     * Test `Reindex` method when tables not mapped
     *
     * @return void
     * @throws Exception
     * @throws NoSuchEntityException
     */
    public function testReindexAlreadyMapped(): void
    {
        $categoryId = 1;
        $storeId = 0;
        $indexTable = 'index_tmp';
        $indexTableTmp = 'index_tmp';

        $this->mockReindex($categoryId, $storeId, $indexTable, $indexTableTmp);
        $this->resourceConnectionMock->expects($this->never())
            ->method('setMappedTableName')
            ->with($indexTable, $indexTableTmp);

        $this->model->reindex($categoryId, $storeId);
    }

    /**
     * Test `Reindex` method when tables not mapped
     *
     * @return void
     * @throws NoSuchEntityException
     * @throws Exception
     */
    public function testReindex(): void
    {
        $categoryId = 1;
        $storeId = 0;
        $indexTable = 'catalog_category_product_index_store0';
        $indexTableTmp = 'index_tmp';

        $this->mockReindex($categoryId, $storeId, $indexTable, $indexTableTmp);

        $this->resourceConnectionMock->expects($this->once())
            ->method('setMappedTableName')
            ->with($indexTable, $indexTableTmp);

        $this->model->reindex($categoryId, $storeId);
    }

    /**
     * Assert common utilities inside `Reindex` method
     *
     * @param $categoryId
     * @param $storeId
     * @param $indexTable
     * @param $indexTableTmp
     * @return void
     * @throws Exception
     */
    private function mockReindex($categoryId, $storeId, $indexTable, $indexTableTmp): void
    {
        $categoryMock = $this->createMock(Category::class);
        $this->categoryRepositoryMock->expects($this->once())
            ->method('get')
            ->with($categoryId)
            ->willReturn($categoryMock);

        $this->previewMock->expects($this->once())
            ->method('executeScoped')
            ->with($categoryId, $storeId);
        $this->tableResolverMock->expects($this->atLeastOnce())
            ->method('resolve')
            ->willReturn($indexTable);
        $this->previewMock->expects($this->once())
            ->method('getTemporaryTable')
            ->willReturn($indexTableTmp);
    }
}
