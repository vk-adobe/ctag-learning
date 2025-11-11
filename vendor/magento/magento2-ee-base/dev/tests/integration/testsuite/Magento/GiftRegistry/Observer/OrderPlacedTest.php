<?php
/************************************************************************
 *
 * ADOBE CONFIDENTIAL
 * ___________________
 *
 * Copyright 2024 Adobe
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

namespace Magento\GiftRegistry\Observer;

use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Checkout\Test\Fixture\SetBillingAddress as SetBillingAddressFixture;
use Magento\Checkout\Test\Fixture\SetDeliveryMethod as SetDeliveryMethodFixture;
use Magento\Checkout\Test\Fixture\SetGuestEmail as SetGuestEmailFixture;
use Magento\Checkout\Test\Fixture\SetPaymentMethod as SetPaymentMethodFixture;
use Magento\Checkout\Test\Fixture\SetShippingAddress as SetShippingAddressFixture;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\Mail\MessageInterface;
use Magento\GiftRegistry\Test\Fixture\AddGiftRegistryItemToCart as AddGiftRegistryItemToCartFixture;
use Magento\GiftRegistry\Test\Fixture\AddProductToGiftRegistry as AddProductToGiftRegistryFixture;
use Magento\GiftRegistry\Test\Fixture\GiftRegistry as GiftRegistryFixture;
use Magento\Quote\Api\CartManagementInterface;
use Magento\Quote\Api\PaymentMethodManagementInterface;
use Magento\Quote\Test\Fixture\GuestCart as GuestCartFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorage;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\Helper\Xpath;
use Magento\TestFramework\Mail\Template\TransportBuilderMock;
use PHPUnit\Framework\TestCase;

#[
    AppArea('frontend'),
    DbIsolation(false),
]
class OrderPlacedTest extends TestCase
{
    /**
     * @var DataFixtureStorage|null
     */
    private ?DataFixtureStorage $fixtures;

    /**
     * @var TransportBuilderMock|null
     */
    private ?TransportBuilderMock $transportBuilderMock;

    /**
     * @var PaymentMethodManagementInterface|null
     */
    private ?PaymentMethodManagementInterface $paymentManagement;

    /**
     * @var CartManagementInterface|null
     */
    private ?CartManagementInterface $cartManagement;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fixtures = DataFixtureStorageManager::getStorage();
        $this->transportBuilderMock = Bootstrap::getObjectManager()->get(TransportBuilderMock::class);
        $this->paymentManagement = Bootstrap::getObjectManager()->get(PaymentMethodManagementInterface::class);
        $this->cartManagement = Bootstrap::getObjectManager()->get(CartManagementInterface::class);
        $this->transportBuilderMock->clean();
    }

    protected function tearDown(): void
    {
        $this->transportBuilderMock->clean();
        parent::tearDown();
    }

    #[
        DataFixture(ProductFixture::class, as: 'product', count: 3),
        DataFixture(CustomerFixture::class, as: 'customer', count: 2),
        DataFixture(
            GiftRegistryFixture::class,
            [
                'customer_id' => '$customer1.id$',
                'website_id' => '$customer1.website_id$',
            ],
            as: 'customer1GiftRegistry'
        ),
        DataFixture(
            GiftRegistryFixture::class,
            [
                'customer_id' => '$customer2.id$',
                'website_id' => '$customer2.website_id$',
            ],
            as: 'customer2GiftRegistry'
        ),
        DataFixture(
            AddProductToGiftRegistryFixture::class,
            [
                'gift_registry_id' => '$customer1GiftRegistry.id$',
                'product_id' => '$product1.id$',
                'qty' => 10,
            ],
            as: 'customer1GiftRegistryItem1'
        ),
        DataFixture(
            AddProductToGiftRegistryFixture::class,
            [
                'gift_registry_id' => '$customer1GiftRegistry.id$',
                'product_id' => '$product2.id$',
                'qty' => 2,
            ],
        ),
        DataFixture(
            AddProductToGiftRegistryFixture::class,
            [
                'gift_registry_id' => '$customer2GiftRegistry.id$',
                'product_id' => '$product3.id$',
                'qty' => 5,
            ],
            as: 'customer2GiftRegistryItem1'
        ),
        DataFixture(GuestCartFixture::class, as: 'cart'),
        DataFixture(
            AddGiftRegistryItemToCartFixture::class,
            [
                'cart_id' => '$cart.id$',
                'gift_registry_item_id' => '$customer1GiftRegistryItem1.id$',
                'qty' => 1,
            ]
        ),
        DataFixture(SetBillingAddressFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetShippingAddressFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetGuestEmailFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetDeliveryMethodFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetPaymentMethodFixture::class, ['cart_id' => '$cart.id$'])
    ]
    public function testShouldSendEmailWithUpdatedItems(): void
    {
        $cartId = $this->fixtures->get('cart')->getId();
        $customer1 = $this->fixtures->get('customer1');
        $product1 = $this->fixtures->get('product1');
        $product2 = $this->fixtures->get('product2');
        $product3 = $this->fixtures->get('product3');
        $registryMessage = null;

        $this->transportBuilderMock->setOnMessageSentCallback(
            function (MessageInterface $message) use (&$registryMessage) {
                if (str_contains($message->getSubject(), 'Gift Registry updated')) {
                    $registryMessage = $message;
                }
            }
        );

        $paymentMethod = $this->paymentManagement->get($cartId);
        $this->cartManagement->placeOrder($cartId, $paymentMethod);
        $this->assertNotNull($registryMessage, 'Gift Registry updated email should be sent');
        $this->assertEquals($customer1->getEmail(), $registryMessage->getTo()[0]->getEmail());
        $content = quoted_printable_decode($registryMessage->getBody()->toString());
        $this->assertStringNotContainsString($product3->getName(), $content);
        $items = $this->getItemsFromEmail($registryMessage);
        $this->assertCount(2, $items);
        $this->assertEquals(
            [
                [
                    'product_name' => $product1->getName(),
                    'requested_qty' => '10',
                    'fulfilled_qty' => '1',
                    'total_fulfilled_qty' => '1',
                    'remaining_qty' => '9'
                ],
                [
                    'product_name' => $product2->getName(),
                    'requested_qty' => '2',
                    'fulfilled_qty' => '0',
                    'total_fulfilled_qty' => '0',
                    'remaining_qty' => '2'
                ]
            ],
            $this->getItemsFromEmail($registryMessage)
        );
    }

    private function getItemsFromEmail(MessageInterface $message): array
    {
        $content = quoted_printable_decode($message->getBody()->toString());
        $elms = Xpath::getElementsForXpath("//tbody/tr", $content);
        $items = [];
        foreach ($elms as $elm) {
            $row = array_map(fn ($value) => trim($value), preg_split('/\n/', trim($elm->textContent)));
            $items[] = [
                'product_name' => $row[0],
                'requested_qty' => $row[1],
                'fulfilled_qty' => $row[2],
                'total_fulfilled_qty' => $row[3],
                'remaining_qty' => $row[4]
            ];
        }
        return $items;
    }
}
