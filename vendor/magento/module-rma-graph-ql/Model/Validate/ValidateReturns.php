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

namespace Magento\RmaGraphQl\Model\Validate;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\Resolver\ContextInterface;
use Magento\Sales\Api\Data\OrderInterface;

class ValidateReturns
{
    /**
     * Validate returns
     *
     * @param array $args
     * @param array|null $value
     * @param ContextInterface|null $context
     * @return void
     * @throws GraphQlAuthorizationException
     * @throws GraphQlInputException
     * @throws LocalizedException
     */
    public function execute(array $args, ?array $value, ?ContextInterface $context): void
    {
        if ($context && !$context->getExtensionAttributes()->getIsCustomer()) {
            throw new GraphQlAuthorizationException(
                __('The current customer isn\'t authorized.')
            );
        }

        if ($value && !isset($value['model']) && !$value['model'] instanceof OrderInterface) {
            throw new LocalizedException(__('"model" value should be specified'));
        }

        if ($args['pageSize'] < 1) {
            throw new GraphQlInputException(
                __('pageSize value must be greater than 0.')
            );
        }

        if ($args['currentPage'] < 1) {
            throw new GraphQlInputException(
                __('currentPage value must be greater than 0.')
            );
        }
    }
}
