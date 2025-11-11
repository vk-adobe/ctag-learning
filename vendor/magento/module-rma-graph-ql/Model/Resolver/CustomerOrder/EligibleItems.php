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
 * is strictly forbidden unless prior written permission is obtained
 * from Adobe.
 */

declare(strict_types=1);

namespace Magento\RmaGraphQl\Model\Resolver\CustomerOrder;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\Rma\Helper\Data as RmaHelper;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\SalesGraphQl\Model\OrderItem\DataProvider as OrderItemProvider;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Resolver for a list of customer order items eligible for return.
 */
class EligibleItems implements ResolverInterface
{
    /**
     * EligibleItems Constructor
     *
     * @param StoreManagerInterface $storeManager
     * @param OrderItemProvider $orderItemProvider
     * @param RmaHelper $helper
     */
    public function __construct(
        private readonly StoreManagerInterface $storeManager,
        private readonly OrderItemProvider     $orderItemProvider,
        private readonly RmaHelper             $helper
    ) {
    }

    /**
     * @inheritdoc
     */
    public function resolve(
        Field $field,
        $context,
        ResolveInfo $info,
        ?array $value = null,
        ?array $args = null
    ): array {
        if (!($value['model'] ?? null) instanceof OrderInterface) {
            throw new LocalizedException(__('"model" value should be specified'));
        }

        /** @var OrderInterface $order */
        $order = $value['model'];

        $itemsList = [];

        foreach ($order->getAllVisibleItems() as $item) {
            $qtyAvailable = $item->getQtyOrdered() - $item->getQtyReturned();

            if ($this->helper->canReturnProduct(
                $item->getProduct(),
                $this->storeManager->getStore()->getId()
            ) && $qtyAvailable > 0) {
                $itemId = (int)$item->getId();
                $this->orderItemProvider->addOrderItemId($itemId);
                $itemsList[] = $this->orderItemProvider->getOrderItemById($itemId);
            }
        }

        return $itemsList;
    }
}
