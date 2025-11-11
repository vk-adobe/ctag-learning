<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
namespace Magento\CustomerBalance\Model\Plugin;

use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\Data\OrderSearchResultInterface;
use Magento\Sales\Api\OrderRepositoryInterface;

/**
 * Class OrderGet
 */
class OrderRepository
{
    /**
     * Get customer balance
     *
     * @param OrderRepositoryInterface $subject
     * @param OrderInterface $resultEntity
     * @return OrderInterface
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterGet(
        OrderRepositoryInterface $subject,
        OrderInterface $resultEntity
    ) {
        $extensionAttributes = $resultEntity->getExtensionAttributes();

        $extensionAttributes->setBaseCustomerBalanceAmount($resultEntity->getBaseCustomerBalanceAmount());
        $extensionAttributes->setCustomerBalanceAmount($resultEntity->getCustomerBalanceAmount());

        $extensionAttributes->setBaseCustomerBalanceInvoiced($resultEntity->getBaseCustomerBalanceInvoiced());
        $extensionAttributes->setCustomerBalanceInvoiced($resultEntity->getCustomerBalanceInvoiced());

        $extensionAttributes->setBaseCustomerBalanceRefunded($resultEntity->getBaseCustomerBalanceRefunded());
        $extensionAttributes->setCustomerBalanceRefunded($resultEntity->getCustomerBalanceRefunded());

        $extensionAttributes->setBaseCustomerBalanceTotalRefunded($resultEntity->getBsCustomerBalTotalRefunded());
        $extensionAttributes->setCustomerBalanceTotalRefunded($resultEntity->getCustomerBalTotalRefunded());

        $resultEntity->setExtensionAttributes($extensionAttributes);

        return $resultEntity;
    }

    /**
     * Add customer balance to order list items
     *
     * @param OrderRepositoryInterface $subject
     * @param OrderSearchResultInterface $resultOrder
     * @return OrderSearchResultInterface
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterGetList(
        OrderRepositoryInterface $subject,
        OrderSearchResultInterface $resultOrder
    ) {
        /** @var OrderInterface $order */
        foreach ($resultOrder->getItems() as $order) {
            $this->afterGet($subject, $order);
        }
        return $resultOrder;
    }
}
