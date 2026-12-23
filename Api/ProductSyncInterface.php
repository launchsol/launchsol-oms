<?php

declare(strict_types=1);

namespace Launchsol\LaunchOMS\Api;

/**
 * Product sync, driven from LaunchOMS's Marketplace > Magento > Product
 * sync. Authenticated the same way as LaunchOMSInterface (shared
 * connectionSecret, not Magento's own auth).
 */
interface ProductSyncInterface
{
    /**
     * Simple and virtual products on the store view's website, oldest first.
     *
     * @param string $storeCode
     * @param string $sourceCode
     * @param int $currentPage
     * @param int $pageSize
     * @return \Launchsol\LaunchOMS\Api\Data\SyncProductPageInterface
     */
    public function getProducts(
        string $storeCode,
        string $sourceCode = 'default',
        int $currentPage = 1,
        int $pageSize = 50
    ): \Launchsol\LaunchOMS\Api\Data\SyncProductPageInterface;

    /**
     * Creates missing products (disabled, for review). Existing ones keep
     * their details unless $overwrite is true, and their stock always.
     *
     * @param string $storeCode
     * @param \Launchsol\LaunchOMS\Api\Data\SyncProductInterface[] $products
     * @param string $sourceCode
     * @param bool $overwrite
     * @return \Launchsol\LaunchOMS\Api\Data\SyncProductResultInterface[]
     */
    public function saveProducts(
        string $storeCode,
        array $products,
        string $sourceCode = 'default',
        bool $overwrite = false
    ): array;
}
