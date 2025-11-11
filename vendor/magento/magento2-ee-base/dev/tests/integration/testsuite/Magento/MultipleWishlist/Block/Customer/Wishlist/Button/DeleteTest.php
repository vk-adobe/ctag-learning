<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magento\MultipleWishlist\Block\Customer\Wishlist\Button;

use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Customer\Model\Session;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\TestFramework\Fixture\DataFixtureStorage;
use Magento\Wishlist\Test\Fixture\AddProductToWishlist as WishlistFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\Framework\Escaper;
use Magento\Framework\ObjectManagerInterface;
use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\MultipleWishlist\Model\GetCustomerWishListByName;
use PHPUnit\Framework\TestCase;

/**
 * Tests for displaying delete wish list button.
 */
#[
    DbIsolation(false),
    AppIsolation(true),
    AppArea('frontend'),
    DataFixture(ProductFixture::class, as: 'p1'),
    DataFixture(ProductFixture::class, as: 'p2'),
    DataFixture(CustomerFixture::class, as: 'customer'),
    DataFixture(
        WishlistFixture::class,
        ['customer_id' => '$customer.id$', 'product_ids' => ['$p1.id$', '$p2.id$'], 'name' => 'First Wish List'],
        'wishlist1'
    ),
    DataFixture(WishlistFixture::class, ['customer_id' => '$customer.id$', 'name' => 'Second Wish List'], 'wishlist2')
]
class DeleteTest extends TestCase
{
    /**
     * @var DataFixtureStorage
     */
    private $fixtures;

    /** @var ObjectManagerInterface */
    private $objectManager;

    /** @var Session */
    private $customerSession;

    /** @var GetCustomerWishListByName */
    private $getCustomerWishListByName;

    /** @var Delete */
    private $block;

    /** @var Escaper */
    private $escaper;

    /**
     * @inheritdoc
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->objectManager = Bootstrap::getObjectManager();
        $this->customerSession = $this->objectManager->get(Session::class);
        $this->getCustomerWishListByName = $this->objectManager->get(GetCustomerWishListByName::class);
        $this->block = $this->objectManager->get(LayoutInterface::class)->createBlock(Delete::class)
            ->setTemplate('Magento_MultipleWishlist::button/delete.phtml');
        $this->escaper = $this->objectManager->get(Escaper::class);
        $this->fixtures = $this->objectManager->get(DataFixtureStorageManager::class)->getStorage();
    }

    /**
     * @inheritdoc
     */
    protected function tearDown(): void
    {
        $this->customerSession->setCustomerId(null);

        parent::tearDown();
    }

    /**
     * @magentoConfigFixture current_store wishlist/general/multiple_enabled 1
     *
     * @return void
     */
    public function testDisplayDeleteWishListButton(): void
    {
        $customerId = (int)$this->fixtures->get('customer')->getId();
        $this->customerSession->setCustomerId($customerId);
        $secondWishList = $this->fixtures->get('wishlist2');
        $this->block->getRequest()->setParam('wishlist_id', $secondWishList->getWishlistId());
        $buttonLabel = $this->escaper->escapeHtmlAttr((string)__('Delete Wish List'));
        $this->assertStringContainsString($buttonLabel, strip_tags($this->block->toHtml()));
    }

    /**
     * @magentoConfigFixture current_store wishlist/general/multiple_enabled 1
     *
     * @return void
     */
    public function testDisplayDeleteButtonForDefaultWishList(): void
    {
        $customerId = (int)$this->fixtures->get('customer')->getId();
        $this->customerSession->setCustomerId($customerId);
        $firstWishList = $this->fixtures->get('wishlist1');
        $this->block->getRequest()->setParam('wishlist_id', $firstWishList->getWishlistId());
        $this->assertEmpty($this->block->toHtml());
    }
}
