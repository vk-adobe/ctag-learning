<?php
/**
 * Copyright 2025 Adobe
 * All Rights Reserved.
 *
 * NOTICE: All information contained herein is, and remains
 * the property of Adobe and its suppliers, if any. The intellectual
 * and technical concepts contained herein are proprietary to Adobe
 * and its suppliers and are protected by all applicable intellectual
 * property laws, including trade secret and copyright laws.
 * Dissemination of this information or reproduction of this material
 * is strictly forbidden unless prior written permission is obtained from
 * Adobe.
 */
declare(strict_types=1);

namespace Magento\GraphQl\CustomerSegment;

use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Customer\Test\Fixture\Customer;
use Magento\Framework\Exception\AuthenticationException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Integration\Api\CustomerTokenServiceInterface;
use Magento\Reports\Model\Event;
use Magento\Reports\Model\Product\Index\Viewed;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorage;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\TestCase\GraphQlAbstract;

/**
 * Test track viewed product mutation
 */
class TrackViewedProductTest extends GraphQlAbstract
{
    /**
     * @var DataFixtureStorage
     */
    private $fixtures;

    /**
     * @var CustomerTokenServiceInterface
     */
    private $customerTokenService;

    /**
     * @inheritdoc
     */
    protected function setUp(): void
    {
        $this->fixtures = Bootstrap::getObjectManager()->get(DataFixtureStorageManager::class)->getStorage();
        $this->customerTokenService = Bootstrap::getObjectManager()->get(CustomerTokenServiceInterface::class);
    }

    #[
        DataFixture(ProductFixture::class, as: 'p1'),
        DataFixture(Customer::class, as: 'customer'),
        Config('reports/options/enabled', '1'),
        Config('reports/options/product_view_enabled', '0'),
    ]
    public function testConfigurationReportDisabled(): void
    {
        $this->expectExceptionMessage('Report for product view event is disabled.');

        $this->graphQlMutation(
            $this->getTrackViewedProductMutation($this->fixtures->get('p1')->getSku()),
            [],
            '',
            $this->getCustomerAuthHeaders($this->fixtures->get('customer')->getEmail())
        );
    }

    /**
     * @throws AuthenticationException
     * @throws LocalizedException
     */
    #[
        Config('reports/options/enabled', '1'),
        Config('reports/options/product_view_enabled', '1'),
        DataFixture(Customer::class, as: 'customer'),
    ]
    public function testTrackViewedProductWithoutSku(): void
    {
        $this->expectExceptionMessage(
            'Field "trackViewedProduct" argument "sku" of type "String!" is required but not provided.'
        );

        $this->graphQlMutation(
            <<<MUTATION
               mutation {
                   trackViewedProduct
               }
            MUTATION,
            [],
            '',
            $this->getCustomerAuthHeaders($this->fixtures->get('customer')->getEmail())
        );
    }

    /**
     * @throws AuthenticationException
     * @throws LocalizedException
     */
    #[
        Config('reports/options/enabled', '1'),
        Config('reports/options/product_view_enabled', '1'),
        DataFixture(Customer::class, as: 'customer'),
    ]
    public function testTrackViewedProductNotFoundSku(): void
    {
        $this->expectExceptionMessage('Could not find specified product.');

        $this->graphQlMutation(
            $this->getTrackViewedProductMutation('SKU'),
            [],
            '',
            $this->getCustomerAuthHeaders($this->fixtures->get('customer')->getEmail())
        );
    }

    #[
        DataFixture(ProductFixture::class, as: 'p1'),
        DataFixture(Customer::class, as: 'customer'),
        Config('reports/options/enabled', '1'),
        Config('reports/options/product_view_enabled', '1'),
    ]
    public function testTrackViewedProductLoggedInCustomerSuccess(): void
    {
        $product = $this->fixtures->get('p1');
        $customer = $this->fixtures->get('customer');

        $mutationResponse = $this->graphQlMutation(
            $this->getTrackViewedProductMutation($product->getSku()),
            [],
            '',
            $this->getCustomerAuthHeaders($customer->getEmail())
        );

        $this->assertTrue($mutationResponse['trackViewedProduct']);

        $eventSaved = Bootstrap::getObjectManager()
            ->create(Event::class)
            ->load($product->getId(), 'object_id');

        $this->assertEquals(Event::EVENT_PRODUCT_VIEW, $eventSaved->getData('event_type_id'));

        $savedData = Bootstrap::getObjectManager()->create(Viewed::class)->load($product->getId(), 'product_id');
        $this->assertNotEmpty($savedData->getData(), 'Product index should be saved.');
        $this->assertEquals($customer->getId(), $savedData->getData('customer_id'));
    }

    #[
        DataFixture(ProductFixture::class, as: 'p1'),
        Config('reports/options/enabled', '1'),
        Config('reports/options/product_view_enabled', '1'),
    ]
    public function testTrackViewedProductGuestUserSuccess(): void
    {
        $product = DataFixtureStorageManager::getStorage()->get('p1');

        $mutationResponse = $this->graphQlMutation($this->getTrackViewedProductMutation($product->getSku()));
        $this->assertTrue($mutationResponse['trackViewedProduct']);

        $eventSaved = Bootstrap::getObjectManager()->create(Event::class)->load($product->getId(), 'object_id');
        $this->assertEquals(Event::EVENT_PRODUCT_VIEW, $eventSaved->getData('event_type_id'));

        $savedData = Bootstrap::getObjectManager()->create(Viewed::class)->load($product->getId(), 'product_id');
        $this->assertNotEmpty($savedData->getData(), 'Product index should be saved.');
        $this->assertNotNull($savedData->getData('visitor_id'));
    }

    /**
     * Track viewed product mutation
     *
     * @param string $sku
     * @return string
     */
    private function getTrackViewedProductMutation(string $sku): string
    {
        return <<<MUTATION
           mutation {
              trackViewedProduct(sku: "{$sku}")
           }
        MUTATION;
    }

    /**
     * Retrieve customer auth headers for graphql
     *
     * @param string $email
     * @return string[]
     * @throws AuthenticationException
     */
    private function getCustomerAuthHeaders(string $email): array
    {
        $customerToken = $this->customerTokenService->createCustomerAccessToken($email, 'password');
        return ['Authorization' => 'Bearer ' . $customerToken];
    }
}
