<?php
/************************************************************************
 *
 * ADOBE CONFIDENTIAL
 * ___________________
 *
 * Copyright 2023 Adobe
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

namespace Magento\AdobeCommerceWebhooks\Test\Unit\Model\Filter;

use Exception;
use Magento\AdobeCommerceOutOfProcessExtensibility\Model\Util\CaseConverter;
use Magento\AdobeCommerceWebhooks\Model\DataConverter\ArgumentDataConverter;
use Magento\AdobeCommerceWebhooks\Model\Filter\ContextRetriever;
use Magento\AdobeCommerceWebhooks\Model\Filter\ContextRetriever\ArgumentExtractor;
use Magento\AdobeCommerceWebhooks\Model\Filter\ContextRetriever\ContextPool;
use Magento\AdobeCommerceWebhooks\Model\Webhook\Hook;
use Magento\AdobeCommerceWebhooks\Test\Unit\Model\Filter\_files\ContextClass;
use Magento\Framework\EntityManager\HydratorInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Tests for @see ContextRetriever
 */
class ContextRetrieverTest extends TestCase
{
    /**
     * @var ContextRetriever
     */
    private ContextRetriever $contextRetriever;

    /**
     * @var LoggerInterface|MockObject
     */
    private LoggerInterface|MockObject $loggerMock;

    /**
     * @var ContextPool|MockObject
     */
    private ContextPool|MockObject $contextPoolMock;

    protected function setUp(): void
    {
        $this->loggerMock = $this->createMock(LoggerInterface::class);
        $hydratorMock = $this->createMock(HydratorInterface::class);
        $this->contextPoolMock = $this->createMock(ContextPool::class);
        $this->contextRetriever = new ContextRetriever(
            new ArgumentExtractor(),
            new CaseConverter(),
            $this->contextPoolMock,
            $this->loggerMock,
            new ArgumentDataConverter($hydratorMock)
        );
    }

    public function testGetContextValueNoArguments()
    {
        $source = 'context_test.get_sample_class.get_value_one';

        $this->contextPoolMock->expects(self::once())
            ->method('has')
            ->with('context_test')
            ->willReturn(true);
        $this->contextPoolMock->expects(self::once())
            ->method('get')
            ->with('context_test')
            ->willReturn(new ContextClass());
        $this->loggerMock->expects(self::never())
            ->method('error');

        $this->assertEquals(
            'test_value_one',
            $this->contextRetriever->getContextValue($source, $this->createMock(Hook::class))
        );
    }

    public function testGetContextValueUsingArguments()
    {
        $source = 'context_test.concatenate{one:two}';

        $this->contextPoolMock->expects(self::once())
            ->method('has')
            ->with('context_test')
            ->willReturn(true);
        $this->contextPoolMock->expects(self::once())
            ->method('get')
            ->with('context_test')
            ->willReturn(new ContextClass());
        $this->loggerMock->expects(self::never())
            ->method('error');

        $this->assertEquals(
            'one_two_three',
            $this->contextRetriever->getContextValue($source, $this->createMock(Hook::class))
        );
    }

    public function testUnsupportedContextReference()
    {
        $source = 'unsupported_context.get_value';

        $this->contextPoolMock->expects(self::once())
            ->method('has')
            ->with('unsupported_context')
            ->willReturn(false);
        $this->contextPoolMock->expects(self::never())
            ->method('get');
        $this->loggerMock->expects(self::once())
            ->method('error')
            ->with(
                'Context \'unsupported_context\' is unsupported. ' .
                'The webhook field source \'unsupported_context.get_value\' cannot be accessed.'
            );

        $this->assertNull($this->contextRetriever->getContextValue($source, $this->createMock(Hook::class)));
    }

    public function testFailedContextAccess()
    {
        $source = 'context_failed.get_value';
        $exceptionMessage = 'Method does not exist';

        $hookMock = $this->createMock(Hook::class);
        $this->contextPoolMock->expects(self::once())
            ->method('has')
            ->with('context_failed')
            ->willReturn(true);
        $this->contextPoolMock->expects(self::once())
            ->method('get')
            ->willThrowException(new Exception($exceptionMessage));
        $this->loggerMock->expects(self::once())
            ->method('error')
            ->with(
                sprintf(
                    'Unable to access context for source \'context_failed.get_value\'. Exception: ' .
                    $exceptionMessage
                ),
                ['hook' => $hookMock, 'destination' => ['internal', 'external']]
            );

        $this->assertNull($this->contextRetriever->getContextValue($source, $hookMock));
    }

    /**
     * @dataProvider invalidMethodOrArgumentsProvider
     * @return void
     */
    public function testInvalidMethodsOrArguments(string $source, string $contextReference)
    {
        $hookMock = $this->createMock(Hook::class);
        $this->contextPoolMock->expects(self::once())
            ->method('has')
            ->with($contextReference)
            ->willReturn(true);
        $this->contextPoolMock->expects(self::once())
            ->method('get')
            ->with($contextReference)
            ->willReturn(new ContextClass());
        $this->loggerMock->expects(self::once())
            ->method('error')
            ->with(
                sprintf(
                    'The webhook field source \'%s\' cannot be accessed.',
                    $source
                ),
                ['hook' => $hookMock, 'destination' => ['internal', 'external']]
            );

        $this->assertNull($this->contextRetriever->getContextValue($source, $hookMock));
    }

    public function testObjectRetrievedFromContext()
    {
        $source = 'context_test.get_sample_class';

        $hookMock = $this->createMock(Hook::class);
        $this->contextPoolMock->expects(self::once())
            ->method('has')
            ->with('context_test')
            ->willReturn(true);
        $this->contextPoolMock->expects(self::once())
            ->method('get')
            ->with('context_test')
            ->willReturn(new ContextClass());
        $this->loggerMock->expects(self::never())
            ->method('error');

        $this->assertEquals(
            [
                'value_one' => 'test_value_one',
                'value_two' => 'test_value_two',
            ],
            $this->contextRetriever->getContextValue($source, $hookMock)
        );
    }

    /**
     * @return array
     */
    public function invalidMethodOrArgumentsProvider(): array
    {
        return [
            'nonexistent method specified by source' => [
                'source' => 'context_valid.get_nonexistent_value',
                'contextReference' => 'context_valid'
            ],
            'invalid argument format' => [
                'source' => 'context_test.concatenate{one:two',
                'contextReference' => 'context_test'
            ],
            'invalid argument number' => [
                'source' => 'context_test.concatenate{one}',
                'contextReference' => 'context_test'
            ],
            'method being called on non-object context value' => [
                'source' => 'context_valid.get_sample_class.get_value.get_data',
                'contextReference' => 'context_valid'
            ]
        ];
    }
}
