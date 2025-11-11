<?php
/**
 * Copyright 2024 Adobe
 * All rights reserved.
 * See COPYING.txt for license details.
 */
namespace Magento\AdvancedSalesRule\Model\Rule\Condition\FilterTextGenerator\Address;

use Magento\AdvancedRule\Model\Condition\FilterTextGeneratorInterface;
use Magento\Quote\Model\Quote\Address;
use Magento\Framework\DataObject;

abstract class AbstractFilterGenerator implements FilterTextGeneratorInterface
{
    /**
     * @var string
     */
    protected $attribute;

    /**
     * @param array $data
     */
    public function __construct(array $data)
    {
        $this->attribute = $data['attribute'];
    }

    /**
     * Generate filter text for the given address
     *
     * @param DataObject $quoteAddress
     * @return string[]
     */
    public function generateFilterText(DataObject $quoteAddress)
    {
        $filterText = [];
        if ($quoteAddress instanceof Address) {
            $value = $quoteAddress->getData($this->attribute) ?? $quoteAddress->getQuote()->getPayment()->getMethod();
            if (is_scalar($value)) {
                $filterText[] = $this->getFilterTextPrefix() . $this->attribute . ':' . $value;
            }
        }
        return $filterText;
    }

    /**
     * Abstract function
     *
     * @return string
     */
    abstract protected function getFilterTextPrefix();
}
