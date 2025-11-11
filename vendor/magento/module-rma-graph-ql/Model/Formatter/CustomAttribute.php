<?php
/************************************************************************
 * Copyright 2020 Adobe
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
 ***********************************************************************/

declare(strict_types=1);

namespace Magento\RmaGraphQl\Model\Formatter;

use Magento\Eav\Api\Data\AttributeInterface;
use Magento\Eav\Model\ResourceModel\Entity\Attribute\OptionValueProvider;
use Magento\Framework\GraphQl\Query\Uid;
use Magento\Framework\Serialize\SerializerInterface;

/**
 * RMA custom attribute formatter
 */
class CustomAttribute
{
    /**
     * @var SerializerInterface
     */
    private $serializer;

    /**
     * @var Uid
     */
    private $idEncoder;

    /**
     * @var OptionValueProvider
     */
    private $optionValueProvider;

    /**
     * @var \Magento\Store\Model\StoreManagerInterface
     */
    private $storeManager;

    /**
     * @param SerializerInterface $serializer
     * @param Uid $idEncoder
     * @param OptionValueProvider $optionValueProvider
     * @param \Magento\Store\Model\StoreManagerInterface $storeManager
     */
    public function __construct(
        SerializerInterface $serializer,
        Uid $idEncoder,
        OptionValueProvider $optionValueProvider,
        \Magento\Store\Model\StoreManagerInterface $storeManager
    ) {
        $this->serializer = $serializer;
        $this->idEncoder = $idEncoder;
        $this->optionValueProvider = $optionValueProvider;
        $this->storeManager = $storeManager;
    }

    /**
     * Format custom attribute according to the GraphQL schema
     *
     * @param AttributeInterface $attribute
     * @param mixed $value
     * @return array
     */
    public function format(AttributeInterface $attribute, $value): array
    {
        if (in_array($attribute->getFrontendInput(), ['select', 'multiselect'], true)) {
            $value = $this->optionValueProvider->get((int)$value);
        }

        return [
            'uid' =>  $this->idEncoder->encode((string)$attribute->getAttributeId()),
            'label' => $this->getFrontendLabels($attribute),
            'value' => $this->serializer->serialize($value)
        ];
    }

    /**
     * Get frontend labels according to store
     *
     * @param AttributeInterface $attribute
     * @return string|null
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function getFrontendLabels(AttributeInterface $attribute): ?string
    {
        $storeId = $this->storeManager->getStore()->getId();

        $frontendLabels = [];
        foreach ($attribute->getFrontendLabels() as $label) {
            $frontendLabels[$label->getStoreId()] = $label->getLabel();
        }

        return $frontendLabels[$storeId] ?? $attribute->getDefaultFrontendLabel();
    }
}
