<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
namespace Magento\CatalogEvent\Model\ResourceModel\Event;

use Magento\CatalogEvent\Model\Event;
use Magento\CatalogEvent\Model\ResourceModel\Event as EventResource;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * Integration tests for \Magento\CatalogEvent\Model\ResourceModel\Event\Collection class.
 *
 * @magentoDataFixture Magento/CatalogEvent/_files/events.php
 */
class CollectionTest extends TestCase
{
    /**
     * @var Collection
     */
    protected $_collection;

    /**
     * @var EventResource
     */
    private $eventResource;

    /**
     * @inheritdoc
     */
    protected function setUp(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $this->_collection = $objectManager->create(Collection::class)
            ->addOrder('category_id', Collection::SORT_ORDER_ASC);
        $this->eventResource = $objectManager->get(EventResource::class);
    }

    /**
     * Assert that collection contains expected item at expected index within the expected number of items
     *
     * @param int $expectedItemCount
     * @param int $expectedItemIndex
     * @param array $expectedItemData
     * @return void
     */
    protected function _assertCollectionData(int $expectedItemCount, int $expectedItemIndex, array $expectedItemData)
    {
        $items = array_values($this->_collection->getItems());
        $this->assertEquals($expectedItemCount, count($items), 'Expected number of collection items.');

        /** @var Event $actualItem */
        $actualItem = $items[$expectedItemIndex];

        $this->assertInstanceOf(Event::class, $actualItem);
        foreach ($expectedItemData as $filedName => $expectedValue) {
            $actualValue = $actualItem->getDataUsingMethod($filedName);
            $this->assertEquals(
                $expectedValue,
                $actualValue,
                "Field '{$filedName}' value doesn't match expectations."
            );
        }
    }

    /**
     * @return array
     */
    public static function loadDataProvider(): array
    {
        return [
            'closed event' => [
                'expectedItemIndex' => 0,
                'expectedItemData' => [
                    'category_id' => null,
                    'display_state' => Event::DISPLAY_CATEGORY_PAGE,
                    'sort_order' => 30,
                    'status' => Event::STATUS_CLOSED,
                    'image' => 'default_store_view.jpg',
                ],
            ],
            'open event' => [
                'expectedItemIndex' => 1,
                'expectedItemData' => [
                    'category_id' => 1,
                    'display_state' => Event::DISPLAY_PRODUCT_PAGE,
                    'sort_order' => 20,
                    'status' => Event::STATUS_OPEN,
                    'image' => 'default_website.jpg',
                ],
            ],
            'upcoming event' => [
                'expectedItemIndex' => 2,
                'expectedItemData' => [
                    'category_id' => 2,
                    'display_state' => 3, // Event::DISPLAY_CATEGORY_PAGE and Event::DISPLAY_PRODUCT_PAGE
                    'sort_order' => 10,
                    'status' => Event::STATUS_UPCOMING,
                    'image' => 'default_store_view.jpg',
                ],
            ],
        ];
    }

    /**
     * @dataProvider loadDataProvider
     * @param int $expectedItemIndex
     * @param array $expectedItemData
     * @return void
     */
    public function testLoad(int $expectedItemIndex, array $expectedItemData): void
    {
        $this->_collection->addCategoryData()->addImageData();
        $this->_assertCollectionData(3, $expectedItemIndex, $expectedItemData);
    }

    /**
     * @return array|array[]
     */
    public static function loadVisibleDataProvider(): array
    {
        $result = self::loadDataProvider();

        unset($result['closed event']);
        $result['open event']['expectedItemIndex'] = 0;
        $result['upcoming event']['expectedItemIndex'] = 1;

        return $result;
    }

    /**
     * @dataProvider loadVisibleDataProvider
     * @param int $expectedItemIndex
     * @param array $expectedItemData
     * @return void
     */
    public function testLoadVisible(int $expectedItemIndex, array $expectedItemData): void
    {
        $this->_collection->addCategoryData()
            ->addImageData()
            ->addVisibilityFilter();
        $this->_assertCollectionData(2, $expectedItemIndex, $expectedItemData);
    }

    /**
     * @dataProvider addFieldToFilterDataProvider
     * @param $value
     * @param $expectedCount
     * @param $expectedItemData
     * @return void
     */
    public function testAddFieldToFilter($value, $expectedCount, $expectedItemData): void
    {
        $this->_collection->addCategoryData()
            ->addImageData()
            ->addFieldToFilter('display_state', $value);
        $this->_assertCollectionData($expectedCount, 0, $expectedItemData);
    }

    /**
     * Data for testAddFieldToFilter
     *
     * @return array
     */
    public static function addFieldToFilterDataProvider(): array
    {
        $data = self::loadDataProvider();

        return [
            [
                'value' => Event::DISPLAY_CATEGORY_PAGE,
                'expectedCount' => 2,
                'expectedItemData' => $data['closed event']['expectedItemData'],
            ],
            [
                'value' => Event::DISPLAY_PRODUCT_PAGE,
                'expectedCount' => 2,
                'expectedItemData' => $data['open event']['expectedItemData'],
            ],
            [
                'value' => 0,
                'expectedCount' => 3,
                'expectedItemData' => $data['closed event']['expectedItemData'],
            ],
        ];
    }

    /**
     * Checks that event image is preserved after event status change
     *
     * @return void
     */
    public function testPreserveEventImageAfterStatusChange(): void
    {
        $eventItems = $this->_collection->addImageData()->getItemsByColumnValue('category_id', 2);
        $event = array_shift($eventItems);
        $event->setStatus(Event::STATUS_OPEN);
        $this->eventResource->save($event);

        $this->_collection->clear();
        $savedEvent = $this->_collection->getItemById($event->getId());
        $this->assertEquals('default_store_view.jpg', $savedEvent->getImage());
    }
}
