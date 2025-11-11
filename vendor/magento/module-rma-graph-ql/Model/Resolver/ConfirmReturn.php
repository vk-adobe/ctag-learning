<?php
/**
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
 */
declare(strict_types=1);

namespace Magento\RmaGraphQl\Model\Resolver;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Exception\GraphQlNoSuchEntityException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Query\Uid;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\RmaGraphQl\Model\Rma\ConfirmGuestRmaRequest;
use Magento\RmaGraphQl\Model\ValidateConfirmReturnRequest;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Model\Order;

/**
 * Return a guest order on confirmation
 */
class ConfirmReturn implements ResolverInterface
{
    /**
     * ConfirmReturn constructor
     *
     * @param OrderRepositoryInterface $orderRepository
     * @param ConfirmGuestRmaRequest $confirmGuestRmaRequest
     * @param ValidateConfirmReturnRequest $validateConfirmReturnRequest
     * @param Uid $idEncoder
     */
    public function __construct(
        private readonly OrderRepositoryInterface     $orderRepository,
        private readonly ConfirmGuestRmaRequest       $confirmGuestRmaRequest,
        private readonly ValidateConfirmReturnRequest $validateConfirmReturnRequest,
        private readonly Uid                          $idEncoder
    ) {
    }

    /**
     * @inheritdoc
     */
    public function resolve(
        Field       $field,
        $context,
        ResolveInfo $info,
        ?array       $value = null,
        ?array       $args = null
    ): array {
        $this->validateConfirmReturnRequest->execute($args);

        $order = $this->loadOrder((int)$this->idEncoder->decode($args['input']['order_id']));

        return $this->confirmGuestRmaRequest->execute($order, $args['input']['confirmation_key']);
    }

    /**
     * Load order interface using order id
     *
     * @param int $orderId
     * @return Order
     * @throws LocalizedException
     */
    private function loadOrder(int $orderId): Order
    {
        try {
            /** @var Order $order */
            $order = $this->orderRepository->get($orderId);

            if (!$order || !$order->getCustomerIsGuest()) {
                throw new GraphQlInputException(__('Return cannot be confirmed.'));
            }
            return $order;
        } catch (LocalizedException $e) {
            throw new GraphQlNoSuchEntityException(__($e->getMessage()));
        }
    }
}
