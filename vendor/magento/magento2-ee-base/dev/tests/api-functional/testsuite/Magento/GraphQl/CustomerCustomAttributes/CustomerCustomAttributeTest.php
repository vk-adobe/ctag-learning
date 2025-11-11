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
 * is strictly forbidden unless prior written permission is obtained
 * from Adobe.
 */
declare(strict_types=1);

namespace Magento\GraphQl\CustomerCustomAttributes;

use Exception;
use Magento\Customer\Api\CustomerMetadataInterface;
use Magento\Customer\Test\Fixture\Customer;
use Magento\Customer\Test\Fixture\CustomerAttribute;
use Magento\Eav\Api\AttributeRepositoryInterface;
use Magento\Framework\Exception\AuthenticationException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Integration\Api\CustomerTokenServiceInterface;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorage;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\TestCase\GraphQl\ResponseContainsErrorsException;
use Magento\TestFramework\TestCase\GraphQlAbstract;

class CustomerCustomAttributeTest extends GraphQlAbstract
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
     * @var AttributeRepositoryInterface
     */
    private $attributeRepository;

    /**
     * Initialize fixture namespaces.
     *
     * @return void
     * @throws LocalizedException
     */
    protected function setUp(): void
    {
        $this->customerTokenService = Bootstrap::getObjectManager()->get(CustomerTokenServiceInterface::class);
        $this->fixtures = Bootstrap::getObjectManager()->get(DataFixtureStorageManager::class)->getStorage();
        $this->attributeRepository = Bootstrap::getObjectManager()->get(AttributeRepositoryInterface::class);
    }

    /**
     * @return void
     * @throws Exception
     */
    #[
        DataFixture(
            CustomerAttribute::class,
            [
                'entity_type_id' => CustomerMetadataInterface::ATTRIBUTE_SET_ID_CUSTOMER,
                'attribute_code' => 'shoe_size',
                'attribute_set_id' => CustomerMetadataInterface::ATTRIBUTE_SET_ID_CUSTOMER,
                'attribute_group_id' => 1,
                'sort_order' => 2
            ],
            'varchar_customer_attribute'
        ),
        DataFixture(
            Customer::class,
            [
                'custom_attributes' => [
                    [
                        'attribute_code' => 'shoe_size',
                        'value' => '9'
                    ]
                ],
            ],
            'customer'
        ),
    ]
    public function testCustomerCustomAttributeBeforeAndAfterAttributeDelete(): void
    {
        $attribute = $this->fixtures->get('varchar_customer_attribute');
        $customerEmail = $this->fixtures->get('customer')->getEmail();

        self::assertEquals(
            [
                'customer' => [
                    'custom_attributes' => [
                        [
                            'code' => 'shoe_size',
                            'value' => '9'
                        ]
                    ]
                ]
            ],
            $this->graphQlQuery(
                $this->getCustomerQuery($attribute->getAttributeCode()),
                [],
                '',
                $this->getCustomerAuthHeaders($customerEmail)
            )
        );

        $this->attributeRepository->deleteById((int)$attribute->getAttributeId());

        self::expectException(ResponseContainsErrorsException::class);
        self::expectExceptionMessage(
            'The attribute with a "shoe_size" attributeCode doesn\'t exist. Verify the attribute and try again.'
        );
        $this->graphQlQuery(
            $this->getCustomerQuery($attribute->getAttributeCode()),
            [],
            '',
            $this->getCustomerAuthHeaders($customerEmail)
        );
    }

    /**
     * Get customer auth headers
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

    /**
     * Get customer query with custom_attributes data
     *
     * @param string $attributeCode
     * @return string
     */
    private function getCustomerQuery(string $attributeCode): string
    {
        return <<<QUERY
            query Customer {
                customer {
                    custom_attributes(attributeCodes: ["{$attributeCode}"]) {
                        code
                        ... on AttributeValue {
                            code
                            value
                        }
                        ... on AttributeSelectedOptions {
                            code
                        }
                    }
                }
            }
        QUERY;
    }
}
