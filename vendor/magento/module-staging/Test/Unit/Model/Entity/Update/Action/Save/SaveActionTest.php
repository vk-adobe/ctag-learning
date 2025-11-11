<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magento\Staging\Test\Unit\Model\Entity\Update\Action\Save;

use Magento\Framework\EntityManager\MetadataPool;
use Magento\Framework\EntityManager\TypeResolver;
use Magento\Staging\Api\Data\UpdateInterface;
use Magento\Staging\Api\UpdateRepositoryInterface;
use Magento\Staging\Controller\Adminhtml\Entity\Update\Service;
use Magento\Staging\Model\Entity\HydratorInterface;
use Magento\Staging\Model\Entity\Update\Action\Save\SaveAction;
use Magento\Staging\Model\EntityStaging;
use Magento\Staging\Model\Update;
use Magento\Staging\Model\Update\UpdateValidator;
use Magento\Staging\Model\UpdateFactory;
use Magento\Staging\Model\VersionManager;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Class for testing action save entity
 *
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)
 */
class SaveActionTest extends TestCase
{
    /**
     * @var VersionManager|MockObject
     */
    private $versionManager;

    /**
     * @var HydratorInterface|MockObject
     */
    private $entityHydrator;

    /**
     * @var EntityStaging|MockObject
     */
    private $entityStaging;

    /**
     * @var Service|MockObject
     */
    private $updateService;

    /**
     * @var UpdateRepositoryInterface|MockObject
     */
    private $updateRepository;

    /**
     * @var MetadataPool|MockObject
     */
    private $metadataPool;

    /**
     * @var UpdateFactory|MockObject
     */
    private $updateFactory;

    /**
     * @var SaveAction
     */
    private $saveAction;

    /** @var  UpdateValidator|MockObject  */
    private $updateValidator;

    /**
     * @var TypeResolver|MockObject
     */
    private $typeResolver;

    protected function setUp(): void
    {
        $this->updateService = $this->createMock(Service::class);
        $this->versionManager = $this->createMock(VersionManager::class);
        $this->entityHydrator = $this->createMock(HydratorInterface::class);
        $this->entityStaging = $this->createMock(EntityStaging::class);
        $this->updateRepository = $this->createMock(UpdateRepositoryInterface::class);
        $this->metadataPool = $this->createMock(MetadataPool::class);
        $this->updateValidator = $this->createMock(UpdateValidator::class);
        $this->updateFactory = $this->getMockBuilder(UpdateFactory::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['create'])
            ->getMock();
        $this->typeResolver = $this->createMock(TypeResolver::class);

        $this->saveAction = new SaveAction(
            $this->updateService,
            $this->versionManager,
            $this->entityHydrator,
            $this->entityStaging,
            $this->updateRepository,
            $this->metadataPool,
            $this->updateFactory,
            $this->updateValidator,
            $this->typeResolver
        );
    }

    /**
     * Checks the creation of new update
     *
     * @dataProvider createUpdateDataProvider
     * @param string|null $updateId
     */
    public function testExecuteCreateUpdate(?string $updateId)
    {
        $newUpdateId = 32;
        $originId = 1715610743;
        $params = [
            'stagingData' => isset($updateId) ? ['update_id' => $updateId] : [],
            'entityData' => [],
        ];

        $updateMock = $this->getMockBuilder(Update::class)
            ->disableOriginalConstructor()
            ->getMock();
        $updateMock->expects($this->exactly(2))
            ->method('getId')
            ->willReturn($newUpdateId);
        $updateMock->expects($this->once())
            ->method('setIsCampaign')
            ->with(false)
            ->willReturnSelf();

        $this->updateFactory->expects($this->once())
            ->method('create')
            ->willReturn($updateMock);

        $hydratorMock = $this->getMockBuilder(\Magento\Framework\EntityManager\HydratorInterface::class)
            ->getMockForAbstractClass();
        $entityHydrator = $this->getMockForAbstractClass(\Magento\Framework\EntityManager\HydratorInterface::class);
        $hydratorMock->expects($this->once())
            ->method('hydrate')
            ->with($updateMock, $params['stagingData'])
            ->willReturnSelf();

        $this->typeResolver->method('resolve')
            ->willReturn(\stdClass::class);
        $this->metadataPool->expects($this->exactly(2))
            ->method('getHydrator')
            ->willReturnCallback(fn ($entityType) => match ($entityType) {
                UpdateInterface::class => $hydratorMock,
                \stdClass::class => $entityHydrator
            });

        $this->versionManager->expects($this->once())
            ->method('setCurrentVersionId')
            ->with($newUpdateId);

        $this->updateRepository->expects($this->once())
            ->method('save')
            ->willReturnSelf();

        $entity = new \stdClass();
        $this->entityHydrator->expects($this->once())
            ->method('hydrate')
            ->with($params['entityData'])
            ->willReturn($entity);
        $entityHydrator->expects($this->once())
            ->method('extract')
            ->with($entity)
            ->willReturn(['created_in' => $originId]);
        $this->entityStaging->expects($this->once())
            ->method('schedule')
            ->with($entity, $newUpdateId, ['copy_origin_in' => $originId]);

        $this->assertTrue($this->saveAction->execute($params));
    }

    /**
     * Data required to test new update creation
     *
     * @return array
     */
    public static function createUpdateDataProvider()
    {
        return [
            ['updateId' => null],
            ['updateId' => ''],
        ];
    }

