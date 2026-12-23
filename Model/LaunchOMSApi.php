<?php

declare(strict_types=1);

namespace Launchsol\LaunchOMS\Model;

use Launchsol\LaunchOMS\Api\Data\ShippingMethodInterfaceFactory;
use Launchsol\LaunchOMS\Api\Data\StoreViewInterfaceFactory;
use Launchsol\LaunchOMS\Api\LaunchOMSInterface;
use Magento\Config\Model\ResourceModel\Config as ConfigResource;
use Magento\Framework\App\Config\ReinitableConfigInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\InventoryApi\Api\Data\SourceItemInterfaceFactory;
use Magento\InventoryApi\Api\SourceItemsSaveInterface;
use Magento\Shipping\Model\Config as ShippingConfig;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;

class LaunchOMSApi implements LaunchOMSInterface
{
    public function __construct(
        private readonly ConnectionSecretValidator $secretValidator,
        private readonly StoreManagerInterface $storeManager,
        private readonly StoreViewInterfaceFactory $storeViewFactory,
        private readonly ConfigResource $configResource,
        private readonly ReinitableConfigInterface $reinitableConfig,
        private readonly SourceItemsSaveInterface $sourceItemsSave,
        private readonly SourceItemInterfaceFactory $sourceItemFactory,
        private readonly ShippingConfig $shippingConfig,
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly ShippingMethodInterfaceFactory $shippingMethodFactory,
        private readonly LoggerInterface $logger
    ) {
    }

    public function getStores(): array
    {
        $this->secretValidator->assertValid();

        $result = [];
        foreach ($this->storeManager->getStores() as $store) {
            /** @var \Launchsol\LaunchOMS\Model\Data\StoreView $view */
            $view = $this->storeViewFactory->create();
            $view->setCode($store->getCode())
                ->setName($store->getName())
                ->setWebsiteCode($store->getWebsite()->getCode())
                ->setStoreId((int) $store->getId());
            $result[] = $view;
        }

        return $result;
    }

    public function getShippingMethods(string $storeCode): array
    {
        $this->secretValidator->assertValid();

        $storeId = (int) $this->storeManager->getStore($storeCode)->getId();
        $result = [];
        foreach ($this->shippingConfig->getActiveCarriers($storeId) as $carrierCode => $carrier) {
            try {
                $methods = $carrier->getAllowedMethods() ?: [];
            } catch (\Throwable $e) {
                // One misconfigured carrier shouldn't hide all the others.
                $this->logger->warning(
                    'LaunchOMS shipping methods: carrier skipped',
                    ['carrier' => $carrierCode, 'exception' => $e->getMessage()]
                );
                continue;
            }
            $title = (string) $this->scopeConfig->getValue(
                'carriers/' . $carrierCode . '/title',
                ScopeInterface::SCOPE_STORE,
                $storeId
            );
            foreach ($methods as $methodCode => $methodTitle) {
                if ((string) $methodCode === '') {
                    continue;
                }
                $label = implode(' - ', array_filter([$title, (string) $methodTitle], 'strlen'));
                $code = $carrierCode . '_' . $methodCode;
                $result[] = $this->shippingMethodFactory->create()
                    ->setCode($code)
                    ->setLabel($label !== '' ? $label : $code);
            }
        }

        return $result;
    }

    public function setChannelMap(array $mappings): bool
    {
        $this->secretValidator->assertValid();

        $changed = false;
        foreach ($mappings as $entry) {
            $storeId = $this->resolveStoreId($entry->getStoreCode());
            if ($storeId === null) {
                $this->logger->warning(
                    'LaunchOMS channel-map: unknown store code, skipped',
                    ['storeCode' => $entry->getStoreCode()]
                );
                continue;
            }

            $this->configResource->saveConfig(
                'launchsol_launchoms/general/enabled',
                $entry->getEnabled() ? '1' : '0',
                'stores',
                $storeId
            );
            $this->configResource->saveConfig(
                'launchsol_launchoms/general/webhook_url',
                $entry->getWebhookUrl(),
                'stores',
                $storeId
            );
            $this->configResource->saveConfig(
                'launchsol_launchoms/general/webhook_secret',
                $entry->getWebhookSecret(),
                'stores',
                $storeId
            );
            $changed = true;
        }

        if ($changed) {
            // saveConfig() only writes to the database -- refresh the config
            // cache so order pushes pick up the new settings immediately.
            $this->reinitableConfig->reinit();
        }

        return true;
    }

    public function pushInventory(string $sku, string $sourceCode, int $quantity): bool
    {
        $this->secretValidator->assertValid();

        $item = $this->sourceItemFactory->create();
        $item->setSku($sku);
        $item->setSourceCode($sourceCode);
        $item->setQuantity((float) $quantity);
        $item->setStatus($quantity > 0 ? 1 : 0);

        $this->sourceItemsSave->execute([$item]);

        return true;
    }

    private function resolveStoreId(string $storeCode): ?int
    {
        foreach ($this->storeManager->getStores() as $store) {
            if ($store->getCode() === $storeCode) {
                return (int) $store->getId();
            }
        }

        return null;
    }
}
