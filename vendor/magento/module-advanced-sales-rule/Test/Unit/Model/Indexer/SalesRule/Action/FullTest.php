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

namespace Magento\AdvancedSalesRule\Test\Unit\Model\Indexer\SalesRule\Action;

use Magento\AdvancedSalesRule\Model\ResourceModel\Rule\Condition\Filter;
use Magento\AdvancedRule\Model\Condition\FilterableConditionInterface;
use Magento\AdvancedSalesRule\Model\Indexer\SalesRule\Action\Full;
use Magento\AdvancedRule\Model\Condition\FilterGroupInterface;
use Magento\AdvancedRule\Model\Condition\FilterInterface;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Query\Generator;
use Magento\SalesRule\Model\RuleFactory;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class FullTest extends TestCase
{
    /**
     * @var Full
     */
    private $full;

    /**
     * @var RuleFactory|MockObject
     */
    private $ruleFactory;

    /**
     * @var Filter|MockObject
     */
    private $filterResourceModel;

    /**
     * @var Generator|MockObject
     */
    private $generator;

    /**
     * @var ResourceConnection|MockObject
     */
    private $resourceConnection;

    /**
     * @var AdapterInterface|MockObject
     */
    private $connection;

    protected function setUp(): void
    {
        $this->ruleFactory = $this->createMock(RuleFactory::class);
        $this->filterResourceModel = $this->createMock(Filter::class);
        $this->generator = $this->createMock(Generator::class);
        $this->resourceConnection = $this->createMock(ResourceConnection::class);
        $this->connection = $this->createMock(AdapterInterface::class);
        $this->resourceConnection->method('getConnection')->willReturn($this->connection);

        $this->full = new Full(
            $this->ruleFactory,
            $this->filterResourceModel,
            $this->generator,
            $this->resourceConnection
        );
    }

    public function testExecuteSaveFilters()
    {
        $this->generator->method('generate')->willReturn(new \ArrayIterator([1]));
        $this->connection->method('fetchCol')->willReturn([1]);
        $select = $this->createMock(\Magento\Framework\DB\Select::class);
        $select->method('from')->willReturnSelf();
        $this->connection->method('select')->willReturn($select);
        $rule = $this->createMock(\Magento\SalesRule\Model\Rule::class);
        $rule->method('load')->willReturnSelf();
        $rule->method('getId')->willReturn(1);
        $condition = $this->getMockForAbstractClass(FilterableConditionInterface::class);
        $condition->method('isFilterable')->willReturn(true);
        $filterGroup = $this->getMockForAbstractClass(FilterGroupInterface::class);
        $filter = $this->getMockForAbstractClass(FilterInterface::class);
        $filterGroup->method('getFilters')->willReturn([$filter]);
        $condition->method('getFilterGroups')->willReturn([$filterGroup, $filterGroup]);
        $rule->method('getConditions')->willReturn($condition);
        $this->ruleFactory->method('create')->willReturn($rule);

        $this->filterResourceModel->expects($this->exactly(2))->method('insertFilters');
        $this->full->execute();
    }
}
