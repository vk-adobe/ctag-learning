<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
namespace Magento\TargetRule\Controller\Catalog;

use Magento\Catalog\Model\ResourceModel\Product;
use Magento\Catalog\Setup\CategorySetup;
use Magento\Catalog\Test\Fixture\Attribute as AttributeFixture;
use Magento\Catalog\Test\Fixture\Category as CategoryFixture;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Customer\Model\Session;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Quote\Model\QuoteRepository;
use Magento\Quote\Test\Fixture\AddProductToCart as AddProductToCartFixture;
use Magento\Quote\Test\Fixture\CustomerCart as CustomerCartFixture;
use Magento\Quote\Test\Fixture\GuestCart as GuestCartFixture;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Store\Test\Fixture\Store as StoreFixture;
use Magento\TargetRule\Model\Actions\Condition\Product\Attributes;
use Magento\TargetRule\Model\Rule;
use Magento\TargetRule\Test\Fixture\Rule as RuleFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorage;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractController;

class ProductTest extends AbstractController
{
    /**
     * @var Product
     */
    protected $productResource;

    /** @var Session */
    private $session;

    /**
     * @var DataFixtureStorage
     */
    private $fixtures;

    /**
     * @var StoreManagerInterface
     */
    private $storeManager;

    /**
     * Bootstrap application before any test
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->productResource = $this->_objectManager->create(Product::class);
        $this->session = $this->_objectManager->get(Session::class);
        $this->storeManager = $this->_objectManager->get(StoreManagerInterface::class);
        $this->fixtures = DataFixtureStorageManager::getStorage();
    }

    /**
     * @inheritDoc
     */
    protected function tearDown(): void
    {
        $this->storeManager->setCurrentStore('default');

        parent::tearDown();
    }

    /**
     * Covers Magento/TargetRule/view/frontend/catalog/product/list/related.html
     * Checks if related products are displayed
     *
     * @magentoDbIsolation disabled
     *
     * @magentoDataFixture Magento/Catalog/controllers/_files/products.php
     * @magentoDataFixture Magento/TargetRule/_files/related.php
     */
    public function testProductViewActionRelated()
    {
        $productId = $this->productResource->getIdBySku('simple_product_1');
        $this->dispatch('catalog/product/view/id/' . $productId);
        $content = $this->getResponse()->getBody();
        $this->assertStringContainsString('<div class="block related"', $content);
        $this->assertStringContainsString('Simple Product 2 Name', $content);
    }

    /**
     * Checks if related products are displayed and confirms that out of stock products are excluded
     *
     * Covers Magento/TargetRule/view/frontend/catalog/product/list/related.html
     *
     * 1. Define 3 products: product 1 in stock, product 2 out of stock, product 3 in stock
     * 2. Define a related product rule that returns only 1 result
     * 3. View related products for first product and confirm that:
     *      a. product 2 (out of stock) is not contained
     *      b. product 3 (in stock) is contained
     *
     * @magentoDbIsolation disabled
     *
     * @magentoDataFixture Magento/TargetRule/_files/products.php
     * @magentoDataFixture Magento/TargetRule/_files/related.php
     */
    public function testProductViewActionRelatedOutOfStock()
    {
        // Set result limit of rule to 1 according to preconditions
        /** @var Rule $rule */
        $rule = $this->_objectManager->create(Rule::class);
        /** @var \Magento\TargetRule\Model\ResourceModel\Rule $ruleResource */
        $ruleResource = $this->_objectManager->create(\Magento\TargetRule\Model\ResourceModel\Rule::class);
        $ruleResource->load($rule, 'related', 'name');
        $rule->setPositionsLimit(1);
        $ruleResource->save($rule);

        $productId = $this->productResource->getIdBySku('simple_product_1');
        $this->dispatch('catalog/product/view/id/' . $productId);
        $content = $this->getResponse()->getBody();
        $this->assertStringContainsString('<div class="block related"', $content);
        $this->assertStringNotContainsString('Simple Product 2 Name', $content);
        $this->assertStringContainsString('Simple Product 3 Name', $content);
    }

    /**
     * Checks if related products are displayed and confirms that out of stock products are included
     *
     * @magentoDbIsolation disabled
     * @magentoDataFixture Magento/TargetRule/_files/products.php
     * @magentoDataFixture Magento/TargetRule/_files/related.php
     * @magentoConfigFixture default_store cataloginventory/options/show_out_of_stock 1
     * @return void
     */
    public function testProductViewActionRelatedOutOfStockShowOutOfStockEnabled(): void
    {
        $productId = $this->productResource->getIdBySku('simple_product_1');
        $this->dispatch('catalog/product/view/id/' . $productId);
        $content = $this->getResponse()->getBody();
        $this->assertStringContainsString('<div class="block related"', $content);
        $this->assertStringContainsString('Simple Product 2 Name', $content);
        $this->assertStringContainsString('Simple Product 3 Name', $content);
    }

