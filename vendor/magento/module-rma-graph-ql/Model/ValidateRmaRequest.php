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

namespace Magento\RmaGraphQl\Model;

use Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Exception\GraphQlNoSuchEntityException;
use Magento\Rma\Helper\Data;
use Magento\Sales\Api\Data\OrderInterface;

class ValidateRmaRequest
{
    /**
     * ValidateRmaRequest constructor
     *
     * @param Data $rmaData
     */
    public function __construct(
        private readonly Data $rmaData
    ) {
    }

    /**
     * Validate return request
     *
     * @param array $args
     * @return void
     * @throws GraphQlInputException|GraphQlNoSuchEntityException
     */
    public function validateInput(array $args): void
    {
        if (!$this->rmaData->isEnabled()) {
            throw new GraphQlNoSuchEntityException(__('RMA is disabled.'));
        }

        if (empty($args['items'])) {
            throw new GraphQlInputException(
                __('Required parameter "%field" is missing or incorrect.', ['field' => 'items'])
            );
        }

        if (!$args['token'] || !is_string($args['token'])) {
            throw new GraphQlInputException(
                __(
                    'Required parameter "%field" is missing or incorrect.',
                    [
                        'field' => 'token'
                    ]
                )
            );
        }
    }

    /**
     * Ensure the order matches the provided criteria
     *
     * @param OrderInterface $order
     * @param string $lastname
     * @param string $email
     * @return void
     * @throws GraphQlAuthorizationException
     * @throws GraphQlNoSuchEntityException
     */
    public function validateOrder(OrderInterface $order, string $lastname, string $email): void
    {
        $billingAddress = $order->getBillingAddress();
        if ($billingAddress->getLastname() !== $lastname || $billingAddress->getEmail() !== $email) {
            $this->cannotLocateOrder();
        }

        if ($order->getCustomerId()) {
            throw new GraphQlAuthorizationException(__('Please login to view the order.'));
        }
    }

    /**
     * Throw exception when the order cannot be found or does not match the criteria
     *
     * @return void
     * @throws GraphQlNoSuchEntityException
     */
    public function cannotLocateOrder(): void
    {
        throw new GraphQlNoSuchEntityException(__('We couldn\'t locate an order with the information provided.'));
    }
}
