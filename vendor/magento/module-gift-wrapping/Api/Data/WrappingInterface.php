<?php
/************************************************************************
 * Copyright 2014 Adobe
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
namespace Magento\GiftWrapping\Api\Data;

/**
 * Interface WrappingInterface
 * @api
 * @since 100.0.2
 */
interface WrappingInterface extends \Magento\Framework\Api\ExtensibleDataInterface
{
    /**#@+
     * Constants for keys of data array. Identical to the name of the getter in snake case
     */
    public const WRAPPING_ID = 'wrapping_id';
    public const DESIGN = 'design';
    public const STATUS = 'status';
    public const BASE_PRICE = 'base_price';
    public const IMAGE_NAME = 'image_name';
    public const IMAGE_BASE64_CONTENT = 'image_base64_content';
    public const BASE_CURRENCY_CODE = 'base_currency_code';
    public const WEBSITE_IDS = 'website_ids';
    /**#@-*/

    /**
     * Get wrapping ID
     *
     * @return int
     */
    public function getWrappingId();

    /**
     * Set wrapping ID
     *
     * @param int $id
     * @return $this
     */
    public function setWrappingId($id);

    /**
     * Get design
     *
     * @return string
     */
    public function getDesign();

    /**
     * Set design
     *
     * @param string $design
     * @return $this
     */
    public function setDesign($design);

    /**
     * Get status
     *
     * @return int
     */
    public function getStatus();

    /**
     * Set Status
     *
     * @param int $status
     * @return $this
     */
    public function setStatus($status);

    /**
     * Get base price
     *
     * @return float
     */
    public function getBasePrice();

    /**
     * Set Base Price
     *
     * @param float $price
     * @return $this
     */
    public function setBasePrice($price);

    /**
     * Get image name
     *
     * @return string|null
     */
    public function getImageName();

    /**
     * Set image name
     *
     * @param string|null $name
     * @return $this
     */
    public function setImageName($name);

    /**
     * Get image base64 encode
     *
     * @return string|null
     */
    public function getImageBase64Content();

    /**
     * Set image base 64 content
     *
     * @param string|null $content
     * @return $this
     */
    public function setImageBase64Content($content);

    /**
     * Get base currency code
     *
     * @return string|null
     */
    public function getBaseCurrencyCode();

    /**
     * Set base currency code
     *
     * @param string|null $code
     * @return $this
     */
    public function setBaseCurrencyCode($code);

    /**
     * Get website ids
     *
     * @return int[]|null
     */
    public function getWebsiteIds();

    /**
     * Set website ids
     *
     * @param int[]|null $ids
     * @return $this
     */
    public function setWebsiteIds(?array $ids = null);

    /**
     * Retrieve wrapping image URL.
     *
     * Function returns URL of a temporary wrapping image if it exists.
     *
     * @return string|null
     */
    public function getImageUrl();

    /**
     * Retrieve existing extension attributes object or create a new one.
     *
     * @return \Magento\GiftWrapping\Api\Data\WrappingExtensionInterface|null
     */
    public function getExtensionAttributes();

    /**
     * Set an extension attributes object.
     *
     * @param \Magento\GiftWrapping\Api\Data\WrappingExtensionInterface $extensionAttributes
     * @return $this
     */
    public function setExtensionAttributes(
        \Magento\GiftWrapping\Api\Data\WrappingExtensionInterface $extensionAttributes
    );
}
