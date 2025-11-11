<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
namespace Magento\Banner\Model\ResourceModel\Catalogrule;

/**
 * @magentoDataFixture Magento/Catalog/_files/product_simple.php
 * @magentoDataFixture Magento/Banner/_files/banner_catalog_rule.php
 * @magentoDbIsolation disabled
 */
class CollectionTest extends \PHPUnit\Framework\TestCase
{
    /**
     * @var \Magento\Banner\Model\ResourceModel\Catalogrule\Collection
     */
    protected $_collection;

    /**
     * @var \Magento\Banner\Model\Banner
     */
    protected $_banner;

    /**
     * @var int
     */
    protected static $_websiteId = 1;

    /**
     * @var int
     */
    protected static $_customerGroupId = \Magento\Customer\Model\GroupManagement::NOT_LOGGED_IN_ID;

    protected function setUp(): void
    {
        $this->_collection = \Magento\TestFramework\Helper\Bootstrap::getObjectManager()->create(
            \Magento\Banner\Model\ResourceModel\Catalogrule\Collection::class
        );
        $this->_banner = \Magento\TestFramework\Helper\Bootstrap::getObjectManager()->create(
            \Magento\Banner\Model\Banner::class
        );
        $this->_banner->load('Test Dynamic Block', 'name');
    }

    protected function tearDown(): void
    {
        $this->_collection = null;
        $this->_banner = null;
    }

    public function testConstructor()
    {
        $this->assertStringEndsWith('magento_banner_catalogrule', $this->_collection->getMainTable());
    }

    public function testBannerCatalogrule()
    {
        $this->assertCount(1, $this->_collection->getItems());
        $this->assertEquals($this->_banner->getId(), $this->_collection->getFirstItem()->getBannerId());
    }

    public function testAddWebsiteCustomerGroupFilter()
    {
        $this->_collection->addWebsiteCustomerGroupFilter(self::$_websiteId, self::$_customerGroupId);
        $this->testBannerCatalogrule();
    }

    /**
     * @dataProvider addWebsiteCustomerGroupFilterWrongDataDataProvider
     */
    public function testAddWebsiteCustomerGroupFilterWrongData($websiteId, $customerGroupId)
    {
        $this->assertCount(1, $this->_collection->getItems());
        $this->assertEmpty(
            $this->_collection->addWebsiteCustomerGroupFilter($websiteId, $customerGroupId)->getAllIds()
        );
    }

    /**
     * @return array
     */
    public static function addWebsiteCustomerGroupFilterWrongDataDataProvider()
    {
        return [
            'wrong website' => [self::$_websiteId + 1, self::$_customerGroupId],
            'wrong customer group' => [self::$_websiteId, self::$_customerGroupId + 1]
        ];
    }
}
