<?php
/**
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
 */

declare(strict_types=1);

namespace Magento\RmaGraphQl\Model\Rma;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Exception\GraphQlNoSuchEntityException;
use Magento\Framework\Math\Random;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Framework\Validator\EmailAddress;
use Magento\Rma\Api\Data\RmaInterface;
use Magento\Rma\Model\Rma\Source\Status;
use Magento\Rma\Model\RmaFactory;
use Magento\RmaGraphQl\Model\Rma\Item\Builder as ItemBuilder;
use Magento\RmaGraphQl\Model\Validator;
use Magento\Sales\Api\Data\OrderInterface;

/**
 * Rma Builder
 */
class Builder
{
    /**
     * Confirmation Key length
     */
    private const LENGTH = 32;

    /**
     * @var RmaFactory
     */
    private $rmaFactory;

    /**
     * @var DateTime
     */
    private $dateTime;

    /**
     * @var ItemBuilder
     */
    private $itemBuilder;

    /**
     * @var Validator
     */
    private $validator;

    /**
     * @var Random
     */
    private $mathRandom;

    /**
     * Builder constructor
     *
     * @param RmaFactory $rmaFactory
     * @param DateTime $dateTime
     * @param ItemBuilder $itemBuilder
     * @param Validator $validator
     * @param Random $mathRandom
     */
    public function __construct(
        RmaFactory $rmaFactory,
        DateTime $dateTime,
        ItemBuilder $itemBuilder,
        Validator $validator,
        Random $mathRandom
    ) {
        $this->rmaFactory = $rmaFactory;
        $this->dateTime = $dateTime;
        $this->itemBuilder = $itemBuilder;
        $this->validator = $validator;
        $this->mathRandom = $mathRandom;
    }

    /**
     * Build RMA object
     *
     * @param OrderInterface $order
     * @param array $rmaData
     * @return RmaInterface
     * @throws GraphQlInputException
     * @throws GraphQlNoSuchEntityException
     * @throws LocalizedException
     */
    public function build(OrderInterface $order, array $rmaData): RmaInterface
    {
        $rma = $this->rmaFactory->create();
        $confirmationKey = $order->getCustomerIsGuest() ? $this->mathRandom->getRandomString(self::LENGTH) : null;

        $rma->setData(
            [
                'status' => $order->getCustomerIsGuest() ? Status::STATE_UNCONFIRMED : Status::STATE_PENDING,
                'date_requested' => $this->dateTime->gmtDate(),
                'order_id' => $order->getId(),
                'order_increment_id' => $order->getIncrementId(),
                'store_id' => $order->getStoreId(),
                'customer_id' => $order->getCustomerId(),
                'order_date' => $order->getCreatedAt(),
                'customer_name' => $order->getCustomerName(),
                'confirmation_key' => $confirmationKey
            ]
        );

        if (isset($rmaData['contact_email'])) {
            $rma = $this->setEmail($rmaData['contact_email'], $rma);
        }

        $items = [];
        foreach ($rmaData['items'] as $item) {
            $items[] = $this->itemBuilder->build($item);
        }

        $this->validator->validateRequestedQty($items, (int)$order->getId());

        return $rma->setItems($items);
    }

    /**
     * Add customer custom email to RMA
     *
     * @param string $email
     * @param RmaInterface $rma
     * @return RmaInterface
     * @throws GraphQlInputException
     */
    private function setEmail(string $email, RmaInterface $rma): RmaInterface
    {
        $validator = new EmailAddress();
        if (!$validator->isValid($email)) {
            throw new GraphQlInputException(
                __('You entered an invalid email address: "%field"', ['field' => 'Contact Email Address'])
            );
        }

        return $rma->setCustomerCustomEmail($email);
    }
}
