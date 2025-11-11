<?php
/************************************************************************
 *
 *  ADOBE CONFIDENTIAL
 *  ___________________
 *
 *  Copyright 2015 Adobe
 *  All Rights Reserved.
 *
 *  NOTICE: All information contained herein is, and remains
 *  the property of Adobe and its suppliers, if any. The intellectual
 *  and technical concepts contained herein are proprietary to Adobe
 *  and its suppliers and are protected by all applicable intellectual
 *  property laws, including trade secret and copyright laws.
 *  Dissemination of this information or reproduction of this material
 *  is strictly forbidden unless prior written permission is obtained
 *  from Adobe.
 *  ************************************************************************
 */
namespace Magento\AdvancedSalesRule\Model\Rule\Condition\FilterTextGenerator\Product;

use Magento\AdvancedSalesRule\Model\Rule\Condition\ConcreteCondition\Product\Categories;
use Magento\AdvancedRule\Model\Condition\FilterTextGeneratorInterface;
use Magento\Catalog\Model\ProductCategoryList;
use Magento\Framework\App\ObjectManager;

class Category implements FilterTextGeneratorInterface
{
    /**
     * @var ProductCategoryList
     */
    private $productCategoryList;

    /**
     * @param ProductCategoryList|null $categoryList
     */
    public function __construct(
        ?ProductCategoryList $categoryList = null
    ) {
        $this->productCategoryList = $categoryList ?: ObjectManager::getInstance()->get(ProductCategoryList::class);
    }

    /**
     *  Generates an array of filter text strings based on the categories of products in a given quote address.
     *
     * @param \Magento\Framework\DataObject $quoteAddress
     * @return string[]
     */
    public function generateFilterText(\Magento\Framework\DataObject $quoteAddress)
    {
        $filterText = [];
        if ($quoteAddress instanceof \Magento\Quote\Model\Quote\Address) {
            $items = $quoteAddress->getAllItems();
            foreach ($items as $item) {
                $product = $item->getProduct();
                $categoryIds = $this->productCategoryList->getCategoryIds($product->getId());
                foreach ($categoryIds as $categoryId) {
                    $text = Categories::FILTER_TEXT_PREFIX . $categoryId;
                    if (!in_array($text, $filterText)) {
                        $filterText[] = $text;
                    }
                }
            }
        }
        return $filterText;
    }
}
