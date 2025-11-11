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

use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Rma\Api\Data\RmaInterface;
use Magento\Rma\Model\ResourceModel\GetGuestRma;
use Magento\Rma\Model\RmaRepository;
use Magento\RmaGraphQl\Model\Formatter\Rma;
use Magento\Sales\Model\Order;

/**
 * Class for Guest order return confirmation
 */
class ConfirmGuestRmaRequest
{
    /**
     * ConfirmGuestRmaRequest constructor
     *
     * @param RmaRepository $rmaRepository
     * @param GetGuestRma $getGuestRma
     * @param Comment $comment
     * @param Rma $rmaFormatter
     */
    public function __construct(
        private readonly RmaRepository   $rmaRepository,
        private readonly GetGuestRma     $getGuestRma,
        private readonly Comment         $comment,
        private readonly Rma             $rmaFormatter
    ) {
    }

    /**
     * Execute order return request for guest order
     *
     * @param Order $order
     * @param string $confirmationKey
     * @return array
     * @throws GraphQlInputException
     * @throws LocalizedException
     */
    public function execute(Order $order, string $confirmationKey): array
    {
        $guestRma = $this->confirmGuestRma($this->getGuestRmaId((int)$order->getId(), $confirmationKey));
        $this->comment->addComment($guestRma, "Guest return request confirmed successfully.", true, false);

        return [
            'return' => $this->rmaFormatter->format($guestRma),
            'model' => $guestRma,
        ];
    }

    /**
     * Get guest RMA Id if exists
     *
     * @param int $orderId
     * @param string $confirmationKey
     * @return int
     * @throws GraphQlInputException
     */
    private function getGuestRmaId(int $orderId, string $confirmationKey): int
    {
        $guestRmaId = $this->getGuestRma->execute($orderId, $confirmationKey);
        if (empty($guestRmaId)) {
            throw new GraphQlInputException(__('The order return could not be confirmed.'));
        }
        return (int)$guestRmaId;
    }

    /**
     * To confirm guest return request
     *
     * @param int $guestRmaId
     * @return RmaInterface
     * @throws CouldNotSaveException
     */
    private function confirmGuestRma(int $guestRmaId): RmaInterface
    {
        $guestRma = $this->rmaRepository->get($guestRmaId);
        $guestRma->setStatus('pending');
        $guestRma->setData('confirmation_key', null);
        return $this->rmaRepository->save($guestRma);
    }
}
