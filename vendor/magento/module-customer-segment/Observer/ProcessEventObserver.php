<?php
/**
 * Copyright 2015 Adobe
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

namespace Magento\CustomerSegment\Observer;

use Magento\Customer\Model\Session;
use Magento\CustomerSegment\Model\AddViewedProduct;
use Magento\CustomerSegment\Model\Customer;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Registry;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Process customer segment conditions.
 * @SuppressWarnings(PHPMD.CookieAndSessionMisuse)
 */
class ProcessEventObserver implements ObserverInterface
{
    /**
     * ProcessEventObserver constructor
     *
     * @param StoreManagerInterface $storeManager
     * @param Session $customerSession
     * @param Customer $customer
     * @param Registry $coreRegistry
     * @param AddViewedProduct $addViewedProduct
     */
    public function __construct(
        private readonly StoreManagerInterface $storeManager,
        private readonly Session $customerSession,
        private readonly Customer $customer,
        private readonly Registry $coreRegistry,
        private readonly AddViewedProduct $addViewedProduct
    ) {
    }

    /**
     * Match customer segments on supplied event for currently logged in customer or visitor and current website.
     *
     * Can be used for processing just frontend events
     *
     * @param Observer $observer
     * @return void
     * @throws InputException
     * @throws NoSuchEntityException
     */
    public function execute(Observer $observer): void
    {
        $customer = $this->coreRegistry->registry('segment_customer');

        // For visitors use customer instance from customer session
        if (!$customer) {
            $customer = $this->customerSession->getCustomer();
        }

        if ($observer->getEvent()->getName() == 'catalog_controller_product_view') {
            $this->addViewedProduct->execute((int) $observer->getEvent()->getProduct()->getId());
        }

        $this->customer->processEvent(
            $observer->getEvent()->getName(),
            $customer,
            $this->storeManager->getStore()->getWebsite()
        );
    }
}
