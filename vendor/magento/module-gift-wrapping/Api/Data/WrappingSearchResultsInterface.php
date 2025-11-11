<?php
/************************************************************************
 *
 * ADOBE CONFIDENTIAL
 * ___________________
 *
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
 * ************************************************************************
 */
namespace Magento\GiftWrapping\Api\Data;

/**
 * Interface WrappingSearchResultsInterface
 * @api
 * @since 100.0.2
 */
interface WrappingSearchResultsInterface extends \Magento\Framework\Api\SearchResultsInterface
{
    /**
     * Get items
     *
     * @return \Magento\GiftWrapping\Api\Data\WrappingInterface[]
     */
    public function getItems();

    /**
     * Set items
     *
     * @param \Magento\GiftWrapping\Api\Data\WrappingInterface[] $items
     * @return $this
     */
    public function setItems(?array $items = null);
}
