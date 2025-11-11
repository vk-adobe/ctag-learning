<?php
/**
 * ADOBE CONFIDENTIAL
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
 */

declare(strict_types=1);

namespace Magento\CustomerCustomAttributesGraphQl\Model\Resolver;

use Magento\Customer\Api\AddressMetadataInterface;
use Magento\Eav\Model\Config;
use Magento\Eav\Model\Entity\Attribute\AbstractAttribute;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\Sales\Api\Data\OrderAddressInterface;

class GetCustomerAddressCustomAttribute implements ResolverInterface
{
    /**
     * @param Config $config
     */
    public function __construct(
        private readonly Config $config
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
        if (empty($value['address'])) {
            return [];
        }

        return $this->getCustomAttributes($value['address']);
    }

    /**
     * Get custom attributes on address
     *
     * @param OrderAddressInterface $address
     * @return array
     * @throws LocalizedException
     */
    private function getCustomAttributes(OrderAddressInterface $address): array
    {
        $customAttributes = [];
        $attributeCodes = $this->config->getEntityAttributes('customer_address');
        foreach ($attributeCodes as $attributeCode) {

            if (!$attributeCode->getIsUserDefined()) {
                continue;
            }

            $code = (string)$attributeCode->getAttributeCode();
            $optionValue = $address->getData($code) ?? $attributeCode->getDefaultValue() ?? '';

            $customAttribute = [
                'code' => $code,
                'value' => $optionValue,
                'entity_type' => AddressMetadataInterface::ATTRIBUTE_SET_ID_ADDRESS
            ];

            if (in_array($attributeCode->getFrontendInput(), ["select", "multiselect"])) {
                $customAttribute['selected_options'] = $this->getAttributeSelectedOption(
                    $attributeCode,
                    $optionValue
                );
            }

            $customAttributes[] = $customAttribute;
        }

        return $customAttributes;
    }

    /**
     * Get AttributeSelectedOption label/value pairs
     *
     * @param AbstractAttribute $attributeCode
     * @param int|string $optionValue
     * @return array
     * @throws LocalizedException
     */
    private function getAttributeSelectedOption(AbstractAttribute $attributeCode, int|string $optionValue): array
    {
        $selectedOptions = [];
        $selectedLabel = $attributeCode->getSource()?->getOptionText($optionValue) ?? '';
        $selectedLabels = (!is_array($selectedLabel)) ? [$selectedLabel] : $selectedLabel;

        foreach ($selectedLabels as $label) {
            $selectedOptions[] = [
                'label' => $label,
                'value' => $attributeCode->getSource()?->getOptionId($label) ?? '',
            ];
        }

        return $selectedOptions;
    }
}
