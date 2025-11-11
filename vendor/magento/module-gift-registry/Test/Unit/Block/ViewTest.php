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

namespace Magento\GiftRegistry\Test\Unit\Block;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;
use Magento\GiftRegistry\Block\View;
use Magento\Framework\Pricing\Helper\Data as PricingHelper;
use Magento\GiftRegistry\Model\ItemFactory;
use Magento\Directory\Model\CountryFactory;
use Magento\GiftRegistry\Model\TypeFactory;
use Magento\Catalog\Block\Product\Context;
use Magento\Framework\Stdlib\DateTime\Timezone;

class ViewTest extends TestCase
{
    /**
     * @var View
     */
    private $view;

    /**
     * @var Context|MockObject
     */
    private $contextMock;

    /**
     * @var PricingHelper|MockObject
     */
    private $pricingHelperMock;

    /**
     * @var ItemFactory|MockObject
     */
    private $itemFactoryMock;

    /**
     * @var CountryFactory|MockObject
     */
    private $countryFactoryMock;

    /**
     * @var TypeFactory|MockObject
     */
    private $typeFactoryMock;

    /**
     * @var Timezone|MockObject
     */
    private $localeDateMock;

    protected function setUp(): void
    {
        $this->contextMock = $this->createMock(Context::class);
        $this->pricingHelperMock = $this->createMock(PricingHelper::class);
        $this->itemFactoryMock = $this->createMock(ItemFactory::class);
        $this->countryFactoryMock = $this->createMock(CountryFactory::class);
        $this->typeFactoryMock = $this->createMock(TypeFactory::class);
        $this->localeDateMock = $this->createMock(Timezone::class);

        $this->contextMock->method('getLocaleDate')->willReturn($this->localeDateMock);

        $this->view = new View(
            $this->contextMock,
            $this->pricingHelperMock,
            $this->itemFactoryMock,
            $this->countryFactoryMock,
            $this->typeFactoryMock,
            []
        );
    }

    public function testGetFormattedDate()
    {
        $date = '2025-10-25';
        $expectedFormattedDate = 'Oct 25, 2025';

        $dateTime = new \DateTime($date);
        $this->localeDateMock->expects($this->once())
            ->method('formatDateTime')
            ->with($this->equalTo($dateTime), \IntlDateFormatter::MEDIUM, \IntlDateFormatter::NONE, null, 'UTC')
            ->willReturn($expectedFormattedDate);

        $this->assertEquals($expectedFormattedDate, $this->view->getFormattedDate($date));
    }
}
