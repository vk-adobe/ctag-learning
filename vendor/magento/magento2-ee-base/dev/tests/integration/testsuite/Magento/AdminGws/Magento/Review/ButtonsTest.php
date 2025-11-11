<?php
/************************************************************************
 *
 * ADOBE CONFIDENTIAL
 * ___________________
 *
 * Copyright 2024 Adobe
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

namespace Magento\AdminGws\Magento\Review;

use Magento\Backend\Model\Auth;
use Magento\Framework\ObjectManagerInterface;
use Magento\Framework\View\LayoutInterface;
use Magento\Rma\Block\Adminhtml\Order\View\Buttons as Subject;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

class ButtonsTest extends TestCase
{
    /**
     * @var ObjectManagerInterface
     */
    protected $_objectManager;

    /**
     * @var Auth
     */
    protected $_auth;

    /**
     * @inheritdoc
     */
    protected function setUp(): void
    {
        $this->_objectManager = Bootstrap::getObjectManager();

        $this->_auth = $this->_objectManager->get(Auth::class);
        $credentials = $this->_getAdminCredentials();
        $this->_auth->login($credentials['user'], $credentials['password']);

        parent::setUp();
    }

    /**
     * @inheritdoc
     */
    protected function tearDown(): void
    {
        $this->_auth->logout();

        parent::tearDown();
    }

    /**
     * @magentoAppArea adminhtml
     * @magentoDataFixture Magento/AdminGws/_files/role_websites_login.php
     */
    public function testAddButtonsCreateReturnsButtonShouldBeAbsent()
    {
        $layout = $this->_objectManager->get(LayoutInterface::class);
        $buttons = $layout->createBlock(Subject::class);
        $buttons->addButtons();

        $this->assertStringNotContainsString('Create Returns', $buttons->toHtml());
    }

    protected function _getAdminCredentials()
    {
        return [
            'user' => 'admingws_user',
            'password' => 'admingws_password1'
        ];
    }
}
