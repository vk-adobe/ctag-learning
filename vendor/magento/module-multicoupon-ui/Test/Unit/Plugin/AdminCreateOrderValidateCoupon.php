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

use Magento\Multicoupon\Model\Config\Config;
use Magento\Framework\Escaper;
use Magento\Framework\Message\ManagerInterface;
use Magento\Quote\Api\Data\CartExtensionInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Item;
use Magento\Sales\Model\Order\Create\ValidateCoupon;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class AdminCreateOrderValidateCoupon extends TestCase
{
    /**
     * @var Config|Config&MockObject|MockObject
     */
    private Config $config;
    /**
     * @var ManagerInterface|ManagerInterface&MockObject|MockObject
     */
    private ManagerInterface $messageManager;
    /**
     * @var Escaper|Escaper&MockObject|MockObject
     */
    private Escaper $escaper;

    /**
     * @inheritdoc
     */
    protected function setUp(): void
    {
        $this->config = $this->createMock(Config::class);
        $this->messageManager = $this->createMock(ManagerInterface::class);
        $this->escaper = $this->createMock(Escaper::class);
    }

    /**
     * @return void
     * @throws \PHPUnit\Framework\MockObject\Exception
     */
    public function testAroundExecuteCaseInsensitiveCouponCode(): void
    {
        $subject = $this->createMock(ValidateCoupon::class);
        $proceed = function () {
        };
        $data = [
            'coupon' => [
                'code' => 'Coupon_Code'
            ]
        ];

        $item = $this->createMock(Item::class);
        $item->expects($this->any())->method('__call')->willReturn(false);
        $quote = $this->createMock(Quote::class);
        $quote->expects($this->once())->method('getAllItems')->willReturn([$item]);
        $extensionAttributes = $this->createMock(CartExtensionInterface::class);
        $extensionAttributes->expects($this->once())->method('getCouponCodes')->willReturn(['COUPON_CODE']);
        $quote->expects($this->once())->method('getExtensionAttributes')->willReturn($extensionAttributes);
        $this->messageManager->expects($this->once())
            ->method('addSuccessMessage')
            ->with(__('The coupon code has been accepted.'));

        $plugin = new \Magento\MulticouponUi\Plugin\AdminCreateOrderValidateCoupon(
            $this->config,
            $this->messageManager,
            $this->escaper
        );
        $plugin->aroundExecute($subject, $proceed, $quote, $data);
    }
}
