<?php
/**
 * Copyright 2020 Adobe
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

namespace Magento\GiftWrappingGraphQl\Plugin\Mutation;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\Resolver\ArgumentsProcessorInterface;
use Magento\Framework\GraphQl\Query\Resolver\ContextInterface;
use Magento\Framework\GraphQl\Query\Uid;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\GiftWrapping\Api\Data\WrappingInterface;
use Magento\GiftWrapping\Api\WrappingRepositoryInterface;
use Magento\GiftWrappingGraphQl\Model\GiftWrapping;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Api\Data\CartInterface;
use Magento\Quote\Api\Data\CartItemInterface;
use Magento\QuoteGraphQl\Model\Resolver\UpdateCartItems;

class SetGiftWrappingId
{
    /**
     * SetGiftWrappingId constructor
     *
     * @param CartRepositoryInterface $cartRepository
     * @param WrappingRepositoryInterface $wrappingRepository
     * @param ArgumentsProcessorInterface $argsSelection
     * @param GiftWrapping $giftWrapping
     * @param Uid $uidEncoder
     */
    public function __construct(
        private readonly CartRepositoryInterface $cartRepository,
        private readonly WrappingRepositoryInterface  $wrappingRepository,
        private readonly ArgumentsProcessorInterface $argsSelection,
        private readonly GiftWrapping $giftWrapping,
        private readonly Uid $uidEncoder
    ) {
    }

    /**
     * Set gift wrapping id for quote
     *
     * @param UpdateCartItems   $updateCartItems
     * @param array             $result
     * @param Field             $field
     * @param ContextInterface  $context
     * @param ResolveInfo       $info
     * @param array|null        $value
     * @param array|null        $args
     *
     * @return array
     *
     * @throws GraphQlInputException
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterResolve(
        UpdateCartItems $updateCartItems,
        array $result,
        Field $field,
        $context,
        ResolveInfo $info,
        ?array $value = null,
        ?array $args = null
    ) {
        if (empty($result['cart']['model']) || !$result['cart']['model'] instanceof CartInterface) {
            throw new GraphQlInputException(__('"model" value must be specified.'));
        }

        $cartModel = $result['cart']['model'];
        $processedArgs = $this->argsSelection->process($info->fieldName, $args);
        $storeId = (int)$context->getExtensionAttributes()->getStore()->getStoreId();
        $updated = false;
        foreach ($processedArgs['input']['cart_items'] as $item) {
            if (!isset($item['gift_wrapping_id'], $item['cart_item_id'])) {
                continue;
            }
            $cartItem = $cartModel->getItemById((int)$item['cart_item_id']);
            $wrappingId = (int)$this->uidEncoder->decode(($item['gift_wrapping_id']));
            $cartItem->setGwId(
                ($wrappingId && $this->validateGiftWrapping($cartItem, $storeId, $wrappingId)) ? $wrappingId : null
            );
            $updated = true;
        }
        if ($updated) {
            $this->cartRepository->save($cartModel);
        }
        return $result;
    }

    /**
     * Validate gift wrapping details when updating to a cart item
     *
     * @param CartItemInterface $item
     * @param int $store
     * @param int $wrappingId
     * @return bool
     * @throws GraphQlInputException
     */
    private function validateGiftWrapping(CartItemInterface $item, int $store, int $wrappingId): bool
    {
        if (!$this->giftWrapping->isGiftWrappingAvailable($item->getProduct()->toArray())) {
            return false;
        }
        try {
            /** @var WrappingInterface $cartGiftWrapping */
            $cartGiftWrapping = $this->wrappingRepository->get($wrappingId, $store);
            if (!$cartGiftWrapping->getStatus()) {
                throw new GraphQlInputException(__('Can\'t load gift wrapping for cart item.'));
            }
            return true;
        } catch (LocalizedException $e) {
            throw new GraphQlInputException(__('Can\'t load gift wrapping for cart item.'));
        }
    }
}
