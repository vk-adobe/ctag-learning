<?php
/************************************************************************
 *
 * ADOBE CONFIDENTIAL
 * ___________________
 *
 * Copyright 2021 Adobe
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
 * ************************************************************************
 */

declare(strict_types=1);

namespace Magento\GiftRegistryGraphQl\Model\Resolver\Validator;

use Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\Resolver\ContextInterface;
use Magento\GiftRegistry\Helper\Data as GiftRegistryHelper;

/**
 * Validate gift registry
 */
class GiftRegistryValidator
{
    /**
     * @var GiftRegistryHelper
     */
    private $giftRegistryHelper;

    /**
     * @param GiftRegistryHelper $giftRegistryHelper
     */
    public function __construct(
        GiftRegistryHelper $giftRegistryHelper
    ) {
        $this->giftRegistryHelper = $giftRegistryHelper;
    }

    /**
     * Validate gift registry
     *
     * @param ContextInterface $context
     * @param int|null $customerId
     * @return bool
     * @throws GraphQlAuthorizationException
     * @throws GraphQlInputException
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function validate(
        ContextInterface $context,
        ?int $customerId = null
    ): bool {
        if (!$this->giftRegistryHelper->isEnabled()) {
            throw new GraphQlInputException(__('The %1 is not currently available.', ['gift registry']));
        }

        if (null === $customerId || 0 === $customerId) {
            throw new GraphQlAuthorizationException(__(
                'The current user cannot perform operations on %1',
                ['gift registry']
            ));
        }
        return true;
    }
}
