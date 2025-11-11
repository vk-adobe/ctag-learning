<?php
/************************************************************************
 *
 * ADOBE CONFIDENTIAL
 * ___________________
 *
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
 * ************************************************************************
 */
declare(strict_types=1);

namespace Magento\Invitation\Controller\Index;

use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\App\Action\Context as ActionContext;
use Magento\Framework\Data\Form\FormKey\Validator as FormKeyValidator;
use Magento\Framework\Escaper;
use Magento\Framework\Exception\AlreadyExistsException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Validator\ValidatorChain;
use Magento\Framework\Validator\EmailAddress;
use Magento\Invitation\Model\Config as InvitationConfig;
use Magento\Invitation\Model\Invitation;
use Magento\Invitation\Model\InvitationFactory;
use Magento\Invitation\Model\Invitation\Message\Validator;

/**
 * Controller for sending customer invitations.
 * @SuppressWarnings(PHPMD.AllPurposeAction)
 */
class Send extends \Magento\Invitation\Controller\Index
{
    /**
     * @var FormKeyValidator
     */
    private FormKeyValidator $formKeyValidator;

    /**
     * @var Escaper
     */
    private Escaper $escaper;

    /**
     * @var Validator
     */
    private Validator $validator;

    /**
     * @param ActionContext $context
     * @param CustomerSession $session
     * @param InvitationConfig $config
     * @param InvitationFactory $invitationFactory
     * @param FormKeyValidator|null $formKeyValidator
     * @param Escaper|null $escaper
     * @param Validator|null $validator
     */
    public function __construct(
        ActionContext $context,
        CustomerSession $session,
        InvitationConfig $config,
        InvitationFactory $invitationFactory,
        ?FormKeyValidator $formKeyValidator = null,
        ?Escaper $escaper = null,
        ?Validator $validator = null
    ) {
        parent::__construct($context, $session, $config, $invitationFactory);

        $this->formKeyValidator = $formKeyValidator ?: $this->_objectManager->get(FormKeyValidator::class);
        $this->escaper = $escaper ?: $this->_objectManager->get(Escaper::class);
        $this->validator = $validator ?? $this->_objectManager->get(Validator::class);
    }

    /**
     * Send invitations from frontend.
     *
     * @return void
     * @SuppressWarnings(PHPMD.CyclomaticComplexity)
     * @SuppressWarnings(PHPMD.NPathComplexity)
     */
    public function execute()
    {
        $validFormKey = $this->formKeyValidator->validate($this->getRequest());
        $data = $this->getRequest()->getPostValue();
        if ($data) {
            if (!$validFormKey) {
                $this->messageManager->addError(__('Invalid Form Key. Please refresh the page.'));
            } else {
                $customer = $this->_session->getCustomer();
                $message = $data['message'] ?? '';
                if (!$this->_config->isInvitationMessageAllowed()) {
                    $message = '';
                }
                if ($message && $this->validator->isValid($message)) {
                    $this->messageManager->addError(__($this->validator::ERROR_MESSAGE));
                    $this->_redirect('*/*/');
                    return;
                }
                $invPerSend = $this->_config->getMaxInvitationsPerSend();
                $attempts = 0;
                $customerExists = 0;
                foreach ($data['email'] as $email) {
                    $attempts++;
                    if (!ValidatorChain::is($email, EmailAddress::class)) {
                        continue;
                    }
                    if ($attempts > $invPerSend) {
                        continue;
                    }
                    try {
                        /** @var Invitation $invitation */
                        $invitation = $this->invitationFactory->create();
                        $invitation->setData(
                            ['email' => $email, 'customer' => $customer, 'message' => $message]
                        )->save();
                        if ($invitation->sendInvitationEmail()) {
                            $this->messageManager->addSuccess(
                                __('You sent the invitation for %1.', $this->escaper->escapeHtml($email))
                            );
                        } else {
                            // not \Magento\Framework\Exception\LocalizedException intentionally
                            // phpcs:ignore Magento2.Exceptions.DirectThrow
                            throw new \Exception('');
                        }
                    } catch (AlreadyExistsException $e) {
                        $customerExists++;
                    } catch (LocalizedException $e) {
                        $this->messageManager->addError($e->getMessage());
                        // phpcs:disable Magento2.Exceptions.ThrowCatch
                    } catch (\Exception $e) {
                        $this->messageManager->addError(
                            __(
                                'Something went wrong while sending an email to %1.',
                                $this->escaper->escapeHtml($email)
                            )
                        );
                    }
                }
                if ($customerExists) {
                    $this->messageManager->addNotice(
                        __('We did not send %1 invitation(s) addressed to current customers.', $customerExists)
                    );
                }
            }
            $this->_redirect('*/*/');

            return;
        }

        $this->_view->loadLayout();
        $this->_view->loadLayoutUpdates();
        $this->_view->getPage()->getConfig()->getTitle()->set(__('Send Invitations'));
        $this->_view->renderLayout();
    }
}
