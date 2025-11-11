<?php
/**
 * Copyright 2025 Adobe
 * All Rights Reserved.
 *
 * NOTICE: All information contained herein is, and remains
 * the property of Adobe and its suppliers, if any. The intellectual
 * and technical concepts contained herein are proprietary to Adobe
 * and its suppliers and are protected by all applicable intellectual
 * property laws, including trade secret and copyright laws.
 * Dissemination of this information or reproduction of this material
 * is strictly forbidden unless prior written permission is obtained from
 * Adobe.
 */
declare(strict_types=1);

namespace Magento\CustomerSegment\Model;

use Magento\Customer\Model\Session;
use Magento\Customer\Model\Visitor;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Reports\Model\Event;
use Magento\Reports\Model\Product\Index\ViewedFactory;
use Magento\Reports\Model\ReportStatus;
use Magento\Reports\Observer\EventSaver;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Manage product viewed event
 * @SuppressWarnings(PHPMD.CookieAndSessionMisuse)
 */
class AddViewedProduct
{
    /**
     * AddViewedProduct constructor
     *
     * @param ReportStatus $reportStatus
     * @param StoreManagerInterface $storeManager
     * @param Session $customerSession
     * @param Visitor $customerVisitor
     * @param ViewedFactory $productIndexFactory
     * @param EventSaver $eventSaver
     */
    public function __construct(
        private readonly ReportStatus $reportStatus,
        private readonly StoreManagerInterface $storeManager,
        private readonly Session $customerSession,
        private readonly Visitor $customerVisitor,
        private readonly ViewedFactory $productIndexFactory,
        private readonly EventSaver $eventSaver
    ) {
    }

    /**
     * View Catalog Product action
     *
     * @param int $productId
     * @return void
     * @throws InputException
     * @throws NoSuchEntityException
     */
    public function execute(int $productId): void
    {
        if (!$this->reportStatus->isReportEnabled((string)Event::EVENT_PRODUCT_VIEW)) {
            return;
        }

        $viewData = [
            'product_id' => $productId,
            'store_id' => $this->storeManager->getStore()->getId(),
        ];

        if ($this->customerSession->isLoggedIn()) {
            $viewData['customer_id'] = $this->customerSession->getCustomerId();
        } else {
            $viewData['visitor_id'] = $this->customerVisitor->getId();
        }

        $this->productIndexFactory->create()->setData($viewData)->save()->calculate();
        $this->eventSaver->save(Event::EVENT_PRODUCT_VIEW, $productId);
    }
}
