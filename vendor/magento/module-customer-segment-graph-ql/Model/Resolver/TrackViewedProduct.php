<?php
/**
 * Copyright 2025 Adobe
 * All Rights Reserved.
 *
 * NOTICE: All information contained herein is, and remains
 * the property of Adobe and its suppliers, if any. The intellectual
 * and technical concepts contained herein are proprietary to Adobe
 * and its suppliers and are protected by all applicable intellectual
 * property laws, including trade secret and copyright laws.
 * Dissemination of this information or reproduction of this material
 * is strictly forbidden unless prior written permission is obtained from
 * Adobe.
 */
declare(strict_types=1);

namespace Magento\CustomerSegmentGraphQl\Model\Resolver;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Customer\Model\Visitor;
use Magento\CustomerSegment\Model\AddViewedProduct;
use Magento\CustomerSegment\Model\Customer;
use Magento\Framework\Event\Observer;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException;
use Magento\Framework\GraphQl\Exception\GraphQlNoSuchEntityException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\GraphQl\Model\Query\ContextInterface;
use Magento\Reports\Model\Event;
use Magento\Reports\Model\ReportStatus;

/**
 * Track product view event
 */
class TrackViewedProduct implements ResolverInterface
{
    /**
     * TrackViewedProduct constructor
     *
     * @param ProductRepositoryInterface $productRepository
     * @param AddViewedProduct $addViewedProduct
     * @param Customer $customer
     * @param ReportStatus $reportStatus
     * @param Visitor $customerVisitor
     * @param Observer $observer
     */
    public function __construct(
        private readonly ProductRepositoryInterface $productRepository,
        private readonly AddViewedProduct           $addViewedProduct,
        private readonly Customer                   $customer,
        private readonly ReportStatus               $reportStatus,
        private readonly Visitor                    $customerVisitor,
        private readonly Observer                   $observer
    ) {
    }

    /**
     * @inheritDoc
     */
    public function resolve(
        Field $field,
        $context,
        ResolveInfo $info,
        ?array $value = null,
        ?array $args = null
    ): bool {
        if (!$this->reportStatus->isReportEnabled((string)Event::EVENT_PRODUCT_VIEW)) {
            throw new GraphQlAuthorizationException(__('Report for product view event is disabled.'));
        }

        /** @var ContextInterface $context */
        if (!$context->getExtensionAttributes()->getIsCustomer()) {
            $this->customerVisitor->initByRequest($this->observer);
        }

        try {
            $product = $this->productRepository->get($args['sku']);
        } catch (NoSuchEntityException) {
            throw new GraphQlNoSuchEntityException(__('Could not find specified product.'));
        }
        $this->addViewedProduct->execute((int) $product->getId());

        $this->customer->processEvent(
            'catalog_controller_product_view',
            $context->getUserId(),
            (int) $context->getExtensionAttributes()->getStore()->getWebsiteId()
        );

        return true;
    }
}
