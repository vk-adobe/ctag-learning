<?php
/************************************************************************
 *
 * ADOBE CONFIDENTIAL
 * ___________________
 *
 * Copyright 2019 Adobe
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

namespace Magento\GiftCardAccountGraphQl\Model\Resolver;

use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\GiftCardAccountGraphQl\Model\DataProvider\GiftCardAccount as GiftCardAccountProvider;
use Magento\Store\Model\Store;

/**
 * Resolver for giftCardAccount query
 */
class GiftCardAccount implements ResolverInterface
{
    /**
     * @var GiftCardAccountProvider
     */
    private $giftCardAccountProvider;

    /**
     * @param GiftCardAccountProvider $giftCardAccountProvider
     */
    public function __construct(
        GiftCardAccountProvider $giftCardAccountProvider
    ) {
        $this->giftCardAccountProvider = $giftCardAccountProvider;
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
    ) {
        if (empty($args['input']['gift_card_code'])) {
            throw new GraphQlInputException(__("Required parameter '%1' is missing.", 'gift_card_code'));
        }
        $giftCardCode = $args['input']['gift_card_code'];
        /** @var Store $store */
        $store = $context->getExtensionAttributes()->getStore();
        return $this->giftCardAccountProvider->getByCode($giftCardCode, $store);
    }
}
