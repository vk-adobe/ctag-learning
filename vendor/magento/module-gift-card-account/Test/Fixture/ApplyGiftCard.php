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

namespace Magento\GiftCardAccount\Test\Fixture;

use Magento\Framework\Exception\InvalidArgumentException;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\GiftCardAccount\Api\Data\GiftCardAccountInterfaceFactory;
use Magento\GiftCardAccount\Api\Exception\TooManyAttemptsException;
use Magento\GiftCardAccount\Api\GiftCardAccountManagementInterface;
use Magento\GiftCardAccount\Model\Giftcardaccount as GiftCardAccount;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\TestFramework\Fixture\DataFixtureInterface;

/**
 * Fixture for applying a gift card to a cart
 */
class ApplyGiftCard implements DataFixtureInterface
{
    /**
     * ApplyGiftCard constructor
     *
     * @param CartRepositoryInterface $quoteRepository
     * @param GiftCardAccountManagementInterface $giftCardAccountManagement
     * @param GiftCardAccountInterfaceFactory $giftCardAccountFactory
     */
    public function __construct(
        private readonly CartRepositoryInterface            $quoteRepository,
        private readonly GiftCardAccountManagementInterface $giftCardAccountManagement,
        private readonly GiftCardAccountInterfaceFactory    $giftCardAccountFactory
    ) {
    }

    /**
     * Apply the fixture
     *
     * @param array $data Parameters
     * <pre>
     *    $data = [
     *      'cart_id' => (string) Cart ID. Required.
     *      'gift_card_code' => (string) Gift Card Code. Required.
     *    ]
     * </pre>
     * @return DataObject|null
     * @throws NoSuchEntityException
     * @throws CouldNotSaveException
     * @throws TooManyAttemptsException
     */
    public function apply(array $data = []): ?DataObject
    {
        if (empty($data['cart_id']) || empty($data['gift_card_code'])) {
            throw new InvalidArgumentException('Missing gift_card or gift_card_code');
        }

        $cart = $this->quoteRepository->getActive($data['cart_id']);

        /** @var GiftCardAccount $giftCardAccount */
        $giftCardAccount = $this->giftCardAccountFactory->create(
            [
                'data' => [
                    GiftCardAccount::GIFT_CARDS => [
                        $data['gift_card_code']
                    ]
                ]
            ]
        );

        $this->giftCardAccountManagement->saveByQuoteId($cart->getId(), $giftCardAccount);

        return $cart;
    }
}
