<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
namespace Magento\WebsiteRestriction\Api;

use Magento\Framework\Exception\InputException;
use Magento\Framework\Webapi\Exception as HTTPExceptionCodes;
use Magento\Integration\Api\AdminTokenServiceInterface;
use Magento\Integration\Api\IntegrationServiceInterface;
use Magento\Integration\Model\Integration;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\Helper\Customer as CustomerHelper;
use Magento\TestFramework\TestCase\WebapiAbstract;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorage;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\User\Test\Fixture\User as UserDataFixture;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\AuthenticationException;

/**
 * Test class for Magento\WebsiteRestriction\Plugin\Model\AccountManagement.
 *
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)
 */
class AccountManagementTest extends WebapiAbstract
{
    /**
     * @var CustomerHelper
     */
    private $customerHelper;

    /**
     * @var \Magento\Framework\Reflection\DataObjectProcessor
     */
    private $dataObjectProcessor;

    /**
     * @var AdminTokenServiceInterface
     */
    private $adminToken;

    /**
     * @var DataFixtureStorage
     */
    private $fixtures;

    /**
     * @var IntegrationServiceInterface
     */
    private $integrationService;

    /**
     * @var Integration
     */
    private $integration;

    /**
     * Execute per test initialization.
     */
    protected function setUp(): void
    {
        $this->customerHelper = new CustomerHelper($this->name());

        $this->dataObjectProcessor = Bootstrap::getObjectManager()->create(
            \Magento\Framework\Reflection\DataObjectProcessor::class
        );

        $this->adminToken = Bootstrap::getObjectManager()->get(AdminTokenServiceInterface::class);

        $this->fixtures = DataFixtureStorageManager::getStorage();

        $this->integrationService = Bootstrap::getObjectManager()->get(IntegrationServiceInterface::class);
    }

    /**
     * Test successful customer registration with Integration access token via API with website restriction enabled.
     *
     * @magentoApiDataFixture Magento/WebsiteRestriction/_files/config_enable_restriction.php
     */
    public function testCreateCustomerWithRestrictionsWithIntegrationToken(): void
    {
        $integration = $this->getOauthIntegration();

        $serviceInfo = $this->getServiceInfo();
        unset($serviceInfo['rest']['token']);
        unset($serviceInfo['soap']['token']);

        $customerDataArray = $this->dataObjectProcessor->buildOutputDataArray(
            $this->customerHelper->createSampleCustomerDataObject(),
            \Magento\Customer\Api\Data\CustomerInterface::class
        );

        $requestData = ['customer' => $customerDataArray, 'password' => CustomerHelper::PASSWORD];
        $result = $this->_webApiCall($serviceInfo, $requestData, null, null, $integration);
        $this->assertEquals($result['email'], $customerDataArray['email']);
    }

    /**
     * Test that we can not register customer via API when it is restricted.
     *
     * @magentoApiDataFixture Magento/WebsiteRestriction/_files/config_enable_restriction.php
     */
    public function testCreateCustomerWithRestrictions()
    {
        $serviceInfo = $this->getServiceInfo();

        $customerDataArray = $this->dataObjectProcessor->buildOutputDataArray(
            $this->customerHelper->createSampleCustomerDataObject(),
            \Magento\Customer\Api\Data\CustomerInterface::class
        );

        $requestData = ['customer' => $customerDataArray, 'password' => CustomerHelper::PASSWORD];

        try {
            $this->_webApiCall($serviceInfo, $requestData);
            $this->fail('Expected exception did not occur.');
        } catch (\Exception $e) {
            if (TESTS_WEB_API_ADAPTER == self::ADAPTER_SOAP) {
                $expectedException = new InputException();
                $expectedException->addError(__('Can not register new customer due to restrictions are enabled.'));

                $this->assertInstanceOf('SoapFault', $e);

                $this->checkSoapFault(
                    $e,
                    $expectedException->getRawMessage(),
                    'env:Sender',
                    $expectedException->getParameters() // expected error parameters
                );
            } else {
                $this->assertEquals(HTTPExceptionCodes::HTTP_BAD_REQUEST, $e->getCode());

                $exceptionData = $this->processRestExceptionResult($e);
                $expectedExceptionData = [
                    'message' => 'Can not register new customer due to restrictions are enabled.',
                ];

                $this->assertEquals($expectedExceptionData, $exceptionData);
            }
        }
    }

    /**
     * Test that Admin can register customer via API with website restriction enabled.
     *
     * @magentoApiDataFixture Magento/WebsiteRestriction/_files/config_enable_restriction.php
     */
    #[
        DataFixture(UserDataFixture::class, ['role_id' => 1], 'user')
    ]
    public function testCreateCustomerWithRestrictionsWithAdminToken(): void
    {
        $user = $this->fixtures->get('user');
        $username = $user->getUserName();
        $accessToken = $this->getAccessToken($username);
        $serviceInfo = $this->getServiceInfo($accessToken);

        $customerDataArray = $this->dataObjectProcessor->buildOutputDataArray(
            $this->customerHelper->createSampleCustomerDataObject(),
            \Magento\Customer\Api\Data\CustomerInterface::class
        );

        $requestData = ['customer' => $customerDataArray, 'password' => CustomerHelper::PASSWORD];
        $result = $this->_webApiCall($serviceInfo, $requestData);
        $this->assertEquals($result['email'], $customerDataArray['email']);
    }

    /**
     * @param string $username
     * @param string $password
     * @return string
     * @throws AuthenticationException
     * @throws InputException
     * @throws LocalizedException
     */
    private function getAccessToken(string $username, string $password = 'password1'): string
    {
        return $this->adminToken->createAdminAccessToken($username, $password);
    }

    /**
     * @param string $accessToken
     * @return array
     */
    private function getServiceInfo(string $accessToken = 'empty_token'): array
    {
        return [
            'rest' => [
                'token' => $accessToken,
                'resourcePath' => \Magento\Customer\Api\AccountManagementTest::RESOURCE_PATH,
                'httpMethod' => \Magento\Framework\Webapi\Rest\Request::HTTP_METHOD_POST
            ],
            'soap' => [
                'token' => $accessToken,
                'service' => \Magento\Customer\Api\AccountManagementTest::SERVICE_NAME,
                'serviceVersion' => \Magento\Customer\Api\AccountManagementTest::SERVICE_VERSION,
                'operation' => \Magento\Customer\Api\AccountManagementTest::SERVICE_NAME . 'CreateAccount'
            ],
        ];
    }

    /**
     *
     * @return Integration
     * @throws \Magento\Framework\Exception\IntegrationException
     */
    private function getOauthIntegration(): Integration
    {
        if (!isset($this->integration)) {
            $params = [
                'all_resources' => true,
                'status' => Integration::STATUS_ACTIVE,
                'name' => 'Integration' . microtime()
            ];

            $this->integration = $this->integrationService->create($params);
        }

        return $this->integration;
    }
}
