<?php
/**
 * Copyright 2024 Adobe
 * All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magento\ConfigurableProductStaging\Test\Unit\Block\Adminhtml\Update\Entity;

use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product\Type;
use Magento\ConfigurableProduct\Model\Product\Type\Configurable;
use Magento\ConfigurableProductStaging\Block\Adminhtml\Update\Entity\SaveButton;
use Magento\Framework\App\RequestInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class SaveButtonTest extends TestCase
{
    /**
     * @var RequestInterface|MockObject
     */
    private $requestMock;

    /**
     * @var ProductRepositoryInterface|MockObject
     */
    private $productRepositoryMock;

    /**
     * @var SaveButton
     */
    private $saveButtonBlock;

    protected function setUp(): void
    {
        $this->requestMock = $this->getMockBuilder(RequestInterface::class)
            ->onlyMethods(['getParam'])
            ->getMockForAbstractClass();

        $this->productRepositoryMock = $this->getMockBuilder(ProductRepositoryInterface::class)
            ->onlyMethods(['getById'])
            ->getMockForAbstractClass();

        $this->saveButtonBlock = new SaveButton(
            $this->requestMock,
            $this->productRepositoryMock
        );
    }

    /**
     * Check metadata for default product types
     *
     * @dataProvider defaultBehaviourDataProvider
     * @param int $productId
     * @param string $productType
     */
    public function testButtonDefaultMetadata(
        $productId,
        $productType
    ) {
        $this->requestMock->expects($this->once())
            ->method('getParam')
            ->with('id')
            ->willReturn($productId);

        $productMock = $this->getMockBuilder(ProductInterface::class)
            ->onlyMethods(['getTypeId'])
            ->getMockForAbstractClass();
        $productMock->expects($this->once())
            ->method('getTypeId')
            ->willReturn($productType);

        $this->productRepositoryMock->expects($this->once())
            ->method('getById')
            ->with($productId)
            ->willReturn($productMock);

        $result = $this->saveButtonBlock->getButtonData();

        $this->assertIsArray($result);

        $this->assertArrayHasKey('data_attribute', $result);
        $this->assertArrayHasKey('mage-init', $result['data_attribute']);
        $this->assertArrayHasKey('button', $result['data_attribute']['mage-init']);
        $this->assertArrayHasKey('event', $result['data_attribute']['mage-init']['button']);

        $this->assertEquals('save', $result['data_attribute']['mage-init']['button']['event']);
    }

    /**
     * Provide test data for default product types assertions
     *
     * @return array
     */
    public static function defaultBehaviourDataProvider()
    {
        return [
            [
                'productId' => 1,
                'productType' => 'test',
            ],
            [
                'productId' => null,
                'productType' => null,
            ],
        ];
    }

    /**
     * Check metadata for Configurable product type
     *
     * @dataProvider configurableBehaviourDataProvider
     * @param int $productId
     * @param string $productType
     */
    public function testButtonConfigurableProductMetadata(
        $productId,
        $productType
    ) {
        $this->requestMock->expects($this->once())
            ->method('getParam')
            ->with('id')
            ->willReturn($productId);

        $productMock = $this->getMockBuilder(ProductInterface::class)
            ->onlyMethods(['getTypeId'])
            ->getMockForAbstractClass();
        $productMock->expects($this->once())
            ->method('getTypeId')
            ->willReturn($productType);

        $this->productRepositoryMock->expects($this->once())
            ->method('getById')
            ->with($productId)
            ->willReturn($productMock);

        $result = $this->saveButtonBlock->getButtonData();

        $this->assertIsArray($result);

        $this->assertArrayHasKey('buttonAdapter', $result['data_attribute']['mage-init']);
        $this->assertArrayHasKey('actions', $result['data_attribute']['mage-init']['buttonAdapter']);
        $this->assertArrayHasKey('targetName', $result['data_attribute']['mage-init']['buttonAdapter']['actions'][0]);
        $this->assertArrayHasKey('actionName', $result['data_attribute']['mage-init']['buttonAdapter']['actions'][0]);

        $this->assertEquals(
            'catalogstaging_update_form.catalogstaging_update_form.configurableVariations',
            $result['data_attribute']['mage-init']['buttonAdapter']['actions'][0]['targetName']
        );
        $this->assertEquals(
            'serializeData',
            $result['data_attribute']['mage-init']['buttonAdapter']['actions'][0]['actionName']
        );
    }

    /**
     * Provide test data for configurable product types assertions
     *
     * @return array
     */
    public static function configurableBehaviourDataProvider()
    {
        return [
            [
                'productId' => 1,
                'productType' => Type::TYPE_SIMPLE,
            ],
            [
                'productId' => 2,
                'productType' => Type::TYPE_VIRTUAL,
            ],
            [
                'productId' => 3,
                'productType' => Configurable::TYPE_CODE,
            ],
        ];
    }
}
