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

namespace Magento\Multicoupon\Test\Unit\Model;

use Magento\Framework\Api\ExtensionAttributesInterface;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Multicoupon\Model\CouponManagement;
use Magento\Quote\Api\CouponManagementInterface as QuoteCouponManagementInterface;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Multicoupon\Model\Config\Config as MulticouponConfig;
use Magento\Quote\Api\Data\CartExtension;
use Magento\Quote\Model\Quote;
use Magento\SalesRule\Api\CouponRepositoryInterface;
use Magento\SalesRule\Api\Data\CouponInterface;
use Magento\SalesRule\Api\Data\CouponSearchResultInterface;
use Magento\SalesRule\Model\ValidateCouponCode;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)
 */
class CouponManagementTest extends TestCase
{
    /**
     * @var MulticouponConfig|MulticouponConfig&MockObject|MockObject
     */
    private MulticouponConfig $config;

    /**
     * @var CartRepositoryInterface|CartRepositoryInterface&MockObject|MockObject
     */
    private CartRepositoryInterface $quoteRepository;

    /**
     * @var QuoteCouponManagementInterface|MockObject|QuoteCouponManagementInterface&MockObject
     */
    private QuoteCouponManagementInterface $quoteCouponManagement;

    /**
     * @var ValidateCouponCode|MockObject|ValidateCouponCode&MockObject
     */
    private ValidateCouponCode $validateCouponCode;

    /**
     * @var CouponRepositoryInterface|CouponRepositoryInterface&MockObject|MockObject
     */
    private CouponRepositoryInterface $couponRepository;

    /**
     * @var SearchCriteriaBuilder|MockObject|SearchCriteriaBuilder&MockObject
     */
    private SearchCriteriaBuilder $criteriaBuilder;

    /**
     * @inheritdoc
     */
    protected function setUp(): void
    {
        $this->config = $this->createMock(MulticouponConfig::class);
        $this->quoteRepository = $this->createMock(CartRepositoryInterface::class);
        $this->quoteCouponManagement = $this->createMock(QuoteCouponManagementInterface::class);
        $this->validateCouponCode = $this->createMock(ValidateCouponCode::class);
        $this->couponRepository = $this->createMock(CouponRepositoryInterface::class);
        $this->criteriaBuilder = $this->createMock(SearchCriteriaBuilder::class);

        parent::setUp();
    }

    /**
     * @return void
     * @throws \Magento\Framework\Exception\AlreadyExistsException
     * @throws \Magento\Framework\Exception\InputException
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     * @throws \PHPUnit\Framework\MockObject\Exception
     */
    public function testReplaceWithCaseInsensitiveCoupons(): void
    {
        $cartId = 1;
        $couponCode = 'Coupon_Code';
        $couponCodes = [$couponCode];

        $quote = $this->createMock(Quote::class);
        $quote->expects($this->once())->method('getItemsCount')->willReturn(1);
        $quote->expects($this->once())->method('getCustomerIsGuest')->willReturn(true);
        $quote->expects($this->once())->method('collectTotals');
        $extensionAttributes = $this->getMockBuilder(ExtensionAttributesInterface::class)
            ->disableOriginalConstructor()
            ->addMethods(['setCouponCodes'])
            ->getMock();
        $extensionAttributes->expects($this->any())->method('setCouponCodes');
        $quote->expects($this->any())->method('getExtensionAttributes')->willReturn($extensionAttributes);
        $quote->expects($this->any())->method('__call')->willReturn('1');

        $this->quoteRepository->expects($this->once())
            ->method('get')
            ->with($cartId)
            ->willReturn($quote);
        $this->config->expects($this->once())->method('getMaximumNumberOfCoupons')->willReturn(1);
        $this->validateCouponCode->expects($this->once())
            ->method('execute')
            ->with($couponCodes, null)
            ->willReturn([strtoupper($couponCode)]);

        $this->criteriaBuilder->expects($this->once())->method('addFilter')->willReturnSelf();
        $this->criteriaBuilder->expects($this->once())
            ->method('create')
            ->willReturn($this->createMock(SearchCriteriaInterface::class));
        $couponList = $this->createMock(CouponSearchResultInterface::class);
        $couponModel = $this->createMock(CouponInterface::class);
        $couponModel->expects($this->once())->method('getRuleId')->willReturn(1);
        $couponModel->expects($this->once())->method('getCode')->willReturn(strtoupper($couponCode));
        $couponList->expects($this->once())->method('getItems')->willReturn([$couponModel]);
        $this->couponRepository->expects($this->once())->method('getList')->willReturn($couponList);

        $couponManagement = new CouponManagement(
            $this->config,
            $this->quoteRepository,
            $this->quoteCouponManagement,
            $this->validateCouponCode,
            $this->couponRepository,
            $this->criteriaBuilder
        );
        $couponManagement->replace($cartId, $couponCodes);
    }
}
