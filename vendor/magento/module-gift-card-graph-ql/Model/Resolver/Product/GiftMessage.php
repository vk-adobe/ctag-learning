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

namespace Magento\GiftCardGraphQl\Model\Resolver\Product;

use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Model\Product\Type as Virtual;
use Magento\Downloadable\Model\Product\Type as Downloadable;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\GiftMessageGraphQl\Model\Config\Messages;
use Magento\GiftCard\Model\Catalog\Product\Type\Giftcard as GiftCard;
use Magento\GiftCard\Model\Giftcard as GiftCardType;

class GiftMessage implements ResolverInterface
{
    /**
     * GiftMessage Constructor
     *
     * @param Messages $messagesConfig
     */
    public function __construct(
        private readonly Messages $messagesConfig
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
    ): bool {
        if (!isset($value['model']) || !$value['model'] instanceof ProductInterface) {
            throw new LocalizedException(__('The product model is not available.'));
        }
        if ((
                $value['model']['type_id'] === GiftCard::TYPE_GIFTCARD &&
                $value['model']['giftcard_type'] == GiftCardType::TYPE_VIRTUAL
            ) ||
            in_array($value['model']['type_id'], [Virtual::TYPE_VIRTUAL, Downloadable::TYPE_DOWNLOADABLE], true)
        ) {
            return false;
        }

        return $this->messagesConfig->isGiftMessageAllowedForProduct(
            $value['model']->getGiftMessageAvailable(),
            $context->getExtensionAttributes()->getStore()
        );
    }
}
