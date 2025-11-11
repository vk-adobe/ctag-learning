<?php
/************************************************************************
 *
 * ADOBE CONFIDENTIAL
 * ___________________
 *
 * Copyright 2016 Adobe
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
namespace Magento\GiftCardAccount\Model\Plugin;

use Magento\GiftCardAccount\Model\GiftCard;
use Magento\GiftCardAccount\Model\GiftCardFactory;
use Magento\GiftCardAccount\Model\Giftcardaccount;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\App\ObjectManager;

/**
 * Plugin for Order repository.
 */
class OrderRepository
{
    /**
     * @var GiftCardFactory
     */
    private $giftCardFactory;

    /**
     * Instance of serializer.
     *
     * @var Json
     */
    private $serializer;

    /**
     * Init Plugin
     * @param GiftCardFactory $giftCardFactory
     * @param Json|null $serializer
     */
    public function __construct(
        GiftCardFactory $giftCardFactory,
        ?Json $serializer = null
    ) {
        $this->giftCardFactory = $giftCardFactory;
        $this->serializer = $serializer ?: ObjectManager::getInstance()->get(Json::class);
    }

    /**
     * Add gift card to order details
     *
     * @param \Magento\Sales\Api\OrderRepositoryInterface $subject
     * @param \Magento\Sales\Api\Data\OrderInterface $entity
     *
     * @return \Magento\Sales\Api\Data\OrderInterface
     *
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterGet(
        \Magento\Sales\Api\OrderRepositoryInterface $subject,
        \Magento\Sales\Api\Data\OrderInterface $entity
    ) {
        if (!$entity->getGiftCards()) {
            return $entity;
        }
        $extensionAttributes = $entity->getExtensionAttributes();

        $giftCards = $this->createGiftCards($this->serializer->unserialize($entity->getGiftCards()));

        $extensionAttributes->setGiftCards($giftCards);
        $extensionAttributes->setBaseGiftCardsAmount($entity->getBaseGiftCardsAmount());
        $extensionAttributes->setGiftCardsAmount($entity->getGiftCardsAmount());
        $extensionAttributes->setBaseGiftCardsInvoiced($entity->getBaseGiftCardsInvoiced());
        $extensionAttributes->setGiftCardsInvoiced($entity->getGiftCardsInvoiced());
        $extensionAttributes->setBaseGiftCardsRefunded($entity->getBaseGiftCardsRefunded());
        $extensionAttributes->setGiftCardsRefunded($entity->getGiftCardsRefunded());

        $entity->setExtensionAttributes($extensionAttributes);

        return $entity;
    }

    /**
     * Adds gift card to order list details
     *
     * @param \Magento\Sales\Api\OrderRepositoryInterface $subject
     * @param \Magento\Sales\Api\Data\OrderSearchResultInterface $entities
     *
     * @return \Magento\Sales\Api\Data\OrderSearchResultInterface
     */
    public function afterGetList(
        \Magento\Sales\Api\OrderRepositoryInterface $subject,
        \Magento\Sales\Api\Data\OrderSearchResultInterface $entities
    ) {
        foreach ($entities->getItems() as $entity) {
            $this->afterGet($subject, $entity);
        }

        return $entities;
    }

    /**
     * Create Gift Cards Data Objects
     *
     * @param array $items
     * @return array
     */
    private function createGiftCards(array $items)
    {
        $giftCards = [];
        foreach ($items as $item) {
            /** @var GiftCard $giftCard */
            $giftCard = $this->giftCardFactory->create();
            $giftCard->setId($item[Giftcardaccount::ID]);
            $giftCard->setCode($item[Giftcardaccount::CODE]);
            $giftCard->setAmount($item[Giftcardaccount::AMOUNT]);
            $giftCard->setBaseAmount($item[Giftcardaccount::BASE_AMOUNT]);
            $giftCards[] = $giftCard;
        }
        return $giftCards;
    }
}
