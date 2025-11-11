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

namespace Magento\GraphQl\Multicoupon;

use Exception;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\Exception\AuthenticationException;
use Magento\Integration\Api\CustomerTokenServiceInterface;
use Magento\Quote\Test\Fixture\AddProductToCart as AddProductToCartFixture;
use Magento\Quote\Test\Fixture\CustomerCart as CustomerCartFixture;
use Magento\Quote\Test\Fixture\QuoteIdMask;
use Magento\SalesRule\Test\Fixture\Rule;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\TestCase\GraphQl\ResponseContainsErrorsException;
use Magento\TestFramework\TestCase\GraphQlAbstract;
use Magento\SalesRule\Model\Rule as SalesRule;

class ApplyCouponsToCartReplaceTest extends GraphQlAbstract
{
    /**
     * @var DataFixtureStorageManager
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
        $this->fixtures = DataFixtureStorageManager::getStorage();
        $this->customerTokenService = Bootstrap::getObjectManager()->get(CustomerTokenServiceInterface::class);
    }

    /**
     * @return void
     * @throws Exception
     */
    #[
        DataFixture(ProductFixture::class, ['price' => 4000], as: 'product'),
        DataFixture(CustomerFixture::class, as: 'customer'),
        DataFixture(CustomerCartFixture::class, ['customer_id' => '$customer.id$'], as: 'cart'),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
        DataFixture(QuoteIdMask::class, ['cart_id' => '$cart.id$'], 'quoteIdMask'),
        DataFixture(
            Rule::class,
            [
                'discount_amount' => 20,
                'coupon_type' => SalesRule::COUPON_TYPE_SPECIFIC,
                'coupon_code' => 'coupon%uniqid%',
                'sort_order' => 0,
            ],
            as: 'rule1'
        ),
        DataFixture(
            Rule::class,
            [
                'discount_amount' => 10,
                'coupon_type' => SalesRule::COUPON_TYPE_SPECIFIC,
                'coupon_code' => 'coupon%uniqid%',
                'sort_order' => 1
            ],
            as: 'rule2'
        ),
        Config('sales/multicoupon/maximum_number_of_coupons_per_order', '2')
    ]
    public function testApplyCouponsToCartReplaceType(): void
    {
        $maskedQuoteId = $this->fixtures->get('quoteIdMask')->getMaskedId();
        $customerAuthHeaders = $this->getCustomerAuthHeaders($this->fixtures->get('customer')->getEmail());
        $couponHigh = $this->fixtures->get('rule1')->getCouponCode();
        $couponLow = $this->fixtures->get('rule2')->getCouponCode();

        $this->graphQlMutation(
            $this->getApplyCouponsMutation($maskedQuoteId, [$couponLow]),
            [],
            '',
            $customerAuthHeaders
        );
        $response = $this->graphQlMutation(
            $this->getApplyCouponsMutation($maskedQuoteId, [$couponLow, $couponHigh]),
            [],
            '',
            $customerAuthHeaders
        );

        self::assertEquals($couponHigh, $response['applyCouponsToCart']['cart']['applied_coupons'][0]['code']);
    }

    /**
     * @throws Exception
     */
    #[
        DataFixture(ProductFixture::class, ['price' => 4000], as: 'product'),
        DataFixture(CustomerFixture::class, as: 'customer'),
        DataFixture(CustomerCartFixture::class, ['customer_id' => '$customer.id$'], as: 'cart2'),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart2.id$', 'product_id' => '$product.id$']),
        DataFixture(QuoteIdMask::class, ['cart_id' => '$cart2.id$'], 'quoteIdMask2'),
        DataFixture(
            Rule::class,
            [
                'discount_amount' => 20,
                'coupon_type' => SalesRule::COUPON_TYPE_SPECIFIC,
                'coupon_code' => 'coupon%uniqid%',
                'sort_order' => 0,
            ],
            as: 'rule1'
        ),
        DataFixture(
            Rule::class,
            [
                'discount_amount' => 10,
                'coupon_type' => SalesRule::COUPON_TYPE_SPECIFIC,
                'coupon_code' => 'coupon%uniqid%',
                'sort_order' => 1
            ],
            as: 'rule2'
        ),
        Config('sales/multicoupon/maximum_number_of_coupons_per_order', '2')
    ]
    public function testApplyCouponsToCartLowerPriorityReplaceType(): void
    {
        $maskedQuoteId = $this->fixtures->get('quoteIdMask2')->getMaskedId();
        $customerAuthHeaders = $this->getCustomerAuthHeaders($this->fixtures->get('customer')->getEmail());
        $couponHigh = $this->fixtures->get('rule1')->getCouponCode();
        $couponLow = $this->fixtures->get('rule2')->getCouponCode();

        $this->graphQlMutation(
            $this->getApplyCouponsMutation($maskedQuoteId, [$couponHigh]),
            [],
            '',
            $customerAuthHeaders
        );

        self::expectException(ResponseContainsErrorsException::class);
        self::expectExceptionMessage("The following coupon codes could not be applied: \"$couponLow\".");

        $this->graphQlMutation(
            $this->getApplyCouponsMutation($maskedQuoteId, [$couponHigh, $couponLow]),
            [],
            '',
            $customerAuthHeaders
        );
    }

    /**
     * @throws Exception
     */
    #[
        DataFixture(ProductFixture::class, ['price' => 4000], as: 'product'),
        DataFixture(CustomerFixture::class, as: 'customer'),
        DataFixture(CustomerCartFixture::class, ['customer_id' => '$customer.id$'], as: 'cart'),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
        DataFixture(QuoteIdMask::class, ['cart_id' => '$cart.id$'], 'quoteIdMask'),
        Config('sales/multicoupon/maximum_number_of_coupons_per_order', '2')
    ]
    public function testApplyCouponsToCartReplaceTypeWithInvalidCouponCode(): void
    {
        self::expectException(ResponseContainsErrorsException::class);
        self::expectExceptionMessage('The following coupon codes could not be applied: "ABCDEFGH".');

        $this->graphQlMutation(
            $this->getApplyCouponsMutation($this->fixtures->get('quoteIdMask')->getMaskedId(), ["ABCDEFGH"]),
            [],
            '',
            $this->getCustomerAuthHeaders($this->fixtures->get('customer')->getEmail())
        );
    }

    /**
     * Get apply coupon codes to cart mutation
     *
     * @param string $cartId
     * @param array $couponCodes
     * @return string
     */
    private function getApplyCouponsMutation(string $cartId, array $couponCodes): string
    {
        $couponCodes = implode(', ', array_map(fn($value) => "\"$value\"", $couponCodes));
        return <<<MUTATION
            mutation {
                applyCouponsToCart(
                    input: {
                        cart_id: "{$cartId}",
                        coupon_codes: [{$couponCodes}],
                        type: REPLACE
                    }
                ) {
                    cart {
                        applied_coupons {
                            code
                        }
                    }
                }
            }
        MUTATION;
    }

    /**
     * Returns the header with customer token for GQL Mutation
     *
     * @param string $email
     * @return array
     * @throws AuthenticationException
     */
    private function getCustomerAuthHeaders(string $email): array
    {
        $customerToken = $this->customerTokenService->createCustomerAccessToken($email, 'password');

        return ['Authorization' => 'Bearer ' . $customerToken];
    }
}
