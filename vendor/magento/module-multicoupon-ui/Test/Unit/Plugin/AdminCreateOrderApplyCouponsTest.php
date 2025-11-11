<?php
/************************************************************************
 *
 * ADOBE CONFIDENTIAL
 * ___________________
 *
 * Copyright 2024 Adobe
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

namespace Magento\MulticouponUi\Test\Unit\Plugin;

use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\DataObject;
use Magento\MulticouponUi\Plugin\AdminCreateOrderApplyCoupons;
use Magento\Quote\Model\Quote;
use Magento\Sales\Model\AdminOrder\Create;
use Magento\Multicoupon\Api\CouponManagementInterface;
use Magento\Multicoupon\Model\Config\Config;
use Magento\Framework\Message\ManagerInterface;
use Magento\SalesRule\Model\ValidateCouponCode;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class AdminCreateOrderApplyCouponsTest extends TestCase
{
    /**
     * @var Config|MockObject
     */
    private Config $config;

    /**
     * @var CouponManagementInterface|MockObject
     */
    private CouponManagementInterface $couponManagement;

    /**
     * @var ManagerInterface|MockObject
     */
    private ManagerInterface $messageManager;

    /**
     * @var ValidateCouponCode|MockObject
     */
    private ValidateCouponCode $validateCouponCode;

    /**
     * @inheritdoc
     */
    protected function setUp(): void
    {
        $this->config = $this->createMock(Config::class);
        $this->couponManagement = $this->createMock(CouponManagementInterface::class);
        $this->messageManager = $this->createMock(ManagerInterface::class);
        $this->validateCouponCode = $this->createMock(ValidateCouponCode::class);

        parent::setUp();
    }

    /**
     * @return void
     * @throws \PHPUnit\Framework\MockObject\Exception
     */
    public function testAfterImportPostDataCaseInsensitiveCouponCode(): void
    {
        $customerId = 1;
        $couponCode = 'test_123';
        $data = [
            'coupon' => [
                'append' => $couponCode
            ]
        ];
        $subject = $this->createMock(Create::class);

        $extensionAttributes = $this->createMock(DataObject::class);
        $extensionAttributes->expects($this->exactly(2))->method('__call');

        $customer = $this->createMock(CustomerInterface::class);
        $customer->expects($this->once())->method('getId')->willReturn($customerId);

        $this->validateCouponCode->expects($this->once())
            ->method('execute')
            ->with([$couponCode], $customerId)
            ->willReturn([strtoupper($couponCode)]);
        $this->config->expects($this->once())->method('getMaximumNumberOfCoupons')->willReturn(1);

        $quote = $this->createMock(Quote::class);
        $quote->expects($this->exactly(2))
            ->method('getExtensionAttributes')
            ->willReturn($extensionAttributes);
        $quote->expects($this->once())->method('getCustomerIsGuest')->willReturn(false);
        $quote->expects($this->exactly(2))->method('getCustomer')->willReturn($customer);
        $quote->expects($this->once())->method('__call')->with('setCouponCode', [$couponCode]);

        $result = $this->createMock(Create::class);
        $result->expects($this->once())->method('getQuote')->willReturn($quote);

        $pluginInstance = new AdminCreateOrderApplyCoupons(
            $this->config,
            $this->couponManagement,
            $this->messageManager,
            $this->validateCouponCode
        );
        $pluginInstance->afterImportPostData($subject, $result, $data);
    }
}
