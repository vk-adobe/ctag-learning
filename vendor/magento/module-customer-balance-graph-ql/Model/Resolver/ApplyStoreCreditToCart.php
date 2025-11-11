<?php
/************************************************************************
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
 ***********************************************************************/
declare(strict_types=1);

namespace Magento\CustomerBalanceGraphQl\Model\Resolver;

use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\QuoteGraphQl\Model\Cart\GetCartForUser;
use Magento\CustomerBalance\Api\BalanceManagementInterface;
use Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException;
use Magento\CustomerBalance\Helper\Data as CustomerBalanceHelper;

/**
 * Resolver for applying store credit to cart
 */
class ApplyStoreCreditToCart implements ResolverInterface
{
    /**
     * @var GetCartForUser
     */
    private $getCartForUser;

    /**
     * @var BalanceManagementInterface
     */
    private $balanceManagement;

    /**
     * @var CustomerBalanceHelper
     */
    private $customerBalanceHelper;

    /**
     * @param GetCartForUser $getCartForUser
     * @param BalanceManagementInterface $balanceManagement
     * @param CustomerBalanceHelper $customerBalanceHelper
     */
    public function __construct(
        GetCartForUser $getCartForUser,
        BalanceManagementInterface $balanceManagement,
        CustomerBalanceHelper $customerBalanceHelper
    ) {
        $this->getCartForUser = $getCartForUser;
        $this->balanceManagement = $balanceManagement;
        $this->customerBalanceHelper = $customerBalanceHelper;
    }

    /**
     * @inheritdoc
     */
    public function resolve(Field $field, $context, ResolveInfo $info, ?array $value = null, ?array $args = null)
    {
        if (!$this->customerBalanceHelper->isEnabled()) {
            throw new GraphQlInputException(__('You cannot add "%1" to the cart.', 'credit'));
        }

        if (empty($args['input']['cart_id'])) {
            throw new GraphQlInputException(__('Required parameter "%1" is missing', 'cart_id'));
        }
        $maskedCartId = $args['input']['cart_id'];

        $currentUserId = $context->getUserId();

        if (empty($currentUserId)) {
            throw new GraphQlAuthorizationException(__('Please specify a valid customer'));
        }

        $storeId = (int)$context->getExtensionAttributes()->getStore()->getId();
        $cart = $this->getCartForUser->execute($maskedCartId, $currentUserId, $storeId);
        $cartId = $cart->getId();

        $this->balanceManagement->apply($cartId);

        return [
            'cart' => [
                'model' => $cart,
            ],
        ];
    }
}
