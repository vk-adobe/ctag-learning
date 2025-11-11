<?php
/************************************************************************
 *
 * ADOBE CONFIDENTIAL
 * ___________________
 *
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
 * ************************************************************************
 */
declare(strict_types=1);

namespace Magento\BundleStaging\Model\Product;

use Magento\Bundle\Api\Data\OptionInterface;
use Magento\Bundle\Api\ProductLinkManagementInterface;
use Magento\Bundle\Api\ProductOptionRepositoryInterface as OptionRepository;
use Magento\Bundle\Model\Product\CheckOptionLinkIfExist;
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Model\Product\Type;
use Magento\Framework\EntityManager\MetadataPool;
use Magento\Framework\EntityManager\Operation\ExtensionInterface;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Bundle product Delete Handler
 */
class DeleteHandler implements ExtensionInterface
{
    /**
     * @param OptionRepository $optionRepository
     * @param CheckOptionLinkIfExist $checkOptionLinkIfExist
     * @param ProductLinkManagementInterface $productLinkManagement
     */
    public function __construct(
        private readonly OptionRepository $optionRepository,
        private readonly CheckOptionLinkIfExist $checkOptionLinkIfExist,
        private readonly ProductLinkManagementInterface $productLinkManagement,
    ) {
    }

    /**
     * Removes Bundle product Links and Options
     *
     * @param object $entity
     * @param array $arguments
     *
     * @return ProductInterface|object
     *
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function execute($entity, $arguments = [])
    {
        if ($entity->getTypeId() != Type::TYPE_BUNDLE) {
            return $entity;
        }

        $options = $this->optionRepository->getListByProduct($entity);
        if (!$options) {
            return $entity;
        }

        foreach ($options as $option) {
            $this->removeOptionLinks($entity->getData('sku'), $option);
            $this->optionRepository->delete($option);
        }

        return $entity;
    }

    /**
     * Remove option product links
     *
     * @param string $entitySku
     * @param OptionInterface $option
     *
     * @return void
     * @throws InputException
     * @throws NoSuchEntityException
     */
    private function removeOptionLinks($entitySku, $option)
    {
        $links = $option->getProductLinks();
        if (empty($links)) {
            return;
        }

        foreach ($links as $link) {
            $linkCanBeDeleted = $this->checkOptionLinkIfExist->execute($entitySku, $option, $link);
            if ($linkCanBeDeleted && $option->getId()) {
                $this->productLinkManagement->removeChild($entitySku, $option->getId(), $link->getSku());
            }
        }
    }
}
