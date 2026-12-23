<?php

declare(strict_types=1);

namespace Launchsol\LaunchOMS\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Thin wrapper around Stores > Configuration > Service > LaunchOMS Order
 * Push (etc/adminhtml/system.xml). Store-scoped since a multi-store Magento
 * install may push different stores to different LaunchOMS channels.
 */
class Config
{
    private const XML_PATH_ENABLED = 'launchsol_launchoms/general/enabled';
    private const XML_PATH_WEBHOOK_URL = 'launchsol_launchoms/general/webhook_url';
    private const XML_PATH_WEBHOOK_SECRET = 'launchsol_launchoms/general/webhook_secret';
    private const XML_PATH_TIMEOUT = 'launchsol_launchoms/general/timeout';
    private const XML_PATH_ORDER_STATUSES = 'launchsol_launchoms/general/order_statuses';

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig
    ) {
    }

    public function isEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_ENABLED,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function getWebhookUrl(?int $storeId = null): ?string
    {
        $value = $this->scopeConfig->getValue(
            self::XML_PATH_WEBHOOK_URL,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );

        return $value !== null && $value !== '' ? rtrim((string) $value, '/') : null;
    }

    public function getWebhookSecret(?int $storeId = null): ?string
    {
        $value = $this->scopeConfig->getValue(
            self::XML_PATH_WEBHOOK_SECRET,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );

        return $value !== null && $value !== '' ? (string) $value : null;
    }

    /**
     * Statuses an order must reach before it is pushed.
     *
     * @return string[]
     */
    public function getOrderStatuses(?int $storeId = null): array
    {
        $value = (string) $this->scopeConfig->getValue(
            self::XML_PATH_ORDER_STATUSES,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );

        return array_values(array_filter(array_map('trim', explode(',', $value)), 'strlen'));
    }

    public function getTimeout(?int $storeId = null): int
    {
        $value = $this->scopeConfig->getValue(
            self::XML_PATH_TIMEOUT,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );

        return $value !== null && $value !== '' ? (int) $value : 5;
    }
}