    /**
     * Covers Magento/TargetRule/view/frontend/catalog/product/list/upsell.html
     * Checks if up-sell products are displayed
     *
     * @magentoDbIsolation disabled
     *
     * @magentoDataFixture Magento/Catalog/controllers/_files/products.php
     * @magentoDataFixture Magento/TargetRule/_files/upsell.php
     */
    public function testProductViewActionUpsell()
    {
        $productId = $this->productResource->getIdBySku('simple_product_1');
        $this->dispatch('catalog/product/view/id/' . $productId);
        $content = $this->getResponse()->getBody();
        $this->assertStringContainsString('<div class="block upsell"', $content);
        $this->assertStringContainsString('Simple Product 2 Name', $content);
    }

    /**
     * Verify that the related product rule was appropriately implemented by switching between store views.
     *
     * @param string $customerType
     * @param bool $storeSwitcher
     * @throws NoSuchEntityException
     * @dataProvider cartDataProvider
     */
    #[
        AppArea('frontend'),
        DbIsolation(false),
        DataFixture(StoreFixture::class, ['code' => 'fixture_second_store'], as: 'secondStore'),
        DataFixture(
            AttributeFixture::class,
            [
                'entity_type_id' => CategorySetup::CATALOG_PRODUCT_ENTITY_TYPE_ID,
                'attribute_code' => 'product_custom_attribute',
                'is_used_for_promo_rules' => true
            ],
            'varchar_custom_attribute'
        ),
        DataFixture(CategoryFixture::class, as: 'category'),
        DataFixture(
            ProductFixture::class,
            [
                'category_ids' => ['$category.id$'],
                'custom_attributes' => [
                    [
                        'attribute_code' => '$varchar_custom_attribute.attribute_code$',
                        'value' => 'book'
                    ],
                ],
            ],
            as: 'product1'
        ),
        DataFixture(
            ProductFixture::class,
            [
                'category_ids' => ['$category.id$'],
                'custom_attributes' => [
                    [
                        'attribute_code' => '$varchar_custom_attribute.attribute_code$',
                        'value' => 'book'
                    ],
                ],
            ],
            as: 'product2'
        ),
        DataFixture(
            RuleFixture::class,
            [
                'actions' => [
                    [
                        'attribute' => '$varchar_custom_attribute.attribute_code$',
                        'value_type' => Attributes::VALUE_TYPE_SAME_AS,
                        'operator' => '==',
                    ],
                ],
                'conditions' => [
                    [
                        'attribute' => 'category_ids',
                        'value' => '$category.id$',
                        'operator' => '==',
                    ],
                ],
                'apply_to' => Rule::CROSS_SELLS
            ],
            'rule'
        ),
        DataFixture(CustomerFixture::class, as: 'customer'),
        DataFixture(CustomerCartFixture::class, ['customer_id' => '$customer.id$'], as: 'customerCart'),
        DataFixture(
            AddProductToCartFixture::class,
            ['cart_id' => '$customerCart.id$', 'product_id' => '$product1.id$', 'qty' => 1],
            'item1'
        ),
        DataFixture(GuestCartFixture::class, as: 'guestCart'),
        DataFixture(
            AddProductToCartFixture::class,
            ['cart_id' => '$guestCart.id$', 'product_id' => '$product2.id$', 'qty' => 1],
            'item2'
        )
    ]
    public function testRelatedProductRuleOnShoppingCart(
        string $customerType = 'guest',
        bool $storeSwitcher = false
    ): void {
        if ($storeSwitcher) {
            // Switch to second store view
            $customStore = $this->fixtures->get('secondStore');
            $this->storeManager->setCurrentStore($customStore->getCode());
        }

        if ($customerType === 'registered') {
            $customer = $this->fixtures->get('customer');
            $this->session->loginById($customer->getId());

            $customerCart = $this->fixtures->get('customerCart');
            if (!$customerCart) {
                $this->fail('quote fixture failed');
            }
            $cartId = (int)$customerCart->getId();
        } else {
            $guestCart = $this->fixtures->get('guestCart');
            if (!$guestCart) {
                $this->fail('quote fixture failed');
            }
            $cartId = (int)$guestCart->getId();
        }

        /** @var QuoteRepository $quoteRepository */
        $quoteRepository = $this->_objectManager->get(QuoteRepository::class);
        $quote = $quoteRepository->get($cartId);

        $checkoutSession = $this->_objectManager->get(CheckoutSession::class);
        $checkoutSession->setQuoteId($quote->getId());

        $product1 = $this->fixtures->get('product1');
        $product2 = $this->fixtures->get('product2');

        $this->dispatch('checkout/cart');
        $body = $this->getResponse()->getBody();

        $this->assertEquals(200, $this->getResponse()->getHttpResponseCode());
        $this->assertStringContainsString($product1->getName(), $body);
        $this->assertStringContainsString(__('More Choices:'), $body);
        $this->assertStringContainsString($product2->getName(), $body);
    }

    /**
     * @return string[][]
     */
    public static function cartDataProvider(): array
    {
        return [
            ['guest', 'storeSwitcher' => false],
            ['registered', 'storeSwitcher' => false],
            ['guest', 'storeSwitcher' => true],
            ['registered', 'storeSwitcher' => true],
        ];
    }
}
