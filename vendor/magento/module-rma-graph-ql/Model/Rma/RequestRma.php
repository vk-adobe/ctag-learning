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

namespace Magento\RmaGraphQl\Model\Rma;

use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException;
use Magento\Framework\GraphQl\Exception\GraphQlNoSuchEntityException;
use Magento\Framework\GraphQl\Query\Uid;
use Magento\Rma\Api\Data\RmaInterface;
use Magento\Rma\Api\RmaRepositoryInterface;
use Magento\Rma\Model\Email\SendConfirmationKey;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Model\Order;
use Magento\SalesGraphQl\Model\Order\Token;

/**
 * Request RMA executor
 */
class RequestRma
{
    /**
     * RequestRma constructor
     *
     * @param OrderRepositoryInterface $orderRepository
     * @param RmaRepositoryInterface $rmaRepository
     * @param Builder $builder
     * @param SendConfirmationKey $sendConfirmationKey
     * @param Uid $idEncoder
     * @param Token $token
     */
    public function __construct(
        private readonly OrderRepositoryInterface $orderRepository,
        private readonly RmaRepositoryInterface   $rmaRepository,
        private readonly Builder                  $builder,
        private readonly SendConfirmationKey      $sendConfirmationKey,
        private readonly Uid                      $idEncoder,
        private readonly Token                    $token
    ) {
    }

    /**
     * Execute RMA request
     *
     * @param int $orderId
     * @param int $customerId
     * @param array $rmaData
     * @return RmaInterface
     * @throws GraphQlAuthorizationException
     * @throws GraphQlNoSuchEntityException
     */
    public function execute(int $orderId, int $customerId, array $rmaData)
    {
        try {
            /** @var Order $order */
            $order = $this->orderRepository->get($orderId);
        } catch (LocalizedException $e) {
            throw new GraphQlNoSuchEntityException(__($e->getMessage()));
        }

        if ((int)$order->getCustomerId() !== $customerId) {
            throw new GraphQlAuthorizationException(__('Something went wrong while processing the request.'));
        }

        try {
            $rma = $this->builder->build($order, $rmaData);
            $rma = $this->rmaRepository->save($rma);

            if ($order->getCustomerIsGuest()) {
                $this->sendConfirmationKey->execute(
                    $order,
                    [
                        'order_id' => $this->idEncoder->encode((string)$order->getEntityId()),
                        'confirmation_key' => $rma->getData('confirmation_key'),
                        'orderRef' => $this->token->encrypt(
                            $order->getIncrementId(),
                            $order->getBillingAddress()->getEmail(),
                            $order->getBillingAddress()->getLastname()
                        ),
                        'action' => 'return'
                    ]
                );
            }
        } catch (CouldNotSaveException $e) {
            throw new GraphQlNoSuchEntityException(__('Something went wrong while processing the request.'));
        } catch (LocalizedException $e) {
            throw new GraphQlNoSuchEntityException(__($e->getMessage()));
        }

        return $rma;
    }
}
