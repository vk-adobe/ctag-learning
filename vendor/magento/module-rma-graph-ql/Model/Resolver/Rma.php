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

namespace Magento\RmaGraphQl\Model\Resolver;

use Magento\CustomerGraphQl\Model\Customer\GetCustomer;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\RmaGraphQl\Model\Formatter\Rma as RmaFormatter;
use Magento\Framework\GraphQl\Query\Uid;
use Magento\RmaGraphQl\Model\Validator;

/**
 * RMA resolver
 */
class Rma implements ResolverInterface
{
    /**
     * Rma Constructor
     *
     * @param Validator $validator
     * @param RmaFormatter $rmaFormatter
     * @param GetCustomer $getCustomer
     * @param Uid $idEncoder
     */
    public function __construct(
        private readonly Validator $validator,
        private readonly RmaFormatter $rmaFormatter,
        private readonly GetCustomer $getCustomer,
        private readonly Uid $idEncoder,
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
        if (false === $context->getExtensionAttributes()->getIsCustomer()) {
            throw new GraphQlAuthorizationException(__('The current customer isn\'t authorized.'));
        }

        return $this->rmaFormatter->format(
            $this->validator->validateRma(
                (int)$this->idEncoder->decode($args['uid']),
                (int)$this->getCustomer->execute($context)->getId()
            )
        );
    }
}
