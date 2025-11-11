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

/**
 * Gift wrapping options model
 *
 * @author      Magento Core Team <core@magentocommerce.com>
 */
namespace Magento\GiftWrapping\Model;

use Magento\Framework\DataObject;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\App\ObjectManager;

/**
 * Gift wrapping options model.
 *
 * @deprecated 101.0.0 Currently doesn't used, will be removed in the nearest backward incompatible release.
 * @see d673aeed
 */
class Options extends \Magento\Framework\DataObject
{
    /**
     * Serializer for converting JSON to string and vise verse.
     *
     * @var Json
     */
    private $serializer;

    /**
     * Options constructor.
     *
     * @param Json|null $serializer Parameter is optional for backward compatibility.
     */
    public function __construct(?Json $serializer = null)
    {
        $this->serializer = $serializer ?: ObjectManager::getInstance()->get(Json::class);
    }

    /**
     * @var Current data object
     */
    protected $_dataObject = null;

    /**
     * Set gift wrapping options data object
     *
     * @param DataObject $item
     * @return \Magento\GiftWrapping\Model\Options
     */
    public function setDataObject($item)
    {
        if ($item instanceof DataObject && $item->getGiftwrappingOptions()) {
            $this->addData($this->serializer->unserialize($item->getGiftwrappingOptions()));
            $this->_dataObject = $item;
        }
        return $this;
    }

    /**
     * Update gift wrapping options data object
     *
     * @return \Magento\GiftWrapping\Model\Options
     */
    public function update()
    {
        $this->_dataObject->setGiftwrappingOptions($this->serializer->serialize($this->getData()));
        return $this;
    }
}
