<?php
/************************************************************************
 * Copyright 2014 Adobe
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
 ***********************************************************************/
declare(strict_types=1);

namespace Magento\Rma\Test\Unit\Block\Adminhtml\Order\View\Tab;

use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Registry;
use Magento\Framework\TestFramework\Unit\Helper\ObjectManager;
use Magento\Rma\Block\Adminhtml\Order\View\Tab\Rma;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Item;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Order RMA tab test
 */
class RmaTest extends TestCase
{
    /**
     * @var ObjectManager
     */
    protected $objectManager;

    /**
     * @var Rma
     */
    protected $rmaTab;

    /**
     * @var MockObject
     */
    protected $registryMock;

    /**
     * @var Order|MockObject
     */
    protected $orderMock;

    /**
     * @var Item|MockObject
     */
    protected $orderItemMock;

    /**
     * @var AuthorizationInterface|MockObject
     */
    protected $authorizationMock;

    protected function setUp(): void
    {
        $this->objectManager = new ObjectManager($this);

        $this->registryMock = $this->getMockBuilder(Registry::class)
            ->disableOriginalConstructor()
            ->getMock();
        $this->orderMock = $this->createMock(Order::class);
        $this->orderItemMock = $this->createPartialMock(
            Item::class,
            ['getQtyReturned', 'getQtyShipped']
        );
        $this->registryMock->expects($this->any())
            ->method('registry')
            ->with('current_order')
            ->willReturn($this->orderMock);
        $this->orderMock->expects($this->any())
            ->method('getItemsCollection')
            ->willReturn([$this->orderItemMock]);
        $this->authorizationMock = $this->getMockBuilder(AuthorizationInterface::class)
            ->disableOriginalConstructor()
            ->getMock();

        $this->rmaTab = $this->objectManager->getObject(
            Rma::class,
            [
                'coreRegistry' => $this->registryMock,
                '_authorization' => $this->authorizationMock
            ]
        );
    }

    public function testCanShowTabWhenProductShipped()
    {
        $expectedResult = true;
        $this->configureAuthoriseMockAllowAction(true);
        $this->orderItemMock->expects($this->any())
            ->method('getQtyShipped')
            ->willReturn(1);
        $this->orderItemMock->expects($this->any())
            ->method('getQtyReturned')
            ->willReturn(0);
        $this->assertEquals($expectedResult, $this->rmaTab->canShowTab());
    }

    public function testCanShowTabWhenProductReturned()
    {
        $expectedResult = true;
        $this->configureAuthoriseMockAllowAction(true);
        $this->orderItemMock->expects($this->any())
            ->method('getQtyShipped')
            ->willReturn(0);
        $this->orderItemMock->expects($this->any())
            ->method('getQtyReturned')
            ->willReturn(1);
        $this->assertEquals($expectedResult, $this->rmaTab->canShowTab());
    }

    public function testCanNotShowTabWhenProductNotShipped()
    {
        $expectedResult = false;
        $this->configureAuthoriseMockAllowAction(true);
        $this->orderItemMock->expects($this->any())
            ->method('getQtyShipped')
            ->willReturn(0);
        $this->orderItemMock->expects($this->any())
            ->method('getQtyReturned')
            ->willReturn(0);
        $this->assertEquals($expectedResult, $this->rmaTab->canShowTab());
    }

    public function testCanShowTabWithRestrictedAdmin()
    {
        $expectedResult = false;
        $this->configureAuthoriseMockAllowAction(false);
        $this->orderItemMock->expects($this->never())
            ->method('getQtyShipped');
        $this->orderItemMock->expects($this->never())
            ->method('getQtyReturned');
        $this->assertEquals($expectedResult, $this->rmaTab->canShowTab());
    }

    private function configureAuthoriseMockAllowAction($isAuthorised)
    {
        $this->authorizationMock->expects($this->once())
            ->method('isAllowed')
            ->willReturn($isAuthorised);
    }
}
