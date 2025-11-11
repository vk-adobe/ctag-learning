<?php
/**
 * Copyright 2024 Adobe
 * All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magento\AdvancedSalesRule\Test\Unit\Model\Rule\Condition\FilterTextGenerator\Address;

use Magento\AdvancedSalesRule\Model\Rule\Condition\FilterTextGenerator\Address\PaymentMethod;
use Magento\Framework\DataObject;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address;
use Magento\Quote\Model\Quote\Payment;
use PHPUnit\Framework\MockObject\MockObject;

class PaymentMethodTest extends \PHPUnit\Framework\TestCase
{
    /**
     * test: generateFilterText()
     *
     * situation: if param is not an Address from a Quote, the generated filter text should be empty
     */
    public function testForEmptyGenerateFilterText()
    {
        $filterTextGenerator = new PaymentMethod(['attribute' => 'kiwi']);
        $param = new DataObject();
        $filterText = $filterTextGenerator->generateFilterText($param);
        $this->assertEmpty($filterText, "Expected 'filterText' to be empty");
    }

    /**
     * test: generateFilterText()
     *
     * situation: typical usage
     *
     * @dataProvider generateFilterTextDataProvider
     */
    public function testGenerateFilterText($attrCode, $attrValue, $actualValue, $expected)
    {
        $filterTextGenerator = new PaymentMethod(['attribute' => $attrCode]);

        /** @var Address|MockObject $quoteAddress */
        $quoteAddress = $this->buildQuoteAddress($attrCode, $attrValue, $actualValue);

        $filterText = $filterTextGenerator->generateFilterText($quoteAddress);
        $this->verifyResults($filterText, $expected);
    }

    /**
     * @return array
     */
    public static function generateFilterTextDataProvider()
    {
        return [
            'typical' => [
                'attrCode' => 'kiwi',
                'attrValue' => 'fearless',
                'actualValue' => null,
                'expected' => ':kiwi:fearless',
            ],

            'null value' => [
                'attrCode' => 'kiwi',
                'attrValue' => null,
                'actualValue' => null,
                'expected' => null,
            ],

            'array value' => [
                'attrCode' => 'kiwi',
                'attrValue' => ['some', 'random', 'array'],
                'actualValue' => null,
                'expected' => null,
            ],

            'object value' => [
                'attrCode' => 'kiwi',
                'attrValue' => new DataObject(),
                'actualValue' => null,
                'expected' => null,
            ],

            'attrCode and attrValue null' => [
                'attrCode' => 'payment_method',
                'attrValue' => null,
                'actualValue' => 'checkmo',
                'expected' => ':payment_method:checkmo',
            ],
        ];
    }

    // --- helpers ------------------------------------------------------------

    protected function verifyResults(array $filterText, $expectedValue)
    {
        if ($expectedValue === null) {
            $this->assertEmpty($filterText, "'filterText' should be empty. Actual is" . print_r($filterText, true));
            return;
        }

        if (!$this->findMe($expectedValue, $filterText)) {
            $this->fail("'filterText' does not contain expected value: " . $expectedValue);
        }

        $this->assertTrue(sizeof($filterText) == 1, "Expected 'filterText' to only have 1 entry in it");
    }

    protected function findMe($needle, array $haystack)
    {
        foreach ($haystack as $entry) {
            if (strpos($entry, $needle) !== false) {
                return true;
            }
        }
        return false;
    }

    protected function buildQuoteAddress($attrCode, $attrValue, $actualValue)
    {
        $className = Address::class;
        $quoteAddress = $this->createPartialMock($className, ['getData', 'getQuote']);
        $quoteMock = $this->createPartialMock(Quote::class, ['getPayment']);
        $paymentMock = $this->createPartialMock(Payment::class, ['getMethod']);
        $quoteAddress->expects($this->any())->method('getData')->with($attrCode)->willReturn($attrValue);
        $quoteAddress->expects($this->any())->method('getQuote')->willReturn($quoteMock);
        $quoteMock->expects($this->any())->method('getPayment')->willReturn($paymentMock);
        $paymentMock->expects($this->any())->method('getMethod')->willReturn($actualValue);
        return $quoteAddress;
    }
}
