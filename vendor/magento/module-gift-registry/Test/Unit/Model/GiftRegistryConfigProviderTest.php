<?php
/**
 * Copyright 2024 Adobe
 * All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magento\GiftRegistry\Test\Unit\Model;

use Magento\Checkout\Model\Session;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\GiftRegistry\Helper\Data;
use Magento\GiftRegistry\Model\Entity;
use Magento\GiftRegistry\Model\EntityFactory;
use Magento\GiftRegistry\Model\GiftRegistryConfigProvider;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Item;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class GiftRegistryConfigProviderTest extends TestCase
{
    /**
     * @var MockObject|Data
     */
    protected $helper;

    /**
     * @var MockObject|Session
     */
    protected $session;

    /**
     * @var MockObject|Entity
     */
    protected $entity;

    /**
     * @var GiftRegistryConfigProvider
     */
    protected $model;

    /**
     * @var CustomerSession
     */
    private $customerSession;

    /**
     * @var Json
     */
    private $serializer;

    /**
     * Initialize testable object
     */
    protected function setUp(): void
    {
        $this->helper = $this->getMockBuilder(Data::class)
            ->disableOriginalConstructor()
            ->getMock();
        $this->session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->getMock();
        $entityFactory = $this->getMockBuilder(EntityFactory::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['create'])
            ->getMock();
        $this->entity = $this->getMockBuilder(Entity::class)
            ->disableOriginalConstructor()
            ->addMethods(['getShippingAddress',])
            ->onlyMethods(['getId', 'loadByEntityItem'])
            ->getMock();
        $this->customerSession = $this->getMockBuilder(CustomerSession::class)
            ->disableOriginalConstructor()
            ->getMock();
        $this->serializer = $this->getMockBuilder(Json::class)
            ->disableOriginalConstructor()
            ->getMock();
        $entityFactory->expects($this->any())
            ->method('create')
            ->willReturn($this->entity);

        /**
         * @var EntityFactory $entityFactory
         */
        $this->model = new GiftRegistryConfigProvider(
            $this->helper,
            $this->session,
            $entityFactory,
            $this->customerSession,
            $this->serializer
        );
    }

    /**
     * Test case for getConfig function
     *
     * @param bool $available
     * @param bool $isLoggedIn
     * @param bool $hasExistingAddress
     * @param int $customerId
     * @param string|null $quoteId
     * @param string|null $giftRegistryItemId
     * @param array $shippingAddressData
     * @throws LocalizedException
     * @throws NoSuchEntityException
     * @dataProvider getConfigDataProvider
     */
    public function testGetConfig(
        bool $available,
        bool $isLoggedIn,
        bool $hasExistingAddress,
        int $customerId,
        string|null $quoteId,
        string|null $giftRegistryItemId,
        array $shippingAddressData = []
    ): void {
        $quote = $this->getMockBuilder(Quote::class)
            ->disableOriginalConstructor()
            ->getMock();
        $quoteItem = $this->getMockBuilder(Item::class)
            ->onlyMethods(['getId'])
            ->addMethods(['getGiftregistryItemId'])
            ->disableOriginalConstructor()
            ->getMock();
        $this->helper->expects($this->any())
            ->method('isEnabled')
            ->willReturn($available);
        $this->session->expects($this->any())
            ->method('getQuoteId')
            ->willReturn($quoteId);
        $this->session->expects($this->any())
            ->method('getQuote')
            ->willReturn($quote);
        $quote->expects($this->any())
            ->method('getItemsCollection')
            ->willReturn([$quoteItem]);
        $quoteItem->expects($this->any())
            ->method('getGiftregistryItemId')
            ->willReturn($giftRegistryItemId);
        $this->entity->expects($this->any())
            ->method('loadByEntityItem')
            ->with($giftRegistryItemId)
            ->willReturnSelf();
        $this->entity->expects($this->any())
            ->method('getId')
            ->willReturn('entityId#1');
        $this->entity->expects($this->any())
            ->method('getShippingAddress')
            ->willReturn($shippingAddressData);
        $this->serializer->expects($this->any())
            ->method('unserialize')
            ->willReturn($shippingAddressData);
        $this->customerSession->expects($this->any())
            ->method('getCustomerId')
            ->willReturn($customerId);
        $this->customerSession->expects($this->any())
            ->method('isLoggedIn')
            ->willReturn($isLoggedIn);
        $this->customerSession->expects($this->any())
            ->method('getCustomer')
            ->willReturnSelf();
        $quoteItem->expects($this->any())
            ->method('getId')
            ->willReturn($quoteId);

        $this->assertEquals(
            [
                'giftRegistry' => [
                    'available' => $available,
                    'id' => $giftRegistryItemId,
                    'isLoggedIn' => $isLoggedIn,
                    'hasExistingAddress' => $hasExistingAddress,
                    'giftRegistryShippingAddress' => $shippingAddressData
                ]
            ],
            $this->model->getConfig()
        );
    }

    /**
     * Data provider for testGetConfig
     *
     * @return array
     */
    public function getConfigDataProvider(): array
    {
        return [
            'gift registry is available for logged in user' =>
                [
                    true, true, false, 1, 'quoteId#1',
                    'getGiftregistryItemId#1',
                    ['shippingAddress' => 'shippingAddressData']
                ],
            'gift registry is available for guest user' =>
                [
                    true, false, false, 0, 'quoteId#1',
                    'getGiftregistryItemId#1',
                    ['shippingAddress' => 'shippingAddressData']
                ],
            'gift registry is not available for logged in user' =>
                [ false, true, false, 1, null, null, [] ],
            'gift registry is not available for guest user' =>
                [ true, false, false, 0, 'quoteId#1', null, []],
        ];
    }
}
