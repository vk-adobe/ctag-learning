<?php
/************************************************************************
 *
 * ADOBE CONFIDENTIAL
 * ___________________
 *
 * Copyright 2025 Adobe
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

namespace Magento\Staging\Test\Unit\Model\Select;

use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Magento\Staging\Api\Data\UpdateInterface;
use Magento\Staging\Model\Select\Modifier;
use Magento\Staging\Model\StagingList;
use Magento\Staging\Model\VersionManager;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ModifierTest extends TestCase
{
    /**
     * @var Modifier
     */
    private $modifier;

    /**
     * @var StagingList|MockObject
     */
    private $stagingList;

    /**
     * @var VersionManager|MockObject
     */
    private $versionManager;

    /**
     * @var string[]
     */
    private array $stagedTables = ['table1', 'table2'];

    /**
     * @var int
     */
    private int $versionId = 1;

    protected function setUp(): void
    {
        $this->stagingList = $this->createMock(StagingList::class);
        $this->versionManager = $this->createMock(VersionManager::class);
        $this->stagingList->expects($this->once())
            ->method('getEntitiesTables')
            ->willReturn($this->stagedTables);
        $version = $this->createStub(UpdateInterface::class);
        $this->versionManager->method('getVersion')
            ->willReturn($version);
        $version->method('getId')
            ->willReturn($this->versionId);
        $this->modifier = new Modifier($this->stagingList, $this->versionManager);
    }

    public function testModifyWithNoStagedTables(): void
    {
        $fromPart = ['table0' => ['tableName' => 'table0']];
        $wherePart = ['a=1', Select::SQL_AND . ' b=2'];
        $adapter = $this->createStub(AdapterInterface::class);
        $select = $this->createMock(Select::class);
        $select->method('getAdapter')
            ->willReturn($adapter);
        $select->method('getPart')
            ->willReturnMap([
                ['disable_staging_preview', false],
                ['from', $fromPart],
                ['where', $wherePart],
            ]);
        $select->expects($this->never())
            ->method('reset')
            ->with(Select::WHERE);
        $select->expects($this->never())
            ->method('where');
        $select->expects($this->once())
            ->method('setPart')
            ->with(Select::FROM, $fromPart);
        $this->assertSame($select, $this->modifier->modify($select));
    }

    public function testModifyWithStagedTableInFromPart(): void
    {
        $fromPart = ['table1' => ['tableName' => 'table1']];
        $wherePart = ['a=1', Select::SQL_AND . ' b=2'];
        $adapter = $this->createStub(AdapterInterface::class);
        $select = $this->createMock(Select::class);
        $select->method('getAdapter')
            ->willReturn($adapter);
        $select->method('getPart')
            ->willReturnMap([
                ['disable_staging_preview', false],
                ['from', $fromPart],
                ['where', $wherePart],
            ]);
        $select->expects($this->once())
            ->method('reset')
            ->with(Select::WHERE);
        $where = [
            ['a=1 AND b=2', null, Select::TYPE_CONDITION],
            ['table1.created_in <= ?', $this->versionId, null],
            ['table1.updated_in > ?', $this->versionId, null]
        ];
        $select->expects($this->exactly(count($where)))->method('where')
            ->with($this->callback(function (...$params) use (&$where) {
                return $params === array_shift($where);
            }));
        $select->expects($this->once())
            ->method('setPart')
            ->with(Select::FROM, $fromPart);
        $this->assertSame($select, $this->modifier->modify($select));
    }

    public function testModifyWithStagedTableInJoinPart(): void
    {
        $fromPart = [
            'table0' => ['tableName' => 'table0'],
            'table2' => ['tableName' => 'table2', 'joinCondition' => 'table0.id = table2.id']
        ];
        $expectedFromPart = [
            'table0' => ['tableName' => 'table0'],
            'table2' => [
                'tableName' => 'table2',
                'joinCondition' => 'table0.id = table2.id AND (table2.created_in <= 1 AND table2.updated_in > 1)'
            ]
        ];
        $wherePart = ['a=1', Select::SQL_AND . ' b=2'];
        $adapter = $this->createStub(AdapterInterface::class);
        $adapter->method('quoteInto')
            ->willReturnCallback(function ($condition, $value) {
                return str_replace('?', (string) $value, $condition);
            });
        $select = $this->createMock(Select::class);
        $select->method('getAdapter')
            ->willReturn($adapter);
        $select->method('getPart')
            ->willReturnMap([
                ['disable_staging_preview', false],
                ['from', $fromPart],
                ['where', $wherePart],
            ]);
        $select->expects($this->never())
            ->method('reset')
            ->with(Select::WHERE);
        $select->expects($this->never())
            ->method('where');
        $select->expects($this->once())
            ->method('setPart')
            ->with(Select::FROM, $expectedFromPart);
        $this->assertSame($select, $this->modifier->modify($select));
    }

    public function testModifyWithDisabledStagingPreview(): void
    {
        $select = $this->createMock(Select::class);
        $select->expects($this->once())
            ->method('getPart')
            ->with('disable_staging_preview')
            ->willReturn(true);
        $this->assertSame($select, $this->modifier->modify($select));
    }
}
