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

namespace Magento\Staging\Test\Unit\Plugin\Framework\DB\Adapter;

use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Magento\Staging\Model\Select\Modifier;
use Magento\Staging\Plugin\Framework\DB\Adapter\AdapterPlugin;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class AdapterPluginTest extends TestCase
{
    /**
     * @var AdapterPlugin
     */
    private $adapterPlugin;

    /**
     * @var Modifier|MockObject
     */
    private $selectModifier;

    protected function setUp(): void
    {
        $this->selectModifier = $this->createMock(Modifier::class);
        $this->adapterPlugin = new AdapterPlugin($this->selectModifier);
    }

    public function testBeforeUpdateFromSelect(): void
    {
        $select = $this->createMock(Select::class);
        $table = 'table';
        $selectClone = $this->createMock(Select::class);
        $this->selectModifier->expects($this->once())
            ->method('modify')
            ->with($select)
            ->willReturn($selectClone);

        $this->assertEquals([$selectClone, $table], $this->adapterPlugin->beforeUpdateFromSelect(
            $this->createStub(AdapterInterface::class),
            $select,
            $table
        ));
    }
}
