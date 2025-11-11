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

use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Exception\GraphQlNoSuchEntityException;
use Magento\Rma\Helper\Data;

class ValidateConfirmReturnRequest
{
    /**
     * Confirmation Key length
     */
    private const CONFIRMATION_KEY_LENGTH = 32;

    /**
     * ValidateConfirmReturnRequest constructor
     *
     * @param Data $rmaData
     */
    public function __construct(
        private readonly Data $rmaData
    ) {
    }

    /**
     * Validate Input for Confirm Return Request
     *
     * @param array $args
     * @return void
     * @throws GraphQlInputException|GraphQlNoSuchEntityException
     */
    public function execute(array $args): void
    {
        if (!$this->rmaData->isEnabled()) {
            throw new GraphQlNoSuchEntityException(__('RMA is disabled.'));
        }

        if (empty($args['input']['order_id'])) {
            throw new GraphQlInputException(
                __('Required parameter "%field" is missing or incorrect.', ['field' => 'order_id'])
            );
        }

        $confirmationKey = $args['input']['confirmation_key'] ?? null;
        if (!$confirmationKey ||
            !is_string($confirmationKey) ||
            strlen($confirmationKey) !== self::CONFIRMATION_KEY_LENGTH
        ) {
            throw new GraphQlInputException(
                __('Required parameter "%field" is missing or incorrect.', ['field' => 'confirmation_key'])
            );
        }
    }
}
