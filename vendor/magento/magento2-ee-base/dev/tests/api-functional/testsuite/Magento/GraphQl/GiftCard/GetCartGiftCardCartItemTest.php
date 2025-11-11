<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magento\GraphQl\GiftCard;

use Magento\Checkout\Test\Fixture\SetGuestEmail as SetGuestEmailFixture;
use Magento\GiftCard\Test\Fixture\GiftCard;
use Magento\GiftCard\Test\Fixture\PhysicalGiftCard;
use Magento\Quote\Model\QuoteIdToMaskedQuoteIdInterface;
use Magento\Quote\Test\Fixture\AddProductToCart as AddProductToCartFixture;
use Magento\Quote\Test\Fixture\GuestCart;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\TestCase\GraphQlAbstract;

/**
 * Test for getting giftcard cart item from cart query
 */
class GetCartGiftCardCartItemTest extends GraphQlAbstract
{
    /**
     * @var QuoteIdToMaskedQuoteIdInterface
     */
    private $quoteIdToMaskedQuoteIdInterface;

    /**
     * @inheritdoc
     */
    protected function setUp(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $this->quoteIdToMaskedQuoteIdInterface = $objectManager->get(QuoteIdToMaskedQuoteIdInterface::class);
    }

    #[
        DataFixture(GuestCart::class, as: 'quote'),
        DataFixture(SetGuestEmailFixture::class, ['cart_id' => '$quote.id$']),
        DataFixture(
            GiftCard::class,
            [
                'sku' => 'gift-card-with-amount',
                'open_amount_min' => 1,
                'open_amount_max' => 20
            ],
            'virtual_giftcard_product'
        ),
        DataFixture(
            AddProductToCartFixture::class,
            [
                'cart_id' => '$quote.id$',
                'product_id' => '$virtual_giftcard_product.id$',
                'buy_request' => [
                    'custom_giftcard_amount' => 7,
                    'giftcard_sender_name' => 'Sender',
                    'giftcard_sender_email' => 'sender@email.com',
                    'giftcard_recipient_name' => 'Recipient',
                    'giftcard_recipient_email' => 'recipient@email.com',
                    'giftcard_message' => 'Message'
                ]
            ]
        ),
    ]
    public function testCartQueryGiftCardItem()
    {
        $cart = DataFixtureStorageManager::getStorage()->get('quote');
        $maskedQuoteId = $this->quoteIdToMaskedQuoteIdInterface->execute((int) $cart->getId());

        $query = $this->getGraphQlQuery($maskedQuoteId);
        $response = $this->graphQlQuery($query);

        self::assertArrayHasKey('cart', $response);
        $cartItem = current($response['cart']['items']);
        self::assertArrayHasKey('product', $cartItem);
        self::assertEquals('gift-card-with-amount', $cartItem['product']['sku']);
        self::assertArrayHasKey('sender_name', $cartItem);
        self::assertEquals('Sender', $cartItem['sender_name']);
        self::assertArrayHasKey('sender_email', $cartItem);
        self::assertEquals('sender@email.com', $cartItem['sender_email']);
        self::assertArrayHasKey('recipient_name', $cartItem);
        self::assertEquals('Recipient', $cartItem['recipient_name']);
        self::assertArrayHasKey('recipient_email', $cartItem);
        self::assertEquals('recipient@email.com', $cartItem['recipient_email']);
        self::assertArrayHasKey('message', $cartItem);
        self::assertEquals('Message', $cartItem['message']);
        self::assertArrayHasKey('amount', $cartItem);
        self::assertEquals(7, $cartItem['amount']['value']);
    }

    #[
        DataFixture(GuestCart::class, as: 'quote'),
        DataFixture(SetGuestEmailFixture::class, ['cart_id' => '$quote.id$']),
        DataFixture(
            GiftCard::class,
            [
                'sku' => 'gift-card-with-amount-no-message',
                'open_amount_min' => 1,
                'open_amount_max' => 20
            ],
            'virtual_giftcard_product'
        ),
        DataFixture(
            AddProductToCartFixture::class,
            [
                'cart_id' => '$quote.id$',
                'product_id' => '$virtual_giftcard_product.id$',
                'buy_request' => [
                    'custom_giftcard_amount' => 17,
                    'giftcard_sender_name' => 'Sender',
                    'giftcard_sender_email' => 'sender@email.com',
                    'giftcard_recipient_name' => 'Recipient',
                    'giftcard_recipient_email' => 'recipient@email.com',
                ]
            ]
        ),
    ]
    public function testCartQueryGiftCardItemWithoutMessage()
    {
        $cart = DataFixtureStorageManager::getStorage()->get('quote');
        $maskedQuoteId = $this->quoteIdToMaskedQuoteIdInterface->execute((int) $cart->getId());

        $query = $this->getGraphQlQuery($maskedQuoteId);
        $response = $this->graphQlQuery($query);

        self::assertArrayHasKey('cart', $response);
        $cartItem = current($response['cart']['items']);
        self::assertArrayHasKey('product', $cartItem);
        self::assertEquals('gift-card-with-amount-no-message', $cartItem['product']['sku']);
        self::assertArrayHasKey('sender_name', $cartItem);
        self::assertEquals('Sender', $cartItem['sender_name']);
        self::assertArrayHasKey('sender_email', $cartItem);
        self::assertEquals('sender@email.com', $cartItem['sender_email']);
        self::assertArrayHasKey('recipient_name', $cartItem);
        self::assertEquals('Recipient', $cartItem['recipient_name']);
        self::assertArrayHasKey('recipient_email', $cartItem);
        self::assertEquals('recipient@email.com', $cartItem['recipient_email']);
        self::assertArrayHasKey('message', $cartItem);
        self::assertNull($cartItem['message']);
        self::assertArrayHasKey('amount', $cartItem);
        self::assertEquals(17, $cartItem['amount']['value']);
    }

    #[
        DataFixture(GuestCart::class, as: 'quote'),
        DataFixture(SetGuestEmailFixture::class, ['cart_id' => '$quote.id$']),
        DataFixture(
            PhysicalGiftCard::class,
            [
                'open_amount_min' => 1,
                'open_amount_max' => 20
            ],
            'physical_giftcard_product'
        ),
        DataFixture(
            AddProductToCartFixture::class,
            [
                'cart_id' => '$quote.id$',
                'product_id' => '$physical_giftcard_product.id$',
                'buy_request' => [
                    'custom_giftcard_amount' => 10,
                    'giftcard_sender_name' => 'Sender',
                    'giftcard_recipient_name' => 'Recipient',
                ]
            ]
        ),
    ]
    public function testCartQueryGiftCardItemWithoutSenderAndRecipientEmail()
    {
        $cart = DataFixtureStorageManager::getStorage()->get('quote');
        $maskedQuoteId = $this->quoteIdToMaskedQuoteIdInterface->execute((int) $cart->getId());

        $query = $this->getGraphQlQuery($maskedQuoteId);
        $response = $this->graphQlQuery($query);
        self::assertArrayHasKey('cart', $response);
        $cartItem = $response['cart']['items']['0'];
        self::assertArrayHasKey('sender_email', $cartItem);
        self::assertNull($cartItem['sender_email']);
        self::assertArrayHasKey('recipient_email', $cartItem);
        self::assertNull($cartItem['recipient_email']);
        self::assertArrayHasKey('sender_name', $cartItem);
        self::assertEquals('Sender', $cartItem['sender_name']);
        self::assertArrayHasKey('recipient_name', $cartItem);
        self::assertEquals('Recipient', $cartItem['recipient_name']);
    }

    /**
     * Create cart query
     *
     * @param string $maskedQuoteId
     * @return string
     */
    private function getGraphQlQuery(string $maskedQuoteId): string
    {
        return <<<QUERY
{
  cart(cart_id: "{$maskedQuoteId}") {
    items {
      product {
        sku
      }
      ... on GiftCardCartItem {
        sender_name
        sender_email
        recipient_name
        recipient_email
        message
        amount {
          value
          currency
        }
      }
    }
  }
}
QUERY;
    }
}
