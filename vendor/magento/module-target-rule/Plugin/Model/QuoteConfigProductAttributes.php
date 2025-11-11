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

namespace Magento\TargetRule\Plugin\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Quote\Model\Quote\Config;
use Magento\Store\Model\ScopeInterface;
use Magento\TargetRule\Model\ResourceModel\AttributeSelector;

class QuoteConfigProductAttributes
{
    private const CROSS_SELL_ENABLED = 'checkout/cart/crosssell_enabled';

    /**
     * @param AttributeSelector $attributeSelector
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(
        private AttributeSelector $attributeSelector,
        private ScopeConfigInterface $scopeConfig
    ) {
    }

    /**
     * Append target rule product attribute keys to select by quote item collection
     *
     * @param Config $subject
     * @param array $attributeKeys
     * @return array
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterGetProductAttributes(Config $subject, array $attributeKeys): array
    {
        if ($this->scopeConfig->getValue(self::CROSS_SELL_ENABLED, ScopeInterface::SCOPE_STORE)) {
            $activeAttributeCodes = $this->attributeSelector->getActiveAttributes();
            return array_unique(array_merge($attributeKeys, $activeAttributeCodes));
        }

        return $attributeKeys;
    }
}
