<?php
/************************************************************************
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
 ***********************************************************************/

namespace Magento\CustomerSegment\Controller\Adminhtml;

use Magento\Customer\Test\Fixture\Customer;
use Magento\CustomerSegment\Model\ResourceModel\Segment as SegmentResource;
use Magento\CustomerSegment\Model\Segment;
use Magento\Logging\Model\Event;
use Magento\Logging\Model\ResourceModel\Event as LoggingResource;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Xpath;
use Magento\TestFramework\TestCase\AbstractBackendController;
use Magento\CustomerSegment\Test\Fixture\Segment as SegmentFixture;

#[
    AppArea('adminhtml'),
    DbIsolation(false),
    AppIsolation(true),
]
class IndexTest extends AbstractBackendController
{
    /**
     * @var SegmentResource
     */
    private $segmentResource;

    /**
     * @var LoggingResource
     */
    private $loggingResource;

    /**
     * @var \Magento\TestFramework\Fixture\DataFixtureStorage
     */
    private $fixtures;

    /**
     * @inheritdoc
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->segmentResource = $this->_objectManager->create(
            SegmentResource::class
        );
        $this->loggingResource = $this->_objectManager->create(
            LoggingResource::class
        );
        $this->fixtures = DataFixtureStorageManager::getStorage();
    }

    /**
     * Checks that all important blocks are successfully created and rendered
     *
     * @magentoDbIsolation enabled
     */
    public function testNewAction()
    {
        $this->dispatch('backend/customersegment/index/new/');
        $body = $this->getResponse()->getBody();
        $this->assertEquals(
            1,
            Xpath::getElementsCountForXpath(
                '//form[@id="edit_form"]',
                $body
            )
        );
        $this->assertEquals(
            1,
            Xpath::getElementsCountForXpath(
                '//*[@id="magento_customersegment_segment_tabs"]',
                $body
            )
        );
    }

    /**
     * Checks possibility to save customer segment
     *
     * @magentoDbIsolation enabled
     */
    public function testSaveAction()
    {
        $segment = $this->_objectManager->create(Segment::class);
        $this->segmentResource->load($segment, 'Customer Segment 1', 'name');
        $this->dispatch(
            'backend/customersegment/index/save/id/' . $segment->getId()
        );
        $content = $this->getResponse()->getBody();
        $this->assertStringNotContainsString(
            'Unable to save the segment.',
            $content
        );
    }

    #[
        DbIsolation(false),
        AppIsolation(true),
        DataFixture(Customer::class, as: 'customer'),
        DataFixture(SegmentFixture::class, as: 'segment'),
    ]
    public function testMatchActionLogging()
    {
        $segment = $this->fixtures->get('segment');
        $segment->matchCustomers();

        /** @var Event $loggingModel */
        $loggingModel = $this->_objectManager->create(Event::class);
        $this->loggingResource->load(
            $loggingModel,
            'magento_customersegment',
            'event_code'
        );
        $this->assertEmpty($loggingModel->getId());

        $this->dispatch(
            'backend/customersegment/index/match/id/' . $segment->getId()
        );

        $this->loggingResource->load(
            $loggingModel,
            'magento_customersegment',
            'event_code'
        );
        $this->assertNotEmpty($loggingModel->getId());
        $expected = json_encode([
            'general' => __(
                'Matching Customers of Segment %1 is added to messages queue.',
                $segment->getId()
            )
        ]);
        $this->assertEquals($expected, $loggingModel->getInfo());
    }
}
