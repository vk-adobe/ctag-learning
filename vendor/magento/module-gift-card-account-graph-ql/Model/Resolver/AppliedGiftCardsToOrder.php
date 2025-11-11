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

namespace Magento\GiftCardAccountGraphQl\Model\Resolver;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\GiftCardAccount\Helper\Data;
use Magento\GiftCardAccount\Model\Giftcardaccount;
use Magento\GiftCardAccountGraphQl\Model\Money\Formatter as MoneyFormatter;
use Magento\Sales\Model\Order;

/**
 * Resolver for applied gift cards to order
 */
class AppliedGiftCardsToOrder implements ResolverInterface
{
    /**
     * AppliedGiftCardsToOrder constructor
     *
     * @param MoneyFormatter $moneyFormatter
     * @param Data $giftCardAccountData
     */
    public function __construct(
        private readonly MoneyFormatter $moneyFormatter,
        private readonly Data           $giftCardAccountData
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
        if (empty($value['model']) || !($value['model'] instanceof Order)) {
            throw new LocalizedException(__('"model" value should be specified'));
        }

        return array_map(
            fn($card) => [
                'code' => $card[Giftcardaccount::CODE],
                'applied_balance' => $this->moneyFormatter->formatAmountAsMoney(
                    $card[Giftcardaccount::AMOUNT],
                    $context->getExtensionAttributes()->getStore()
                )
            ],
            $this->giftCardAccountData->getCards($value['model'])
        );
    }
}
