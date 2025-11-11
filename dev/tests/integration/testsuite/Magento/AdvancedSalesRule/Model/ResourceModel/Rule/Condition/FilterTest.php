<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
namespace Magento\AdvancedSalesRule\Model\ResourceModel\Rule\Condition;

use Magento\TestFramework\Helper\Bootstrap;
use Magento\AdvancedSalesRule\Model\ResourceModel\Rule\Condition\Filter;

/**
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 * @magentoDataFixture Magento/SalesRule/_files/rules_category.php
 */
class FilterTest extends \PHPUnit\Framework\TestCase
{
    /**
     * @var Filter
     */
    private $filter;

    /**
     * @var \Magento\Framework\ObjectManagerInterface
     */
    private $objectManager;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
        $this->filter = $this->objectManager->create(Filter::class);
    }

    /**
     * @dataProvider insertRuleFilterDataProvider
     * @param $data
     * @SuppressWarnings(PHPMD.UnusedLocalVariable)
     */
    public function testInsertRuleFilters($data)
    {
        /** @var \Magento\SalesRule\Model\Rule $rule */
        $rule = $this->objectManager->get(\Magento\Framework\Registry::class)
            ->registry('_fixture/Magento_SalesRule_Category');

        foreach ($data as $key => $tmp) {
            $data[$key]['rule_id'] = $rule->getRuleId();
        }

        $connection = $this->filter->getConnection();
        $filtersSelect = $connection->select()
            ->where('rule_id = ?', $rule->getRuleId())
            ->from($this->filter->getMainTable());

        $origCount = $filtersSelect->query()->rowCount();

        $this->assertTrue($this->filter->insertFilters($data));

        $items = $filtersSelect->query()->fetchAll();

        // verify rule_filter_id exists and remove rule_filter_id from $items
        foreach ($items as $index => $item) {
            $this->assertArrayHasKey('rule_filter_id', $items[$index]);
            unset($items[$index]['rule_filter_id']);
        }

        $this->assertEquals($origCount + count($data), count($items));
        $this->assertEquals($data[0], $items[count($items) - 2]);
        $this->assertEquals($data[1], $items[count($items) - 1]);
    }

    /**
     */
    public function testDeleteRuleFilters()
    {
        /** @var \Magento\SalesRule\Model\Rule $rule */
        $rule = $this->objectManager->get(\Magento\Framework\Registry::class)
            ->registry('_fixture/Magento_SalesRule_Category');

        $connection = $this->filter->getConnection();
        $filtersSelect = $connection->select()
            ->where('rule_id = ?', $rule->getRuleId())
            ->from($this->filter->getMainTable());

        $origItemsCount = $filtersSelect->query()->rowCount();
        $this->assertGreaterThan(0, $origItemsCount, 'testDeleteRuleFilters expects at least 1 filter');

        $this->assertTrue($this->filter->deleteRuleFilters([$rule->getRuleId()]));

        $itemsCount = $filtersSelect->query()->rowCount();
        $this->assertEquals(0, $itemsCount);
    }

    /**
     * @return array
     */
    public static function insertRuleFilterDataProvider()
    {
        return [
            '2_categories_one_group' => [
                [
                    [
                        'rule_id' => null,
                        'group_id' => 2,
                        'weight' => 0.5,
                        'filter_text' => 'product:category:2',
                        'filter_text_generator_class' =>
                            \Magento\AdvancedSalesRule\Model\Rule\Condition\FilterTextGenerator\Product\Category::class,
                        'filter_text_generator_arguments' => '[]',
                        'is_coupon' => '0',
                    ],
                    [
                        'rule_id' => null,
                        'group_id' => 2,
                        'weight' => 0.5,
                        'filter_text' => 'product:category:3',
                        'filter_text_generator_class' =>
                            \Magento\AdvancedSalesRule\Model\Rule\Condition\FilterTextGenerator\Product\Category::class,
                        'filter_text_generator_arguments' => '[]',
                        'is_coupon' => '0',
                    ],
                ]
            ]
        ];
    }

    /**
     * @dataProvider getFilterTextGeneratorsDataProvider
     * @param $class
     * @param $arguments
     * @magentoDataFixture Magento/SalesRule/_files/rules_group_not_categories_sku_attr.php
     * @magentoDataFixture Magento/SalesRule/_files/rules_group_all_categories.php
     * @magentoDataFixture Magento/SalesRule/_files/rules_group_any_categories_price_attr_set_any.php
     */
    public function testGetFilterTextGenerators($class, $arguments)
    {
        $connection = $this->filter->getConnection();
        $filtersSelect = $connection->select()->from($this->filter->getMainTable());

        $availableFilters = $filtersSelect->query()->fetchAll();

        //testing that null values are available
        $nullCnt = 0;
        foreach ($availableFilters as $filterElem) {
            foreach ($filterElem as $filterVal) {
                if ($filterVal === null) {
                    $nullCnt++;
                }
            }
        }
        $this->assertGreaterThan(0, $nullCnt, 'Test requires that at least one of the rules filtered have null values');

        $filteredArray = $this->filter->getFilterTextGenerators();
        //testing that no null filter went through
        foreach ($filteredArray as $filteredElem) {
            foreach ($filteredElem as $filtered) {
                if ($filtered === null) {
                    $this->fail('Filtering null values are not accepted');
                }
            }
        }

        $this->assertTrue(
            $this->isInArgumentArrayOnce($class . $arguments, $filteredArray),
            'Failing asserting ' . $class . ' with ' . $arguments . ' doesn\'t exist or not unique in filters the array'
        );
    }

    /**
     * @return array
     */
    public static function getFilterTextGeneratorsDataProvider()
    {
        return [
            'attr_set' =>  [
                'class' =>
                    \Magento\AdvancedSalesRule\Model\Rule\Condition\FilterTextGenerator\Product\Attribute::class,
                'arguments' => '{"attribute":"attribute_set_id"}',
            ],
            'sku' =>  [
                'class' =>
                    \Magento\AdvancedSalesRule\Model\Rule\Condition\FilterTextGenerator\Product\Attribute::class,
                'arguments' => '{"attribute":"sku"}',
            ],
            'category' =>  [
                'class' =>
                    \Magento\AdvancedSalesRule\Model\Rule\Condition\FilterTextGenerator\Product\Category::class,
                'arguments' => '[]',
            ]
        ];
    }

    /**
     * check if filter string is in array
     * @param string $filterString
     * @param array $filterArray
     * @return bool
     */
    protected function isInArgumentArrayOnce($filterString, $filterArray)
    {
        $count = 0;
        if (is_array($filterArray)) {
            foreach ($filterArray as $filterElem) {
                if (isset($filterElem['filter_text_generator_class']) &&
                    isset($filterElem['filter_text_generator_arguments'])
                ) {
                    $conc = $filterElem['filter_text_generator_class'] . $filterElem['filter_text_generator_arguments'];
                    if ($conc == $filterString) {
                        $count++;
                    }
                }
            }
        }
        return $count == 1;
    }

    /**
     * @dataProvider filterRulesDataProvider
     * @param array $inputArray
     * @param int $count
     * @magentoDataFixture Magento/AdvancedSalesRule/_files/delete_salesrule_filters.php
     * @magentoDataFixture Magento/SalesRule/_files/rules_group_not_categories_sku_attr.php
     * @magentoDataFixture Magento/SalesRule/_files/rules_group_all_categories.php
     * @magentoDataFixture Magento/SalesRule/_files/rules_group_any_categories_price_attr_set_any.php
     */
    public function testFilterRules($inputArray, $count)
    {
        $this->assertEquals($count, count($this->filter->filterRules($inputArray)));
    }

    public function testFilterRulesQueryNoFullTableScan()
    {
        $connection = $this->filter->getConnection();
        $filterText = ['test1', 'test2'];

        // Use reflection to access the private method
        $reflection = new \ReflectionClass($this->filter);
        $method = $reflection->getMethod('getFilterRulesSelect');
        $method->setAccessible(true);

        $select = $method->invokeArgs($this->filter, [$filterText]);

        // Use EXPLAIN to check if the query uses an index
        $explain = $connection->fetchAll('EXPLAIN ' . $select);

        $fullTableScan = true;
        foreach ($explain as $row) {
            if (!empty($row['type']) && $row['type'] !== 'ALL') {
                $fullTableScan = false;
                break;
            }
        }

        $this->assertFalse($fullTableScan, 'The query results in a full table scan');
    }

    /**
     * @return array
     */
    public static function filterRulesDataProvider()
    {
        return [
            'true_set' =>  [
                'inputArray' =>
                    [
                        'true',
                        'product:attribute:sku:prod1',
                    ],
                    'count' => 1
            ],
            'one_cat_set' =>  [
                'inputArray' =>
                    [
                        'product:attribute:sku:prod1',
                        'product:category:3',
                    ],
                    'count' => 1
            ],
            'cat_true_set' =>  [
                'inputArray' =>
                    [
                        'true',
                        'product:category:2',
                        'product:category:3',
                        'product:category:4',
                    ],
                    'count' => 3
            ],
            'three_cat_set' =>  [
                'inputArray' =>
                    [
                        'product:category:2',
                        'product:category:3',
                        'product:category:4',
                    ],
                    'count' => 2
            ],

        ];
    }
}
