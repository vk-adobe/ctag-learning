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

namespace Magento\GiftCard\Pricing\Render;

use Magento\Catalog\Model\Product;
use Magento\Framework\Pricing\Price\PriceInterface;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Catalog\Pricing\Render\FinalPriceBox as RenderPrice;
use Magento\Framework\Pricing\Render\RendererPool;
use Magento\Framework\View\Element\Template;
use Magento\Catalog\Model\Product\Pricing\Renderer\SalableResolverInterface;
use Magento\Catalog\Pricing\Price\MinimalPriceCalculatorInterface;

/**
 * Gift card final price box
 */
class FinalPriceBox extends RenderPrice
{
    /**
     * @var PriceCurrencyInterface
     */
    protected $priceCurrency;

    /**
     * @var array
     */
    protected $minMaxCache = [];

    /**
     * @var array
     */
    protected $amountsCache = [];

    /**
     * @param Template\Context $context
     * @param Product $saleableItem
     * @param PriceInterface $price
     * @param RendererPool $rendererPool
     * @param PriceCurrencyInterface $priceCurrency
     * @param array $data
     * @param SalableResolverInterface $salableResolver
     * @param MinimalPriceCalculatorInterface $minimalPriceCalculator
     */
    public function __construct(
        Template\Context $context,
        Product $saleableItem,
        PriceInterface $price,
        RendererPool $rendererPool,
        PriceCurrencyInterface $priceCurrency,
        array $data = [],
        ?SalableResolverInterface $salableResolver = null,
        ?MinimalPriceCalculatorInterface $minimalPriceCalculator = null
    ) {
        $this->priceCurrency = $priceCurrency;
        parent::__construct(
            $context,
            $saleableItem,
            $price,
            $rendererPool,
            $data,
            $salableResolver,
            $minimalPriceCalculator
        );
        $this->calculateMinMaxPrices();
    }

    /**
     * Check regular price
     *
     * @return bool
     */
    public function isRegularPrice()
    {
        return !$this->isOpenAmountAvailable() && (count($this->getAmounts()) === 1);
    }

    /**
     * Check for open amount if availble
     *
     * @return bool
     */
    public function isOpenAmountAvailable()
    {
        return $this->saleableItem->getAllowOpenAmount() ? true : false;
    }

    /**
     * Get regular price
     *
     * @return bool|float
     */
    public function getRegularPrice()
    {
        $amount = $this->getAmounts();
        return count($amount) === 1 ? array_shift($amount) : false;
    }

    /**
     * Get amount
     *
     * @return array
     */
    public function getAmounts()
    {
        if (!empty($this->amountsCache)) {
            return $this->amountsCache;
        }

        foreach ((array)$this->saleableItem->getGiftcardAmounts() as $amount) {
            $this->amountsCache[] = $amount['website_value'];
        }
        sort($this->amountsCache);
        return $this->amountsCache;
    }

    /**
     * Format currency
     *
     * @param float $amount
     * @param bool $includeContainer
     * @return string
     */
    public function convertAndFormatCurrency($amount, $includeContainer = true)
    {
        return $this->priceCurrency->convertAndFormat($amount, $includeContainer);
    }

    /**
     * Convert currency
     *
     * @param float $amount
     * @return float
     */
    public function convertCurrency($amount)
    {
        return $this->priceCurrency->convert($amount);
    }

    /**
     * Check if amount available
     *
     * @return bool
     */
    public function isAmountAvailable()
    {
        return $this->saleableItem->getGiftcardAmounts() ? true : false;
    }

    /**
     * Get minimum open  amount
     *
     * @return float|null
     */
    public function getOpenAmountMin()
    {
        return $this->saleableItem->getOpenAmountMin();
    }

    /**
     * Get maximum open  amount
     *
     * @return float|null
     */
    public function getOpenAmountMax()
    {
        return $this->saleableItem->getOpenAmountMax();
    }

    /**
     * Get Current currency
     *
     * @return string
     */
    public function getCurrentCurrency()
    {
        return $this->_storeManager->getStore()->getCurrentCurrencyCode();
    }

    /**
     * Get minimum value
     *
     * @return float|null
     */
    public function getMinValue()
    {
        return  $this->minMaxCache['min'];
    }

    /**
     * Check if minimum equals to maximum
     *
     * @return bool
     */
    public function isMinEqualToMax()
    {
        return ($this->minMaxCache['min'] && $this->minMaxCache['max'])
            ? $this->minMaxCache['min'] === $this->minMaxCache['max']
            : false;
    }

    /**
     * Calculate minimum maximum prices
     *
     * @return $this
     * @SuppressWarnings(PHPMD.NPathComplexity)
     */
    protected function calculateMinMaxPrices()
    {
        $min = null;
        $max = null;
        if ($this->isOpenAmountAvailable()) {
            $min = $this->getOpenAmountMin() ? $this->getOpenAmountMin() : 0;
            $max = $this->getOpenAmountMax() ? $this->getOpenAmountMax() : 0;
        }

        foreach ($this->getAmounts() as $amount) {
            $min = $min === null ? $amount : min($min, $amount);
            $max = $max === null ? $amount : max($max, $amount);
        }

        $this->minMaxCache = ['min' => $min, 'max' => $max];

        return $this;
    }

    /**
     * Retrieve custom option 'giftcard_amount' value
     *
     * @return float
     */
    public function getGiftcardAmount()
    {
        $value = 0.;
        if ($this->getSaleableItem()->hasPreconfiguredValues()) {
            $customOption = $this->getSaleableItem()->getPreconfiguredValues()->getData('giftcard_amount');
            if ($customOption) {
                $value = $customOption ?: 0.;
            }
        }
        return $value;
    }

    /**
     * @inheritdoc
     */
    public function getCacheKeyInfo()
    {
        return array_merge(parent::getCacheKeyInfo(), [$this->getRenderForm()]);
    }
}
