<?php
/************************************************************************
 *
 * ADOBE CONFIDENTIAL
 * ___________________
 *
 * Copyright 2015 Adobe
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
namespace Magento\GiftCard\Api\Data;

use Magento\Framework\Api\ExtensibleDataInterface;

/**
 * Interface GiftcardAmountInterface: this interface is used to serialize and deserialize
 * EAV attribute giftcard_amounts
 *
 * @api
 * @since 100.0.2
 */
interface GiftcardAmountInterface extends ExtensibleDataInterface
{
    /**
     * Get AttributeId
     *
     * @return int
     * @since 101.0.0
     */
    public function getAttributeId();

    /**
     * Set AttributeId
     *
     * @param int $attributeId
     * @return $this
     * @since 101.0.0
     */
    public function setAttributeId($attributeId);

    /**
     * Get WebsiteId
     *
     * @return int
     */
    public function getWebsiteId();

    /**
     * Set WebsiteId
     *
     * @param int $websiteId
     * @return $this
     */
    public function setWebsiteId($websiteId);

    /**
     * Get Value
     *
     * @return float
     */
    public function getValue();

    /**
     * Set Value
     *
     * @param float $value
     * @return $this
     */
    public function setValue($value);

    /**
     * Get WebsiteValue
     *
     * @return float
     */
    public function getWebsiteValue();

    /**
     * Set WebsiteValue
     *
     * @param float $websiteValue
     * @return $this
     */
    public function setWebsiteValue($websiteValue);

    /**
     * Retrieve existing extension attributes object or create a new one.
     *
     * @return \Magento\GiftCard\Api\Data\GiftcardAmountExtensionInterface|null
     */
    public function getExtensionAttributes();

    /**
     * Set an extension attributes object.
     *
     * @param \Magento\GiftCard\Api\Data\GiftcardAmountExtensionInterface $extensionAttributes
     * @return $this
     */
    public function setExtensionAttributes(
        ?\Magento\GiftCard\Api\Data\GiftcardAmountExtensionInterface $extensionAttributes = null
    );
}
