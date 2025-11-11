<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magento\GiftWrapping\Model\Plugin;

use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\Data\OrderItemInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Api\Data\OrderSearchResultInterface;

class OrderItemGiftWrapping
{
    /**
     * Get Gift Wrapping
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

        foreach ($resultEntity->getItems() as $orderItem) {
            $this->processOrderItemGiftWrapping($orderItem);
        }

        return $resultEntity;
    }

    /**
     * Adds order item gift wrapping
     *
     * @param OrderRepositoryInterface $subject
     * @param OrderSearchResultInterface $resultEntity
     * @return OrderSearchResultInterface
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterGetList(
        OrderRepositoryInterface $subject,
        OrderSearchResultInterface $resultEntity
    ) {
        /** @var OrderInterface $entity */
        foreach ($resultEntity->getItems() as $entity) {
            $this->afterGet($subject, $entity);
        }
        return $resultEntity;
    }

    /**
     * Set order item gift wrapping extension attributes
     *
     * @param OrderItemInterface $resultEntity
     * @return void
     */
    private function processOrderItemGiftWrapping(OrderItemInterface $resultEntity): void
    {
        $extensionAttributes = $resultEntity->getExtensionAttributes();

        $extensionAttributes->setGwId($resultEntity->getGwId());
        $extensionAttributes->setGwBasePrice($resultEntity->getGwBasePrice());
        $extensionAttributes->setGwPrice($resultEntity->getGwPrice());
        $extensionAttributes->setGwBaseTaxAmount($resultEntity->getGwBaseTaxAmount());
        $extensionAttributes->setGwTaxAmount($resultEntity->getGwTaxAmount());
        $extensionAttributes->setGwBasePriceInvoiced($resultEntity->getGwBasePriceInvoiced());
        $extensionAttributes->setGwPriceInvoiced($resultEntity->getGwPriceInvoiced());
        $extensionAttributes->setGwBaseTaxAmountInvoiced($resultEntity->getGwBaseTaxAmountInvoiced());
        $extensionAttributes->setGwTaxAmountInvoiced($resultEntity->getGwTaxAmountInvoiced());
        $extensionAttributes->setGwBasePriceRefunded($resultEntity->getGwBasePriceRefunded());
        $extensionAttributes->setGwPriceRefunded($resultEntity->getGwPriceRefunded());
        $extensionAttributes->setGwBaseTaxAmountRefunded($resultEntity->getGwBaseTaxAmountRefunded());
        $extensionAttributes->setGwTaxAmountRefunded($resultEntity->getGwTaxAmountRefunded());

        $resultEntity->setExtensionAttributes($extensionAttributes);
    }
}