    /**
     * Checks the editing of existed update for case when no 'EndTime' parameter was changed
     */
    public function testExecuteEditUpdateWithNoEndTimeChanged()
    {
        $updateId = 1;

        $startDateTime = new \DateTime();
        $startDateTime->add(new \DateInterval('P1D'));

        $endDateTime = new \DateTime();
        $endDateTime->add(new \DateInterval('P2D'));
        $currentEndDateTime = $endDateTime->format('Y-m-d H:i:s');

        $stagingData = [
            'update_id' => 1,
            'start_time' => 1,
            'end_time' => $currentEndDateTime,
        ];

        $params = [
            'stagingData' => $stagingData,
            'entityData' => [],
        ];

        $updateMock = $this->getMockBuilder(Update::class)
            ->disableOriginalConstructor()
            ->getMock();

        $updateMock->expects($this->any())
            ->method('getId')
            ->willReturn($updateId);

        $this->updateRepository->expects($this->atLeastOnce())
            ->method('get')
            ->with($updateId)
            ->willReturn($updateMock);

        $hydratorMock = $this->getMockBuilder(\Magento\Framework\EntityManager\HydratorInterface::class)
            ->getMockForAbstractClass();
        $hydratorMock->expects($this->once())
            ->method('hydrate')
            ->with($updateMock, $params['stagingData'])
            ->willReturnSelf();

        $this->metadataPool->expects($this->once())
            ->method('getHydrator')
            ->with(UpdateInterface::class)
            ->willReturn($hydratorMock);

        $this->versionManager->expects($this->once())
            ->method('setCurrentVersionId')
            ->with($updateId);
        $this->updateRepository->expects($this->once())
            ->method('save')
            ->willReturnSelf();

        $this->assertTrue($this->saveAction->execute($params));
    }

    /**
     * Checks the editing of existed update for case when 'EndTime' parameter was changed
     */
    public function testExecuteEditUpdateWithEndTimeChanged()
    {
        $updateId = 1;

        $startDateTime = new \DateTime();
        $startDateTime->add(new \DateInterval('P1D'));

        $endDateTime = new \DateTime();
        $endDateTime->add(new \DateInterval('P2D'));

        $endDateTimeChanged = new \DateTime();
        $endDateTimeChanged->add(new \DateInterval('P3D'));
        $currentEndDateTimeChanged = $endDateTimeChanged->format('Y-m-d H:i:s');

        $stagingData = [
            'update_id' => 1,
            'start_time' => 1,
            'end_time' => $currentEndDateTimeChanged,
        ];

        $params = [
            'stagingData' => $stagingData,
            'entityData' => [],
        ];

        $updateMock = $this->getMockBuilder(Update::class)
            ->disableOriginalConstructor()
            ->getMock();
        $updateMock->expects($this->any())
            ->method('getId')
            ->willReturn($updateId);

        $this->updateRepository->expects($this->atLeastOnce())
            ->method('get')
            ->with($updateId)
            ->willReturn($updateMock);

        $hydratorMock = $this->getMockBuilder(\Magento\Framework\EntityManager\HydratorInterface::class)
            ->getMockForAbstractClass();

        $this->metadataPool->expects($this->once())
            ->method('getHydrator')
            ->with(UpdateInterface::class)
            ->willReturn($hydratorMock);

        $this->updateRepository->expects($this->once())
            ->method('save')
            ->willReturnSelf();

        $entity = new \stdClass();
        $this->entityHydrator->expects($this->any())
            ->method('hydrate')
            ->with($params['entityData'])
            ->willReturn($entity);
        $this->entityStaging->expects($this->any())
            ->method('schedule')
            ->with($entity, $updateId, ['origin_in' => $updateId]);

        $this->assertTrue($this->saveAction->execute($params));
    }

    public function testShouldUseOriginalDateIfNewDateIsSameAsOriginalDateIgnoringSeconds(): void
    {
        $updateId = 1;

        $startDate = new \DateTime('-2 day 5:59:59');
        $endDate = new \DateTime('+2 day 5:59:59');

        $stagingData = [
            'update_id' => 1,
            'start_time' => $startDate->format('Y-m-d H:i:00'),
            'end_time' => $endDate->format('Y-m-d H:i:00'),
        ];

        $params = [
            'stagingData' => $stagingData,
            'entityData' => [],
        ];

        $updateMock = $this->getMockBuilder(Update::class)
            ->disableOriginalConstructor()
            ->getMock();
        $updateMock->expects($this->any())
            ->method('getId')
            ->willReturn($updateId);
        $updateMock->method('getStartTime')
            ->willReturn($startDate->format('Y-m-d H:i:s'));
        $updateMock->method('getEndTime')
            ->willReturn($endDate->format('Y-m-d H:i:s'));

        $this->updateRepository->expects($this->atLeastOnce())
            ->method('get')
            ->with($updateId)
            ->willReturn($updateMock);

        $hydratorMock = $this->getMockBuilder(\Magento\Framework\EntityManager\HydratorInterface::class)
            ->getMockForAbstractClass();
        $hydratorMock->expects($this->once())
            ->method('hydrate')
            ->with(
                $updateMock,
                [
                    'update_id' => 1,
                    'start_time' => $startDate->format('Y-m-d H:i:s'),
                    'end_time' => $endDate->format('Y-m-d H:i:s'),
                ]
            )
            ->willReturnSelf();

        $this->metadataPool->expects($this->once())
            ->method('getHydrator')
            ->with(UpdateInterface::class)
            ->willReturn($hydratorMock);

        $this->updateRepository->expects($this->once())
            ->method('save')
            ->willReturnSelf();

        $entity = new \stdClass();
        $this->entityHydrator->expects($this->any())
            ->method('hydrate')
            ->with($params['entityData'])
            ->willReturn($entity);
        $this->entityStaging->expects($this->any())
            ->method('schedule')
            ->with($entity, $updateId, ['origin_in' => $updateId]);

        $this->assertTrue($this->saveAction->execute($params));
    }
}
