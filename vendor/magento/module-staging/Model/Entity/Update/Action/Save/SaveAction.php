<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
namespace Magento\Staging\Model\Entity\Update\Action\Save;

use Magento\Framework\EntityManager\TypeResolver;
use Magento\Framework\Exception\LocalizedException;
use Magento\Staging\Api\Data\UpdateInterface;
use Magento\Staging\Controller\Adminhtml\Entity\Update\Service as UpdateService;
use Magento\Staging\Model\Entity\HydratorInterface;
use Magento\Staging\Model\EntityStaging;
use Magento\Staging\Model\Entity\Update\Action\ActionInterface;
use Magento\Staging\Model\UpdateFactory;
use Magento\Staging\Model\VersionManager;
use Magento\Staging\Api\UpdateRepositoryInterface;
use Magento\Framework\EntityManager\MetadataPool;
use Magento\Staging\Model\Update\UpdateValidator;

/**
 * Class SaveAction creates new Update or edits existing Update by data from request
 *
 * Update is scheduled change of a Magento store entities.
 *
 * @see https://developer.adobe.com/commerce/php/module-reference/module-staging/
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)
 */
class SaveAction implements ActionInterface
{
    /**
     * @var UpdateService
     * @deprecated 100.1.0 Since functionality if this service was implemented in SaveAction class
     * @see nothing
     */
    private $updateService;

    /**
     * @var VersionManager
     */
    private $versionManager;

    /**
     * @var HydratorInterface
     */
    private $entityHydrator;

    /**
     * @var EntityStaging
     */
    private $entityStaging;

    /**
     * @var UpdateRepositoryInterface
     */
    private $updateRepository;

    /**
     * @var \Magento\Framework\EntityManager\MetadataPool
     */
    private $metadataPool;

    /**
     * @var UpdateFactory
     */
    private $updateFactory;

    /**
     * @var UpdateValidator
     */
    private $validator;

    /**
     * @var TypeResolver
     */
    private $typeResolver;

    /**
     * @param UpdateService $updateService
     * @param VersionManager $versionManager
     * @param HydratorInterface $entityHydrator
     * @param EntityStaging $entityStaging
     * @param UpdateRepositoryInterface|null $updateRepository
     * @param MetadataPool|null $metadataPool
     * @param UpdateFactory|null $updateFactory
     * @param UpdateValidator|null $validator
     * @param TypeResolver|null $typeResolver
     */
    public function __construct(
        UpdateService $updateService,
        VersionManager $versionManager,
        HydratorInterface $entityHydrator,
        EntityStaging $entityStaging,
        ?UpdateRepositoryInterface $updateRepository = null,
        ?MetadataPool $metadataPool = null,
        ?UpdateFactory $updateFactory = null,
        ?UpdateValidator $validator = null,
        ?TypeResolver $typeResolver = null
    ) {
        $this->updateService = $updateService;
        $this->versionManager = $versionManager;
        $this->entityHydrator = $entityHydrator;
        $this->entityStaging = $entityStaging;
        $this->updateRepository = $updateRepository ?:
            \Magento\Framework\App\ObjectManager::getInstance()->get(UpdateRepositoryInterface::class);
        $this->metadataPool = $metadataPool ?:
            \Magento\Framework\App\ObjectManager::getInstance()->get(MetadataPool::class);
        $this->updateFactory = $updateFactory ?:
            \Magento\Framework\App\ObjectManager::getInstance()->get(UpdateFactory::class);
        $this->validator = $validator ?:
            \Magento\Framework\App\ObjectManager::getInstance()->get(UpdateValidator::class);
        $this->typeResolver = $typeResolver ?:
            \Magento\Framework\App\ObjectManager::getInstance()->get(TypeResolver::class);
    }

