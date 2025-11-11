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
namespace Magento\GiftCard\Model\Giftcard;

use Magento\GiftCard\Api\Data\GiftcardAmountInterface;

/**
 * Class for Amount
 * @codeCoverageIgnore
 */
class Amount extends \Magento\Framework\Model\AbstractExtensibleModel implements GiftcardAmountInterface
{
    public const KEY_WEBSITE_ID = 'website_id';
    public const KEY_VALUE = 'value';
    public const KEY_WEBSITE_VALUE = 'website_value';
    public const ATTRIBUTE_ID = 'attribute_id';

    /**
     * Init resource model
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init(\Magento\GiftCard\Model\ResourceModel\Giftcard\Amount::class);
    }

    /**
     * Get WebsiteId
     *
     * @return int
     */
    public function getWebsiteId()
    {
        return $this->getData(self::KEY_WEBSITE_ID);
    }

    /**
     * Set WebsiteId
     *
     * @param int $websiteId
     * @return $this
     */
    public function setWebsiteId($websiteId)
    {
        return $this->setData(self::KEY_WEBSITE_ID, $websiteId);
    }

    /**
     * Get Value
     *
     * @return float
     */
    public function getValue()
    {
        return $this->getData(self::KEY_VALUE);
    }

    /**
     * Set Value
     *
     * @param float $value
     * @return $this
     */
    public function setValue($value)
    {
        return $this->setData(self::KEY_VALUE, $value);
    }

    /**
     * Get WebsiteValue
     *
     * @return float
     */
    public function getWebsiteValue()
    {
        return $this->getData(self::KEY_WEBSITE_VALUE);
    }

    /**
     * Set Website Value
     *
     * @param float $websiteValue
     * @return $this
     */
    public function setWebsiteValue($websiteValue)
    {
        return $this->setData(self::KEY_WEBSITE_VALUE, $websiteValue);
    }

    /**
     * Get ExtensionAttributes
     *
     * @return \Magento\GiftCard\Api\Data\GiftcardAmountExtensionInterface|null
     */
    public function getExtensionAttributes()
    {
        return $this->_getExtensionAttributes();
    }

    /**
     * Set ExtensionAttributes
     *
     * @param \Magento\GiftCard\Api\Data\GiftcardAmountExtensionInterface $extensionAttributes
     * @return $this
     */
    public function setExtensionAttributes(
        ?\Magento\GiftCard\Api\Data\GiftcardAmountExtensionInterface $extensionAttributes = null
    ) {
        return $this->_setExtensionAttributes($extensionAttributes);
    }

    /**
     * Get AttributeId
     *
     * @return int
     */
    public function getAttributeId()
    {
        return $this->getData(self::ATTRIBUTE_ID);
    }

    /**
     * Set AttributeId
     *
     * @param int $attributeId
     * @return $this
     */
    public function setAttributeId($attributeId)
    {
        return $this->setData(self::ATTRIBUTE_ID, $attributeId);
    }
}
