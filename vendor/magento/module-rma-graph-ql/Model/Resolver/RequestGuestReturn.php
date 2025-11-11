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

namespace Magento\RmaGraphQl\Model\Resolver;

use Magento\Framework\Api\SearchCriteriaBuilderFactory;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlNoSuchEntityException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\RmaGraphQl\Model\Formatter\Rma;
use Magento\RmaGraphQl\Model\Rma\Comment;
use Magento\RmaGraphQl\Model\Rma\RequestRma;
use Magento\RmaGraphQl\Model\ValidateRmaRequest;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\SalesGraphQl\Model\Order\Token;
use Magento\Store\Model\StoreManagerInterface;

/**
 *  Request guest return mutation resolver
 */
class RequestGuestReturn implements ResolverInterface
{
    /**
     * RequestGuestReturn constructor
     *
     * @param Comment $comment
     * @param Rma $rmaFormatter
     * @param RequestRma $requestRma
     * @param ValidateRmaRequest $validateRmaRequest
     * @param OrderRepositoryInterface $orderRepository
     * @param SearchCriteriaBuilderFactory $searchCriteriaBuilderFactory
     * @param StoreManagerInterface $storeManager
     * @param Token $token
     */
    public function __construct(
        private readonly Comment                      $comment,
        private readonly Rma                          $rmaFormatter,
        private readonly RequestRma                   $requestRma,
        private readonly ValidateRmaRequest           $validateRmaRequest,
        private readonly OrderRepositoryInterface     $orderRepository,
        private readonly SearchCriteriaBuilderFactory $searchCriteriaBuilderFactory,
        private readonly StoreManagerInterface        $storeManager,
        private readonly Token                        $token
    ) {
    }

    /**
     * @inheritdoc
     */
    public function resolve(Field $field, $context, ResolveInfo $info, ?array $value = null, ?array $args = null)
    {
        $this->validateRmaRequest->validateInput($args['input']);
        list($number, $email, $lastname) = $this->getNumberEmailLastname($args['input']['token']);

        $order = $this->getOrder($number);
        $this->validateRmaRequest->validateOrder($order, $lastname, $email);

        $rma = $this->requestRma->execute((int)$order->getEntityId(), 0, $args['input']);

        if (isset($args['input']['comment_text'])) {
            $this->comment->addComment($rma, $args['input']['comment_text'], false, false);
        }

        return [
            'return' => $this->rmaFormatter->format($rma),
            'model' => $rma,
        ];
    }

    /**
     * Retrieve order details based on order number
     *
     * @param string $number
     * @return OrderInterface
     * @throws GraphQlNoSuchEntityException|\Magento\Framework\Exception\NoSuchEntityException
     */
    private function getOrder(string $number): OrderInterface
    {
        $searchCriteria = $this->searchCriteriaBuilderFactory->create()
            ->addFilter('increment_id', $number)
            ->addFilter('store_id', $this->storeManager->getStore()->getId())
            ->create();

        $orders = $this->orderRepository->getList($searchCriteria)->getItems();
        if (empty($orders)) {
            $this->validateRmaRequest->cannotLocateOrder();
        }

        return reset($orders);
    }

    /**
     * Retrieve number, email and lastname from token
     *
     * @param string $token
     * @return array
     * @throws GraphQlNoSuchEntityException
     */
    private function getNumberEmailLastname(string $token): array
    {
        $data = $this->token->decrypt($token);
        if (count($data) !== 3) {
            $this->validateRmaRequest->cannotLocateOrder();
        }
        return $data;
    }
}
