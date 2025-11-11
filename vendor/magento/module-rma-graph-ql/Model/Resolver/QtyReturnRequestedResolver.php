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

namespace Magento\RmaGraphQl\Model\Resolver;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\RmaGraphQl\Model\GetQtyReturnRequested;
use Magento\Sales\Model\Order\Item;

class QtyReturnRequestedResolver implements ResolverInterface
{
    /**
     * QtyReturnRequestedResolver Constructor
     *
     * @param GetQtyReturnRequested $getQtyReturnRequested
     */
    public function __construct(
        private readonly GetQtyReturnRequested $getQtyReturnRequested,
    ) {
    }

    /**
     * @inheritDoc
     */
    public function resolve(
        Field $field,
        $context,
        ResolveInfo $info,
        ?array $value = null,
        ?array $args = null
    ): float {
        if (!(($value['model'] ?? null) instanceof Item)) {
            throw new LocalizedException(__('"model" value should be specified'));
        }

        return $this->getQtyReturnRequested->execute((int)$value['model']->getId());
    }
}
