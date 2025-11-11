<?php
/************************************************************************
 *
 *  ADOBE CONFIDENTIAL
 *  ___________________
 *
 *  Copyright 2024 Adobe
 *  All Rights Reserved.
 *
 *  NOTICE: All information contained herein is, and remains
 *  the property of Adobe and its suppliers, if any. The intellectual
 *  and technical concepts contained herein are proprietary to Adobe
 *  and its suppliers and are protected by all applicable intellectual
 *  property laws, including trade secret and copyright laws.
 *  Dissemination of this information or reproduction of this material
 *  is strictly forbidden unless prior written permission is obtained
 *  from Adobe.
 *  ************************************************************************
 */
declare(strict_types=1);

namespace Magento\CustomerCustomAttributes\Controller;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Message\MessageInterface;
use Magento\Framework\Url\EncoderInterface;
use Magento\Invitation\Model\Invitation;
use Magento\Invitation\Model\InvitationFactory;
use Magento\Invitation\Model\ResourceModel\Invitation as InvitationResource;
use Magento\TestFramework\TestCase\AbstractController;

class InvitationCustomerCreateGetTest extends AbstractController
{
    /**
     * @var InvitationFactory
     */
    private $invitationFactory;

    /**
     * @var InvitationResource
     */
    private $invitationResource;

    /**
     * @var EncoderInterface
     */
    private $urlEncoder;

    public function setUp(): void
    {
        parent::setUp();
        $this->invitationResource = $this->_objectManager->get(InvitationResource::class);
        $this->invitationFactory = $this->_objectManager->get(InvitationFactory::class);
        $this->urlEncoder = $this->_objectManager->get(EncoderInterface::class);
    }

    /**
     * Checks if the customer custom attributes is injected into the registration by invitation form
     *
     * @magentoDataFixture Magento/Customer/_files/customer_confirmation_config_disable.php
     * @magentoDataFixture Magento/CustomerCustomAttributes/_files/customer_custom_file_attribute.php
     * @magentoDataFixture Magento/Invitation/_files/unaccepted_invitation.php
     */
    public function testGetRequest(): void
    {
        $this->checkSuccessfulGetResponse();
    }

    /**
     * @return void
     * @throws LocalizedException
     */
    private function checkSuccessfulGetResponse(): void
    {
        $createUrl = sprintf(
            'invitation/customer_account/create/invitation/%s',
            $this->urlEncoder->encode($this->getInvitation()->getInvitationCode())
        );
        $this->dispatch($createUrl);
        $content = $this->getResponse()->getBody();

        self::assertStringContainsString(
            '<div class="field  field-test_file_attribute">
    <label class="label" for="test_file_attribute"><span>test_file_attribute</span></label>
    <div class="control" data-bind="scope:\'test_file_attribute\'">
        <!-- ko template: getTemplate() --><!-- /ko -->
    </div>
</div>',
            $content
        );

        self::assertEmpty($this->getSessionMessages(MessageInterface::TYPE_ERROR));
    }

    /**
     * Returns invitation.
     *
     * @return Invitation
     */
    private function getInvitation(): Invitation
    {
        $invitation =  $this->invitationFactory->create();
        $this->invitationResource->load($invitation, 'unaccepted_invitation@example.com', 'email');

        return $invitation;
    }
}
