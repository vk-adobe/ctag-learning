<?php
/************************************************************************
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
 ***********************************************************************/
declare(strict_types=1);

namespace Magento\Rma\Test\Unit\Block\Adminhtml\Rma;

use Magento\Framework\ObjectManagerInterface;
use Magento\Rma\Block\Adminhtml\Rma\NewRma;
use Magento\Framework\TestFramework\Unit\Helper\ObjectManager;
use Magento\Sales\Model\Order;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;
use Magento\Backend\Block\Widget\Context;
use Magento\Rma\Helper\Data;
use Magento\Framework\Registry;
use Magento\Framework\App\RequestInterface;
use Magento\Backend\Block\Widget\Button;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Helper\SecureHtmlRenderer;

/**
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)
 */
class NewRmaTest extends TestCase
{
    /** @var Context|MockObject */
    private $contextMock;

    /** @var Data|MockObject */
    private $rmaDataMock;

    /** @var Registry|MockObject */
    private $registryMock;

    /** @var Button|MockObject */
    private $buttonListMock;

    /** @var SecureHtmlRenderer */
    private $secureRendererMock;

    /** @var RequestInterface|MockObject */
    private $requestMock;

    /** @var Order|MockObject */
    private $orderMock;

    /** @var ObjectManager|MockObject */
    private $objectManager;

    protected function setUp(): void
    {
        $this->secureRendererMock = $this->createMock(SecureHtmlRenderer::class);
        $this->objectManager = new ObjectManager($this);
        $this->prepareObjectManager([
            [
                SecureHtmlRenderer::class,
                $this->secureRendererMock
            ]
        ]);
        $this->registryMock = $this->createMock(Registry::class);
        $this->orderMock = $this->createMock(Order::class);
        $this->registryMock->method('registry')->willReturn($this->orderMock);
        $this->contextMock = $this->createMock(Context::class);
        $this->contextMock->method('getUrlBuilder')->willReturn($this->createMock(UrlInterface::class));
        $this->buttonListMock = $this->createMock(Button\ButtonList::class);
        $this->contextMock->method('getButtonList')->willReturn($this->buttonListMock);
        $this->requestMock = $this->getMockBuilder(RequestInterface::class)
            ->disableOriginalConstructor()
            ->addMethods(['getRequestUri', 'getServer'])
            ->getMockForAbstractClass();
        $this->contextMock->method('getRequest')->willReturn($this->requestMock);
        $this->rmaDataMock = $this->createMock(Data::class);
    }

    /**
     * Data provider for testConstructWithReferer
     * Provides two cases: with referer as a string and with referer as null
     */
    public function refererDataProvider(): array
    {
        return [
            'referer as string' => ['https://example.com/customer/index/edit/', true],
            'referer as null' => [null, false],
        ];
    }

    /**
     * Test case to verify behavior based on referer value
     * @dataProvider refererDataProvider
     */
    public function testConstructWithReferer($referer, $shouldUpdateButton): void
    {
        $this->orderMock->method('getId')->willReturn(123);
        $this->requestMock->method('getServer')
            ->willReturnCallback(function ($key) use ($referer) {
                if ($key === 'HTTP_REFERER') {
                    return $referer;
                }
                return null;
            });

        $this->rmaDataMock->method('canCreateRma')->willReturn(true);
        $this->buttonListMock->expects($this->exactly(4))
            ->method('update')
            ->willReturnOnConsecutiveCalls(
                ['reset', 'label', $this->equalTo(__('Cancel'))],
                ['reset', 'class', $this->equalTo('cancel')],
                ['reset', 'onclick', $this->equalTo("setLocation('adminhtml/*/')")],
                ['save', 'label', $this->equalTo('Submit Returns')]
            );

        if ($shouldUpdateButton) {
            $this->buttonListMock->expects($this->once())
                ->method('remove')
                ->with($this->equalTo('back'));
        }
        $this->callNewRma();
    }

    /**
     * Prepare the object manager mock for dependencies.
     */
    private function prepareObjectManager($map)
    {
        $objectManagerMock = $this->getMockBuilder(ObjectManagerInterface::class)
            ->addMethods(['getInstance'])
            ->getMockForAbstractClass();
        $objectManagerMock->expects($this->any())->method('getInstance')->willReturnSelf();
        $objectManagerMock->expects($this->any())
            ->method('get')
            ->willReturnMap($map);
        $reflectionClass = new \ReflectionClass(\Magento\Framework\App\ObjectManager::class);
        $reflectionProperty = $reflectionClass->getProperty('_instance');
        $reflectionProperty->setAccessible(true);
        $reflectionProperty->setValue(null, $objectManagerMock);
    }

    private function callNewRma(): void
    {
        $this->objectManager->getObject(
            NewRma::class,
            [
                'context' => $this->contextMock,
                'rmaData' => $this->rmaDataMock,
                'registry' => $this->registryMock,
                'data' => []
            ]
        );
    }
}
