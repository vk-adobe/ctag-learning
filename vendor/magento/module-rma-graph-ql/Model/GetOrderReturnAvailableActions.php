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

namespace Magento\RmaGraphQl\Model;

use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Rma\Helper\Data;
use Magento\Sales\Model\Order;
use Magento\SalesGraphQl\Api\OrderAvailableActionProviderInterface;
use Magento\Store\Model\StoreManagerInterface;

class GetOrderReturnAvailableActions implements OrderAvailableActionProviderInterface
{
    /**
     * @param Data $rmaData
     * @param StoreManagerInterface $storeManager
     * @param GetQtyReturnRequested $getQtyReturnRequested
     */
    public function __construct(
        private readonly Data $rmaData,
        private readonly StoreManagerInterface $storeManager,
        private readonly GetQtyReturnRequested $getQtyReturnRequested
    ) {
    }

    /**
     * Get return available action
     *
     * @param Order $order
     * @return array|string[]
     * @throws NoSuchEntityException
     */
    public function execute(Order $order): array
    {
        if (!$this->rmaData->canCreateRma($order)) {
            return [];
        }

        foreach ($order->getAllVisibleItems() as $item) {
            if ($this->rmaData->canReturnProduct($item->getProduct(), $this->storeManager->getStore()->getId()) &&
                $item->getQtyOrdered() > $this->getQtyReturnRequested->execute((int)$item->getId())
            ) {
                return ['RETURN'];
            }
        }

        return [];
    }
}
