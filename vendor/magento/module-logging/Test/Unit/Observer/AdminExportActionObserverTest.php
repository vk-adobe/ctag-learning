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

namespace Magento\Logging\Test\Unit\Observer;

use Magento\Framework\Message\Collection;
use Magento\Logging\Model\Event;
use Magento\User\Model\User;
use PHPUnit\Framework\TestCase;
use Magento\Framework\Event\Observer;
use Magento\Logging\Observer\AdminExportActionObserver;
use PHPUnit\Framework\MockObject\MockObject;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Magento\Framework\Message\ManagerInterface;
use Magento\Backend\Model\Auth\Session;
use Magento\ImportExport\Model\Export\Entity\ExportInfo;
use Magento\Framework\App\Request\Http;

class AdminExportActionObserverTest extends TestCase
{
    /** @var AdminExportActionObserver */
    private $observer;

    /** @var User */
    private $user;

    /** @var Event|MockObject */
    private $eventMock;

    /** @var ExportInfo|MockObject */
    private $exportInfoMock;

    /** @var Http|MockObject */
    private $requestMock;

    /** @var RemoteAddress|MockObject */
    private $remoteAddressMock;

    /** @var ManagerInterface|MockObject */
    private $messageManagerMock;

    /** @var Session|MockObject */
    private $authSessionMock;

    /** @var Event|MockObject */
    private $observerEventMock;

    /** @var Observer|MockObject */
    private $observerMock;

    /** @var Collection|MockObject */
    private $collectionMock;

    protected function setUp(): void
    {
        $this->user = $this->createMock(User::class);
        $this->collectionMock = $this->createMock(Collection::class);
        $this->eventMock = $this->createMock(Event::class);
        $this->exportInfoMock = $this->createMock(ExportInfo::class);
        $this->requestMock = $this->createMock(Http::class);
        $this->remoteAddressMock = $this->createMock(RemoteAddress::class);
        $this->messageManagerMock = $this->createMock(ManagerInterface::class);
        $this->authSessionMock = $this->getMockBuilder(Session::class)
            ->addMethods(['getUser'])
            ->onlyMethods(['isLoggedIn'])
            ->disableOriginalConstructor()
            ->getMock();
        $this->observer = new AdminExportActionObserver(
            $this->eventMock,
            $this->requestMock,
            $this->remoteAddressMock,
            $this->messageManagerMock,
            $this->authSessionMock
        );
        $this->observerEventMock = $this->createMock(Event::class);
        $this->observerMock = $this->createMock(Observer::class);
    }

    public function testExecuteWithoutExportObject()
    {
        $this->observerEventMock->expects($this->once())
            ->method('getData')
            ->with('exportObject')
            ->willReturn(null);
        $this->observerMock->expects($this->once())
            ->method('getEvent')
            ->willReturn($this->observerEventMock);
        $this->eventMock->expects($this->never())
            ->method('setData');
        $this->eventMock->expects($this->never())
            ->method('save');

        $this->observer->execute($this->observerMock);
    }

    public function testExecuteWithExportObject(): void
    {
        $this->observerEventMock->expects($this->once())
            ->method('getData')
            ->with('exportObject')
            ->willReturn($this->exportInfoMock);
        $this->observerMock->expects($this->once())
            ->method('getEvent')
            ->willReturn($this->observerEventMock);
        $this->exportInfoMock->expects($this->once())
            ->method('getFilename')
            ->willReturn('catalog_product_20250122_202828.csv');
        $this->requestMock->expects($this->once())
            ->method('getRouteName')
            ->willReturn('adminhtml');
        $this->requestMock->expects($this->once())
            ->method('getControllerName')
            ->willReturn('export');
        $this->requestMock->expects($this->once())
            ->method('getActionName')
            ->willReturn('export');
        $this->remoteAddressMock->expects($this->once())
            ->method('getRemoteAddress')
            ->willReturn('127.0.0.1');
        $this->collectionMock->expects($this->once())
            ->method('getErrors')
            ->willReturn([]);
        $this->messageManagerMock->expects($this->once())
            ->method('getMessages')
            ->willReturn($this->collectionMock);
        $this->authSessionMock->expects($this->once())
            ->method('isLoggedIn')
            ->willReturn(true);
        $this->user->expects($this->once())
            ->method('getId')
            ->willReturn(1);
        $this->user->expects($this->once())
            ->method('getUsername')
            ->willReturn('admin');
        $this->authSessionMock->expects($this->exactly(2))
            ->method('getUser')
            ->willReturn($this->user);
        $this->eventMock->expects($this->once())
            ->method('setData')
            ->with([
                'ip' => '127.0.0.1',
                'user' => 'admin',
                'user_id' => 1,
                'is_success' => true,
                'fullaction' => 'adminhtml_export_export',
                'event_code' => 'admin_export',
                'action' => 'export',
                'info' => 'catalog_product_20250122_202828.csv',
            ]);
        $this->eventMock->expects($this->once())
            ->method('save');

        $this->observer->execute($this->observerMock);
    }
}
