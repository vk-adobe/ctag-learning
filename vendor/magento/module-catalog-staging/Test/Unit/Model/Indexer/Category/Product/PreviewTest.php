<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magento\CatalogStaging\Test\Unit\Model\Indexer\Category\Product;

use Magento\Catalog\Model\Config;
use Magento\Catalog\Model\Indexer\Category\Product\AbstractAction;
use Magento\Catalog\Model\Indexer\Category\Product\TableMaintainer;
use Magento\CatalogStaging\Model\Indexer\Category\Product\Preview;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Query\Generator;
use Magento\Framework\DB\Select;
use Magento\Framework\EntityManager\MetadataPool;
use Magento\Framework\Search\Request\Dimension;
use Magento\Framework\Search\Request\IndexScopeResolverInterface as TableResolver;
use Magento\Framework\TestFramework\Unit\Helper\ObjectManager;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)
 */
class PreviewTest extends TestCase
{

    /**
     * @var StoreManagerInterface
     */
    private $storeManagerMock;

    /**
     * @var TableResolver
     */
    private $tableResolverMock;

    /**
     * @var Preview
     */
    private $model;

    /**
     * @inheritdoc
     */
    protected function setUp(): void
    {
        $objectManager = new ObjectManager($this);
        $objectManager->prepareObjectManager();
        $selectMock = $this->getMockBuilder(Select::class)
            ->disableOriginalConstructor()
            ->getMock();
        $selectMock->expects($this->any())
            ->method('from')
            ->willReturnSelf();
        $connectionMock = $this->getMockBuilder(AdapterInterface::class)
            ->disableOriginalConstructor()
            ->getMockForAbstractClass();
        $connectionMock->expects($this->any())->method('select')->willReturn($selectMock);
        $resourceMock = $this->createMock(ResourceConnection::class);
        $resourceMock->expects($this->any())->method('getConnection')->willReturn($connectionMock);
        $resourceMock->expects($this->any())->method('getTableName')->willReturnArgument(0);
        $this->storeManagerMock = $this->createMock(StoreManagerInterface::class);
        $configMock =$this->createMock(Config::class);
        $queryGeneratorMock = $this->createMock(Generator::class);
        $metadataPoolMock = $this->createMock(MetadataPool::class);
        $tableMaintainerMock = $this->createMock(TableMaintainer::class);
        $this->tableResolverMock = $this->createMock(TableResolver::class);
        $this->model = new Preview(
            $resourceMock,
            $this->storeManagerMock,
            $configMock,
            $queryGeneratorMock,
            $metadataPoolMock,
            $tableMaintainerMock,
            $this->tableResolverMock
        );
    }

    /**
     * Tests that store is used during reindex
     *
     * @return void
     */
    public function testReindexUsesStoreId(): void
    {
        $storeId = 1;
        $storeMock = $this->getMockBuilder(StoreInterface::class)
            ->disableOriginalConstructor()
            ->addMethods(['getRootCategoryId'])
            ->getMockForAbstractClass();
        $storeMock->expects($this->once())->method('getRootCategoryId')->willReturn(false);
        $this->storeManagerMock->expects($this->once())
            ->method('getStore')
            ->with($storeId)
            ->willReturn($storeMock);
        $this->tableResolverMock->expects($this->atLeastOnce())
            ->method('resolve')
            ->willReturn('catalog_category_product_index_store0');
        $this->model->executeScoped(1, $storeId);
    }

    /**
     * Test that indexer table doesn't have tmp prefix in advance
     *
     * @return void
     */
    public function testGetTemporaryTableAddsTmpPrefix(): void
    {
        $storeId = 1;
        $resolvedTable = AbstractAction::MAIN_INDEX_TABLE;
        $expectedTable = $resolvedTable . Preview::TMP_PREFIX;

        $this->tableResolverMock->expects($this->once())
            ->method('resolve')
            ->with(
                $this->equalTo(AbstractAction::MAIN_INDEX_TABLE),
                $this->callback(function ($dimensions) use ($storeId) {
                    return $dimensions[0] instanceof Dimension &&
                        $dimensions[0]->getName() === Store::ENTITY &&
                        $dimensions[0]->getValue() === $storeId;
                })
            )
            ->willReturn($resolvedTable);

        $result = $this->model->getTemporaryTable($storeId);

        $this->assertSame($expectedTable, $result);
    }

    /**
     * Test that indexer table already have tmp prefix in advance
     *
     * @return void
     */
    public function testGetTemporaryTableAlreadyHasTmpPrefix(): void
    {
        $storeId = 1;
        $resolvedTable = AbstractAction::MAIN_INDEX_TABLE;
        $expectedTable = $resolvedTable . Preview::TMP_PREFIX;

        $this->tableResolverMock->expects($this->once())
            ->method('resolve')
            ->with(
                $this->equalTo(AbstractAction::MAIN_INDEX_TABLE),
                $this->callback(function ($dimensions) use ($storeId) {
                    return $dimensions[0] instanceof Dimension &&
                        $dimensions[0]->getName() === Store::ENTITY &&
                        $dimensions[0]->getValue() === $storeId;
                })
            )
            ->willReturn($expectedTable);

        $result = $this->model->getTemporaryTable($storeId);

        $this->assertSame($expectedTable, $result);
    }
}
