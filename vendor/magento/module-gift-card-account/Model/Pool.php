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
declare(strict_types=1);

namespace Magento\GiftCardAccount\Model;

use Magento\Framework\Math\Random;
use Magento\GiftCardAccount\Model\ResourceModel\Pool as PoolResource;

/**
 * GiftCardAccount Pool class
 *
 * @method string getCode()
 * @method \Magento\GiftCardAccount\Model\Pool setCode(string $value)
 * @method int getStatus()
 * @method \Magento\GiftCardAccount\Model\Pool setStatus(int $value)
 */
class Pool extends \Magento\GiftCardAccount\Model\Pool\AbstractPool
{
    public const CODE_FORMAT_ALPHANUM = 'alphanum';

    public const CODE_FORMAT_ALPHA = 'alpha';

    public const CODE_FORMAT_NUM = 'num';

    public const XML_CONFIG_CODE_FORMAT = 'giftcard/giftcardaccount_general/code_format';

    public const XML_CONFIG_CODE_LENGTH = 'giftcard/giftcardaccount_general/code_length';

    public const XML_CONFIG_CODE_PREFIX = 'giftcard/giftcardaccount_general/code_prefix';

    public const XML_CONFIG_CODE_SUFFIX = 'giftcard/giftcardaccount_general/code_suffix';

    public const XML_CONFIG_CODE_SPLIT = 'giftcard/giftcardaccount_general/code_split';

    public const XML_CONFIG_POOL_SIZE = 'giftcard/giftcardaccount_general/pool_size';

    public const XML_CONFIG_POOL_THRESHOLD = 'giftcard/giftcardaccount_general/pool_threshold';

    public const CODE_GENERATION_ATTEMPTS = 1000;

    /**
     * @var array
     */
    protected $_giftCardCodeParams = [];

    /**
     * Store Manager var
     *
     * @var \Magento\Store\Model\StoreManagerInterface
     */
    protected $_storeManager = null;

    /**
     * @var Random
     */
    private $randomMath;

    /**
     * @param \Magento\Framework\Model\Context $context
     * @param \Magento\Framework\Registry $registry
     * @param \Magento\Store\Model\StoreManagerInterface $storeManager
     * @param \Magento\Framework\Model\ResourceModel\AbstractResource $resource
     * @param \Magento\Framework\Data\Collection\AbstractDb $resourceCollection
     * @param array $giftCardCodeParams
     * @param array $data
     * @param \Magento\Framework\Math\Random $randomMath
     */
    public function __construct(
        \Magento\Framework\Model\Context $context,
        \Magento\Framework\Registry $registry,
        \Magento\Store\Model\StoreManagerInterface $storeManager,
        ?\Magento\Framework\Model\ResourceModel\AbstractResource $resource = null,
        ?\Magento\Framework\Data\Collection\AbstractDb $resourceCollection = null,
        array $giftCardCodeParams = [],
        array $data = [],
        ?Random $randomMath = null
    ) {
        parent::__construct($context, $registry, $resource, $resourceCollection, $data);
        $this->_storeManager = $storeManager;
        $this->_giftCardCodeParams = $giftCardCodeParams;
        $this->randomMath = $randomMath ?? \Magento\Framework\App\ObjectManager::getInstance()->get(Random::class);
    }

    /**
     * Construct class
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init(PoolResource::class);
    }

    /**
     * Generate Pool
     *
     * @return $this
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function generatePool()
    {
        $this->cleanupFree();

        $website = $this->_storeManager->getWebsite($this->getWebsiteId());
        $size = $website->getConfig(self::XML_CONFIG_POOL_SIZE);

        for ($i = 0; $i < $size; $i++) {
            $attempt = 0;
            do {
                if ($attempt >= self::CODE_GENERATION_ATTEMPTS) {
                    throw new \Magento\Framework\Exception\LocalizedException(
                        __('We were unable to create full code pool size. Please check settings and try again.')
                    );
                }
                $code = $this->_generateCode();
                $attempt++;
            } while ($this->getResource()->exists($code));

            $this->getResource()->saveCode($code);
        }
        return $this;
    }

    /**
     * Checks pool threshold and call codes generation in case if free codes count is less than threshold value
     *
     * @return $this
     */
    public function applyCodesGeneration()
    {
        $website = $this->_storeManager->getWebsite($this->getWebsiteId());
        $threshold = $website->getConfig(self::XML_CONFIG_POOL_THRESHOLD);
        if ($this->getPoolUsageInfo()->getFree() < $threshold) {
            $this->generatePool();
        }
        return $this;
    }

    /**
     * Generate gift card code
     *
     * @return string
     */
    protected function _generateCode()
    {
        $website = $this->_storeManager->getWebsite($this->getWebsiteId());

        $format = $website->getConfig(self::XML_CONFIG_CODE_FORMAT);
        if (!$format) {
            $format = 'alphanum';
        }
        $length = max(1, (int)$website->getConfig(self::XML_CONFIG_CODE_LENGTH));
        $split = max(0, (int)$website->getConfig(self::XML_CONFIG_CODE_SPLIT));
        $suffix = $website->getConfig(self::XML_CONFIG_CODE_SUFFIX);
        $prefix = $website->getConfig(self::XML_CONFIG_CODE_PREFIX);

        $splitChar = $this->getCodeSeparator();
        $code = $this->randomMath->getRandomString($length, $this->_giftCardCodeParams['charset'][$format]);

        if ($split > 0) {
            $code = implode($splitChar, str_split($code, $split));
        }

        $code = "{$prefix}{$code}{$suffix}";
        return $code;
    }

    /**
     * Get gift card code separator character
     *
     * @return string
     */
    public function getCodeSeparator()
    {
        return isset($this->_giftCardCodeParams['separator']) ? $this->_giftCardCodeParams['separator'] : '';
    }
}