    /**
     * @inheritdoc
     *
     * @param array $params
     *
     * @return bool
     * @throws LocalizedException
     */
    public function execute(array $params)
    {
        $this->validator->validateParams($params);

        $stagingData = $params['stagingData'];
        $entityData = $params['entityData'];

        if (!isset($stagingData['update_id']) || empty($stagingData['update_id'])) {
            $update = $this->createUpdate($stagingData);
            $this->versionManager->setCurrentVersionId($update->getId());
            $entity = $this->entityHydrator->hydrate($entityData);
            $entityType = $this->typeResolver->resolve($entity);
            $hydrator = $this->metadataPool->getHydrator($entityType);
            $entityData = $hydrator->extract($entity);
            $arguments = [];
            if (!empty($entityData['created_in'])) {
                $arguments['copy_origin_in'] = $entityData['created_in'];
            }
            $this->entityStaging->schedule($entity, $update->getId(), $arguments);
        } else {
            $update = $this->updateRepository->get($stagingData['update_id']);
            $this->versionManager->setCurrentVersionId($update->getId());

            $update = $this->editUpdate($stagingData);

            $entity = $this->entityHydrator->hydrate($entityData);
            $this->entityStaging->schedule($entity, $update->getId(), [
                'origin_in' => $stagingData['update_id'],
            ]);
        }

        return true;
    }

    /**
     * Validate input parameters
     *
     * @param array $params
     * @return void
     * @deprecated 100.1.7 Since functionality was moved
     * @see \Magento\Staging\Model\Update\Validator
     */
    protected function validateParams(array $params)
    {
        $this->validator->validateParams($params);
    }

    /**
     * Create new update with data from request
     *
     * @param array $stagingData
     * @return \Magento\Staging\Model\Update
     */
    private function createUpdate(array $stagingData)
    {
        /** @var \Magento\Staging\Model\Update $update */
        $update = $this->updateFactory->create();
        $hydrator = $this->metadataPool->getHydrator(UpdateInterface::class);
        $hydrator->hydrate($update, $stagingData);

        $update->setIsCampaign(false);

        $this->updateRepository->save($update);

        return $update;
    }

    /**
     * Edit existing update with data from request
     *
     * Before editing update executes checks:
     *   - If update start time value was changed, then decline editing.
     *   - If update already started, then decline editing.
     *
     * @param array $stagingData
     * @return UpdateInterface
     * @throws LocalizedException if incorrect changes of datetime attribute was detected
     */
    private function editUpdate(array $stagingData)
    {
        $update = $this->updateRepository->get($stagingData['update_id']);
        // Preserves original dates if the new dates are equal to the original ones not taking seconds into account.
        $stagingData['start_time'] = $this->hasDateChanged($update->getStartTime(), $stagingData['start_time'])
            ? $stagingData['start_time']
            : $update->getStartTime();
        if (!empty($stagingData['end_time'])) {
            $stagingData['end_time'] = $this->hasDateChanged($update->getEndTime(), $stagingData['end_time'])
                ? $stagingData['end_time']
                : $update->getEndTime();
        }
        $dataStart = strtotime($stagingData['start_time']);
        $updateStart = $update->getStartTime() ? strtotime($update->getStartTime()) : 0;

        $this->validator->validateUpdateStarted($update, $stagingData);
        if ($dataStart != $updateStart) {
            unset($stagingData['update_id']);
            return $this->createUpdate($stagingData);
        }
        $hydrator = $this->metadataPool->getHydrator(UpdateInterface::class);
        $hydrator->hydrate($update, $stagingData);
        $this->updateRepository->save($update);

        return $update;
    }

    /**
     * Check if date has changed
     *
     * Compares two dates not taking seconds into account.
     *
     * @param string|null $oldDate
     * @param string|null $newDate
     * @return bool
     */
    private function hasDateChanged(?string $oldDate, ?string $newDate): bool
    {
        if (empty($oldDate) || empty($newDate)) {
            return true;
        }
        $oldDate = strtotime($oldDate);
        $newDate = strtotime($newDate);
        $oldDate -= $oldDate % 60;
        $newDate -= $newDate % 60;
        return $oldDate !== $newDate;
    }
}
