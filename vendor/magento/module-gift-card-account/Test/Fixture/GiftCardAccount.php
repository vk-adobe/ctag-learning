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

namespace Magento\GiftCardAccount\Test\Fixture;

use Magento\Framework\DataObject;
use Magento\Framework\Exception\LocalizedException;
use Magento\GiftCardAccount\Model\Giftcardaccount as GiftCardAccountModel;
use Magento\GiftCardAccount\Model\GiftcardaccountFactory as GiftCardAccountFactory;
use Magento\GiftCardAccount\Model\ResourceModel\Giftcardaccount as GiftCardAccountResource;
use Magento\TestFramework\Fixture\Api\DataMerger;
use Magento\TestFramework\Fixture\RevertibleDataFixtureInterface;

/**
 * Data fixture for creating a gift card account
 */
class GiftCardAccount implements RevertibleDataFixtureInterface
{
    private const DEFAULT_DATA = [
        'code' => null,
        'status' => GiftCardAccountModel::STATUS_ENABLED,
        'state' => GiftCardAccountModel::STATE_AVAILABLE,
        'balance' => 10,
        'is_redeemable' => GiftCardAccountModel::REDEEMABLE,
        'date_expires' => null, // Defaults to one week from now if not set
        'website_id' => 1,
    ];

    /**
     * GiftCardAccount constructor
     *
     * @param GiftCardAccountFactory $giftCardAccountFactory
     * @param GiftCardAccountResource $giftCardAccountResource
     * @param DataMerger $dataMerger
     */
    public function __construct(
        private readonly GiftCardAccountFactory $giftCardAccountFactory,
        private readonly GiftCardAccountResource $giftCardAccountResource,
        private readonly DataMerger $dataMerger
    ) {
    }

    /**
     * Apply the fixture
     *
     * @param array $data
     *  <pre>
     *     $data = [
     *       'code' => (string) code.
     *       'balance' => (float) balance.
     *     ]
     *  </pre>
     * @return DataObject|null
     * @throws LocalizedException
     */
    public function apply(array $data = []): ?DataObject
    {
        $data = $this->dataMerger->merge(self::DEFAULT_DATA, $data);

        if (empty($data['date_expires'])) {
            $data['date_expires'] = date('Y-m-d', strtotime('+1 week'));
        }

        if (empty($data['code'])) {
            $data['code'] = str_replace('%uniqid%', uniqid(), 'GC-ABCDE-12345-%uniqid%');
        }

        $giftCardAccount = $this->giftCardAccountFactory->create();

        $giftCardAccount->setCode($data['code'])
            ->setStatus($data['status'])
            ->setState($data['state'])
            ->setWebsiteId($data['website_id'])
            ->setIsRedeemable($data['is_redeemable'])
            ->setBalance($data['balance'])
            ->setDateExpires($data['date_expires']);

        $this->giftCardAccountResource->save($giftCardAccount);

        return $giftCardAccount;
    }

    /**
     * @inheritdoc
     */
    public function revert(DataObject $data): void
    {
        $model = $this->giftCardAccountFactory->create();
        $this->giftCardAccountResource->load($model, $data->getId());

        if ($model->getId()) {
            $this->giftCardAccountResource->delete($model);
        }
    }
}
