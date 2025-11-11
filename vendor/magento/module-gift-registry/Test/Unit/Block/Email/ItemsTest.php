<?php
/************************************************************************
 *
 * ADOBE CONFIDENTIAL
 * ___________________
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

 * ************************************************************************
 */

declare(strict_types=1);

namespace Magento\GiftRegistry\Test\Unit\Block\Email;

use PHPUnit\Framework\TestCase;
use Magento\GiftRegistry\Block\Email\Items;
use Magento\GiftRegistry\Model\ResourceModel\Item;
use Magento\Framework\View\Element\Template\Context;
use Magento\GiftRegistry\Model\ResourceModel\Item\CollectionFactory;

class ItemsTest extends TestCase
{
    /**
     * @var Items|null
     */
    private $items = null;

    /**
     * @var Item|\PHPUnit\Framework\MockObject\MockObject
     */
    private $item = null;

    protected function setUp(): void
    {
        $this->items = new Items(
            $this->createMock(Context::class),
            [],
            $this->createMock(CollectionFactory::class)
        );
    }

    public function testGetQtyOrdered()
    {
        $this->assertEquals(0, $this->items->getQtyOrdered($this->item));
    }

    public function testGetQtyFulfilled()
    {
        $this->item = $this->getMockBuilder(Item::class)
            ->addMethods(['getQtyFulfilled'])
            ->disableOriginalConstructor()
            ->getMock();
        $this->item->expects($this->once())->method('getQtyFulfilled')->willReturn(25);

        $this->assertEquals(25, $this->items->getQtyFulfilled($this->item));
    }
}
