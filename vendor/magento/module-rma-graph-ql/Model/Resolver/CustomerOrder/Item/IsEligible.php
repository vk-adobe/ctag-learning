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

namespace Magento\RmaGraphQl\Model\Resolver\CustomerOrder\Item;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\Rma\Helper\Data as RmaHelper;
use Magento\Sales\Api\Data\OrderItemInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Resolver for eligible_for_return flag
 */
class IsEligible implements ResolverInterface
{
    /**
     * IsEligible Constructor
     *
     * @param StoreManagerInterface $storeManager
     * @param RmaHelper $helper
     */
    public function __construct(
        private readonly StoreManagerInterface $storeManager,
        private readonly RmaHelper $helper
    ) {
    }

    /**
     * @inheritdoc
     */
    public function resolve(Field $field, $context, ResolveInfo $info, ?array $value = null, ?array $args = null)
    {
        if (!isset($value['model']) || !($value['model'] instanceof OrderItemInterface)) {
            throw new LocalizedException(__('"model" value should be specified'));
        }

        /** @var OrderItemInterface $order */
        $orderItem = $value['model'];

        return $this->helper->canReturnProduct($orderItem->getProduct(), $this->storeManager->getStore()->getId()) &&
            ($orderItem->getQtyOrdered() - $orderItem->getQtyReturned()) > 0;
    }
}
