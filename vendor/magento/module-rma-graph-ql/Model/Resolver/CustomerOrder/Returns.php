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

namespace Magento\RmaGraphQl\Model\Resolver\CustomerOrder;

use Magento\CustomerGraphQl\Model\Customer\GetCustomer;
use Magento\Framework\Api\SearchCriteriaBuilderFactory;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\Rma\Api\RmaRepositoryInterface;
use Magento\Rma\Model\Rma;
use Magento\RmaGraphQl\Model\Formatter\Returns as ReturnsFormatter;
use Magento\RmaGraphQl\Model\Validate\ValidateReturns;
use Magento\Sales\Api\Data\OrderInterface;

/**
 * Resolver for returns associated with a customer order
 */
class Returns implements ResolverInterface
{
    /**
     * Returns Constructor
     *
     * @param RmaRepositoryInterface $rmaRepository
     * @param ReturnsFormatter $returnsFormatter
     * @param GetCustomer $getCustomer
     * @param ValidateReturns $validateReturns
     * @param SearchCriteriaBuilderFactory $searchCriteriaBuilderFactory
     */
    public function __construct(
        private readonly RmaRepositoryInterface $rmaRepository,
        private readonly ReturnsFormatter $returnsFormatter,
        private readonly GetCustomer $getCustomer,
        private readonly ValidateReturns $validateReturns,
        private readonly SearchCriteriaBuilderFactory $searchCriteriaBuilderFactory
    ) {
    }

    /**
     * @inheritdoc
     */
    public function resolve(
        Field $field,
        $context,
        ResolveInfo $info,
        ?array $value = null,
        ?array $args = null
    ): array {
        $this->validateReturns->execute($args, $value, null);

        /** @var OrderInterface $order */
        $order = $value['model'];

        $searchCriteria = $this->searchCriteriaBuilderFactory->create()
            ->addFilter(Rma::ORDER_ID, $order->getEntityId())
            ->setCurrentPage($args['currentPage'])
            ->setPageSize($args['pageSize']);

        if (!$order->getCustomerIsGuest()) {
            $searchCriteria->addFilter(Rma::CUSTOMER_ID, $this->getCustomer->execute($context)->getId());
        }

        return $this->returnsFormatter->format($this->rmaRepository->getList($searchCriteria->create()));
    }
}
