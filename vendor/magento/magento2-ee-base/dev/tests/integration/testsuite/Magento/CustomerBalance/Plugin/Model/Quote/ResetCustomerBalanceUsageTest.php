<?php
/**
 * ADOBE CONFIDENTIAL
 *
 * Copyright 2018 Adobe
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
 */
declare(strict_types=1);

namespace Magento\CustomerBalance\Plugin\Model\Quote;

use Magento\TestFramework\Helper\Bootstrap;
use Magento\Quote\Model\Quote;

/**
 * Test for Magento\CustomerBalance\Plugin\Model\Quote\ResetCustomerBalanceUsage
 */
class ResetCustomerBalanceUsageTest extends \PHPUnit\Framework\TestCase
{
    /**
     * @magentoDataFixture Magento/Sales/_files/quote_with_customer.php
     * @dataProvider executeDataProvider
     * @param bool $useCustomerBalance
     * @param bool $expected
     *
     * @return void
     */
    public function testAfterRemoveItem(bool $useCustomerBalance, bool $expected): void
    {
        $quote = Bootstrap::getObjectManager()->create(Quote::class);
        $quote->load('test01', 'reserved_order_id');

        $quote->setUseCustomerBalance($useCustomerBalance);
        $quote->removeItem($quote->getAllItems()[0]->getItemId());

        $this->assertEquals($expected, $quote->getUseCustomerBalance());
    }

    /**
     * @return array
     */
    public static function executeDataProvider(): array
    {
        return [
            [true, false],
            [false, false],
        ];
    }
}
