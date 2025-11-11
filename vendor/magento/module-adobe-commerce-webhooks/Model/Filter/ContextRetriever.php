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

namespace Magento\AdobeCommerceWebhooks\Model\Filter;

use Exception;
use Magento\AdobeCommerceOutOfProcessExtensibility\Model\Util\CaseConverter;
use Magento\AdobeCommerceWebhooks\Model\DataConverter\ArgumentDataConverterInterface;
use Magento\AdobeCommerceWebhooks\Model\Filter\ContextRetriever\ArgumentExtractor;
use Magento\AdobeCommerceWebhooks\Model\Filter\ContextRetriever\ContextPool;
use Magento\AdobeCommerceWebhooks\Model\Webhook\Hook;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Retrieves a value from the application context.
 */
class ContextRetriever
{
    /**
     * @param ArgumentExtractor $argumentExtractor
     * @param CaseConverter $caseConverter
     * @param ContextPool $contextPool
     * @param LoggerInterface $logger
     * @param ArgumentDataConverterInterface $argumentDataConverter
     */
    public function __construct(
        private ArgumentExtractor $argumentExtractor,
        private CaseConverter $caseConverter,
        private ContextPool $contextPool,
        private LoggerInterface $logger,
        private ArgumentDataConverterInterface $argumentDataConverter,
    ) {
    }

    /**
     * Retrieves a value from a supported application context given the provided source.
     *
     * @param string $source
     * @param Hook $hook
     * @return array|mixed|null
     */
    public function getContextValue(string $source, Hook $hook)
    {
        $sourceParts = explode('.', $source);
        if (!$this->contextPool->has($sourceParts[0])) {
            $this->logError(
                sprintf(
                    'Context \'%s\' is unsupported. The webhook field source \'%s\' cannot be accessed.',
                    $sourceParts[0],
                    $source
                ),
                $hook
            );
            return null;
        }

        try {
            $contextEntity = $this->contextPool->get($sourceParts[0]);
        } catch (Exception $e) {
            $this->logError(
                sprintf(
                    'Unable to access context for source \'%s\'. Exception: %s',
                    $source,
                    $e->getMessage()
                ),
                $hook
            );
            return null;
        }

        foreach (array_slice($sourceParts, 1) as $sourcePart) {
            $method = lcfirst($this->caseConverter->snakeCaseToCamelCase(explode("{", $sourcePart)[0]));
            $arguments = $this->argumentExtractor->extract($sourcePart);

            try {
                $contextEntity = $contextEntity->{$method}(...$arguments);
            } catch (Throwable $e) {
                $this->logError(
                    sprintf(
                        'The webhook field source \'%s\' cannot be accessed.',
                        $source
                    ),
                    $hook
                );
                return null;
            }
        }

        if (is_object($contextEntity)) {
            try {
                $contextEntity = $this->convertObject($contextEntity);
            } catch (Throwable $e) {
                $this->logError(
                    sprintf(
                        'Context access with source \'%s\' can not be converted.',
                        $source
                    ),
                    $hook
                );
                return null;
            }
        }

        return $contextEntity;
    }

    /**
     * Converts an object to an array representation.
     *
     * @param object $contextEntity
     * @return array
     */
    private function convertObject(object $contextEntity): array
    {
        $convertedData = $this->argumentDataConverter->convert([$contextEntity]);
        $result = $convertedData[0] ?? [];

        return is_array($result) ? $result : [];
    }

    /**
     * Logs an error message.
     *
     * @param string $message
     * @param Hook $hook
     */
    private function logError(string $message, Hook $hook): void
    {
        $this->logger->error(
            $message,
            [
                'hook' => $hook,
                'destination' => ['internal', 'external']
            ]
        );
    }
}
