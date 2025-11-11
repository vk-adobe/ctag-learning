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

namespace Magento\GiftRegistry\Test\Fixture;

use Magento\Checkout\Model\CartFactory;
use Magento\Framework\DataObject;
use Magento\GiftRegistry\Model\ItemFactory;
use Magento\GiftRegistry\Model\ResourceModel\Item\Option\CollectionFactory;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\TestFramework\Fixture\DataFixtureInterface;

/**
 * Fixture to add a gift registry item to a cart.
 *
 *  Example 1: Add a product to a gift registry and then add the gift registry item to a cart
 *
 *   ```php
 *      #[
 *          DataFixture(ProductFixture::class, as: 'p1'),
 *          DataFixture(CustomerFixture::class, as: 'c1'),
 *          DataFixture(GiftRegistryFixture::class,
 *              ['customer_id' => '$c1.id$', 'website_id' => '$c1.website_id$'],
 *              as: 'gr'
 *          ),
 *          DataFixture(AddProductToGiftRegistryFixture::class,
 *              ['gift_registry_id' => '$gr.id$', 'product_id' => '$p1.id$', 'qty' => 2],
 *              as: 'gri'
 *          ),
 *          DataFixture(CartFixture::class, as: 'cart'),
 *          DataFixture(AddGiftRegistryItemToCartFixture::class,
 *              ['cart_id' => '$cart.id$', 'gift_registry_item_id' => '$gri.id$', 'qty' => 1]
 *          ),
 *      ]
 *   ```
 */
class AddGiftRegistryItemToCart implements DataFixtureInterface
{
    private const DEFAULT_DATA = [
        'cart_id' => null,
        'gift_registry_item_id' => null,
        'qty' => 1,
    ];

    /**
     * @param CartRepositoryInterface $cartRepository
     * @param CartFactory $cartFactory
     * @param ItemFactory $giftRegistryItemFactory
     * @param CollectionFactory $itemOptionCollectionFactory
     */
    public function __construct(
        private readonly CartRepositoryInterface $cartRepository,
        private readonly CartFactory $cartFactory,
        private readonly ItemFactory $giftRegistryItemFactory,
        private readonly CollectionFactory $itemOptionCollectionFactory
    ) {
    }

    /**
     * {@inheritdoc}
     * @param array $data Parameters
     * <pre>
     *    $data = [
     *      'cart_id'                   => (int) Cart ID. Required.
     *      'gift_registry_item_id'     => (int) Gift Registry Item ID. Required.
     *      'qty'                       => (int) Quantity. Optional. Default: 1.
     *    ]
     * </pre>
     */
    public function apply(array $data = []): ?DataObject
    {
        $data += self::DEFAULT_DATA;
        $item = $this->giftRegistryItemFactory->create()->load($data['gift_registry_item_id']);
        $optionCollection = $this->itemOptionCollectionFactory->create()
            ->addItemFilter($data['gift_registry_item_id']);
        $item->setOptions($optionCollection->getOptionsByItem($item));
        $cart = $this->cartFactory->create();
        $quote = $this->cartRepository->get($data['cart_id']);
        $cart->setQuote($quote);
        $item->addToCart($cart, $data['qty']);
        $cartItem = $quote->getItemByProduct($item->getProduct());
        $cartItem->setGiftregistryItemId($data['gift_registry_item_id']);
        $this->cartRepository->save($quote);
        return $cartItem;
    }
}
