<?php
/**
 * Copyright 2024 Adobe
 * All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magento\GiftRegistry\Test\Unit\Model\Item;

use Magento\Catalog\Model\Product;
use Magento\GiftRegistry\Model\Item\Option;
use PHPUnit\Framework\TestCase;

class OptionTest extends TestCase
{
    /**
     * @param mixed $product
     * @param mixed $expectedProduct
     * @param int $expectedProductId
     * @dataProvider setProductDataProvider
     */
    public function testSetProduct($product, $expectedProduct, $expectedProductId)
    {
        if ($product!=null) {
            $product = $product($this);
            $expectedProduct = $expectedProduct($this);
        }
        $model = $this->createPartialMock(Option::class, ['getValue']);
        $model->setProduct($product);

        $this->assertEquals($expectedProduct, $model->getProduct());
        $this->assertEquals($expectedProductId, $model->getProductId());
    }

    protected function getMockForProductClass()
    {
        $product = $this->createPartialMock(Product::class, ['getId', '__sleep']);
        $product->expects($this->any())->method('getId')->willReturn(3);
        return $product;
    }

    public static function setProductDataProvider()
    {
        $product = static fn (self $testCase) => $testCase->getMockForProductClass();
        return [[$product, $product, 3], [null, null, null]];
    }
}
