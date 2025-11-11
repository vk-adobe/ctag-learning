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

namespace Magento\Logging\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Logging\Model\Event;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Magento\Framework\Message\ManagerInterface;
use Magento\Backend\Model\Auth\Session;

/**
 * Class used to log export details in Admin Action Reports.
 *
 * @SuppressWarnings(PHPMD.CookieAndSessionMisuse)
 */
class AdminExportActionObserver implements ObserverInterface
{
    /**
     * @var Event
     */
    private Event $event;

    /**
     * @var RequestInterface
     */
    private RequestInterface $request;

    /**
     * @var RemoteAddress
     */
    private RemoteAddress $remoteAddress;

    /**
     * @var ManagerInterface
     */
    private ManagerInterface $messageManager;

    /**
     * @var Session
     */
    private Session $authSession;

    /**
     * @param Event $event
     * @param RequestInterface $request
     * @param RemoteAddress $remoteAddress
     * @param ManagerInterface $messageManager
     * @param Session $authSession
     */
    public function __construct(
        Event $event,
        RequestInterface $request,
        RemoteAddress $remoteAddress,
        ManagerInterface $messageManager,
        Session $authSession
    ) {
        $this->event = $event;
        $this->request = $request;
        $this->remoteAddress = $remoteAddress;
        $this->messageManager = $messageManager;
        $this->authSession = $authSession;
    }

    /**
     * Execute observer
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $exportObject = $observer->getEvent()->getData('exportObject');
        if ($exportObject) {
            $eventCode = 'admin_export';
            $fullActionName = "{$this->request->getRouteName()}_{$this->request->getControllerName()}" .
                "_{$this->request->getActionName()}";
            $errors = $this->messageManager->getMessages()->getErrors();
            $username = null;
            $userId = null;
            if ($this->authSession->isLoggedIn()) {
                $userId = $this->authSession->getUser()->getId();
                $username = $this->authSession->getUser()->getUsername();
            }

            $this->event->setData(
                [
                    'ip' => $this->remoteAddress->getRemoteAddress(),
                    'user' => $username,
                    'user_id' => $userId,
                    'is_success' => empty($errors),
                    'fullaction' => $fullActionName,
                    'event_code' => $eventCode,
                    'action' => 'export',
                    'info' => $exportObject->getFilename(),
                ]
            );

            $this->event->save();
        }
    }
}
