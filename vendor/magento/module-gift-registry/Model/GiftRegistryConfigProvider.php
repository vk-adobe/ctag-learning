<?php
/**
 * Copyright 2024 Adobe
 * All rights reserved.
 * See COPYING.txt for license details.
 */
namespace Magento\GiftRegistry\Model;

use Magento\Checkout\Model\ConfigProviderInterface;
use Magento\Checkout\Model\Session;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\App\ObjectManager;
use \Magento\Quote\Model\Quote\Item as QuoteItem;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\GiftRegistry\Helper\Data as Helper;

/**
 * Provide config for Gift Registry Class
 *
 * @SuppressWarnings(PHPMD.CookieAndSessionMisuse)
 */
class GiftRegistryConfigProvider implements ConfigProviderInterface
{
    /**
     * Entity
     *
     * @var EntityFactory
     */
    protected $entityFactory;

    /**
     * @var Session
     */
    protected $checkoutSession;

    /**
     * @var Session
     */
    protected $giftRegistryHelper;

    /**
     * @var CustomerSession
     */
    private $customerSession;

    /**
     * @var Json
     */
    private $serializer;

    /**
     * @param Helper $giftRegistryHelper
     * @param Session $checkoutSession
     * @param EntityFactory $entityFactory
     * @param CustomerSession|null $customerSession
     * @param Json|null $serializer
     */
    public function __construct(
        Helper $giftRegistryHelper,
        Session $checkoutSession,
        EntityFactory $entityFactory,
        ?CustomerSession $customerSession = null,
        ?Json $serializer = null
    ) {
        $this->giftRegistryHelper = $giftRegistryHelper;
        $this->checkoutSession = $checkoutSession;
        $this->entityFactory = $entityFactory;
        $this->customerSession = $customerSession ?: ObjectManager::getInstance()->get(CustomerSession::class);
        $this->serializer = $serializer ?: ObjectManager::getInstance()->get(Json::class);
    }

    /**
     * Get customer quote gift registry items
     *
     * @return array
     * @throws LocalizedException
     * @throws NoSuchEntityException
     */
    protected function getGiftRegistryQuoteItems(): array
    {
        $items = [];
        if ($this->checkoutSession->getQuoteId()) {
            $quote = $this->checkoutSession->getQuote();
            $model = $this->entityFactory->create();
            foreach ($quote->getItemsCollection() as $quoteItem) {
                /** @var QuoteItem $quoteItem */
                $item = [];
                if ($registryItemId = $quoteItem->getGiftregistryItemId()) {
                    $model->loadByEntityItem($registryItemId);
                    $item['entity_id'] = $model->getId();
                    $item['item_id'] = $registryItemId;
                    $item['is_address'] = $model->getShippingAddress() ? 1 : 0;
                    $item['shippingAddressData'] = $model->getShippingAddress() ?
                        $model->getShippingAddress() : null;
                    $items[$quoteItem->getId()] = $item;
                }
            }
        }
        return $items;
    }

    /**
     * Get quote unique gift registry item for onepage checkout
     *
     * @return false|array
     * @throws LocalizedException
     * @throws NoSuchEntityException
     */
    protected function getItem(): bool|array
    {
        $items = [];
        foreach ($this->getGiftRegistryQuoteItems() as $registryItem) {
            $items[$registryItem['entity_id']] = $registryItem;
        }
        if (count($items) == 1) {
            $item = array_shift($items);
            if ($item['is_address']) {
                return $item;
            }
        }
        return false;
    }

    /**
     * Retrieve assoc array of checkout configuration
     *
     * @return array
     * @throws LocalizedException
     * @throws NoSuchEntityException
     */
    public function getConfig(): array
    {
        $item = $this->getItem();
        return [
            'giftRegistry' => [
                'available' => $this->giftRegistryHelper->isEnabled(),
                'id' => $item ? $item['item_id'] : null,
                'isLoggedIn' => $this->isCustomerLoggedIn(),
                'hasExistingAddress' => $this->hasCustomerDefaultShipping(),
                'giftRegistryShippingAddress' => $item ?
                    $this->serializer->unserialize($item['shippingAddressData']) : [],
            ],
        ];
    }

    /**
     * Check customer is logged in
     *
     * @return bool
     */
    private function isCustomerLoggedIn(): bool
    {
        return (int) $this->customerSession->getCustomerId() !== 0
            || $this->customerSession->isLoggedIn();
    }

    /**
     * Check customer has default shipping address
     *
     * @return bool
     */
    private function hasCustomerDefaultShipping(): bool
    {
        $hasDefaultShipping = false;
        if ($this->customerSession->isLoggedIn()) {
            $customer = $this->customerSession->getCustomer();
            $hasDefaultShipping = $customer->getDefaultShipping() === "1";
        }
        return $hasDefaultShipping;
    }
}
