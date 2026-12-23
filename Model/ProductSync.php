<?php

declare(strict_types=1);

namespace Launchsol\LaunchOMS\Model;

use Launchsol\LaunchOMS\Api\Data\SyncProductInterface;
use Launchsol\LaunchOMS\Api\Data\SyncProductInterfaceFactory;
use Launchsol\LaunchOMS\Api\Data\SyncProductPageInterface;
use Launchsol\LaunchOMS\Api\Data\SyncProductPageInterfaceFactory;
use Launchsol\LaunchOMS\Api\Data\SyncProductResultInterface;
use Launchsol\LaunchOMS\Api\Data\SyncProductResultInterfaceFactory;
use Launchsol\LaunchOMS\Api\ProductSyncInterface;
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Type;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Model\ProductFactory;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\InventoryApi\Api\Data\SourceItemInterface;
use Magento\InventoryApi\Api\Data\SourceItemInterfaceFactory;
use Magento\InventoryApi\Api\SourceItemRepositoryInterface;
use Magento\InventoryApi\Api\SourceItemsSaveInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;

class ProductSync implements ProductSyncInterface
{
    private const MAX_PAGE_SIZE = 100;
    private const OUNCES_PER_LB = 16.0;
    private const OUNCES_PER_KG = 35.27396195;

    public function __construct(
        private readonly ConnectionSecretValidator $secretValidator,
        private readonly StoreManagerInterface $storeManager,
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly CollectionFactory $collectionFactory,
        private readonly ProductRepositoryInterface $productRepository,
        private readonly ProductFactory $productFactory,
        private readonly SourceItemRepositoryInterface $sourceItemRepository,
        private readonly SourceItemInterfaceFactory $sourceItemFactory,
        private readonly SourceItemsSaveInterface $sourceItemsSave,
        private readonly SearchCriteriaBuilder $searchCriteriaBuilder,
        private readonly SyncProductInterfaceFactory $syncProductFactory,
        private readonly SyncProductPageInterfaceFactory $pageFactory,
        private readonly SyncProductResultInterfaceFactory $resultFactory,
        private readonly LoggerInterface $logger
    ) {
    }

    public function getProducts(
        string $storeCode,
        string $sourceCode = 'default',
        int $currentPage = 1,
        int $pageSize = 50
    ): SyncProductPageInterface {
        $this->secretValidator->assertValid();

        $currentPage = max(1, $currentPage);
        $pageSize = min(self::MAX_PAGE_SIZE, max(1, $pageSize));

        $collection = $this->collectionFactory->create();
        // Out-of-stock products must be included too.
        $collection->setFlag('has_stock_status_filter', true);
        $collection->setStoreId(Store::DEFAULT_STORE_ID)
            ->addAttributeToSelect(['name', 'description', 'price', 'weight'])
            ->addWebsiteFilter($this->websiteId($storeCode))
            ->addFieldToFilter('type_id', ['in' => [Type::TYPE_SIMPLE, Type::TYPE_VIRTUAL]])
            ->setOrder('entity_id', 'ASC')
            ->setPageSize($pageSize)
            ->setCurPage($currentPage);

        $total = (int) $collection->getSize();
        $items = [];
        // Collections repeat the last page when asked for one past the end.
        if (($currentPage - 1) * $pageSize < $total) {
            $products = $collection->getItems();
            $quantities = $this->quantities(array_map(fn ($p) => (string) $p->getSku(), $products), $sourceCode);
            foreach ($products as $product) {
                $sku = (string) $product->getSku();
                $price = $product->getData('price');
                $items[] = $this->syncProductFactory->create()
                    ->setSku($sku)
                    ->setName((string) $product->getName())
                    ->setDescription($this->toPlainText((string) $product->getData('description')))
                    ->setPrice($price === null ? null : (float) $price)
                    ->setWeightOz($this->weightInOunces($product))
                    ->setQuantity($quantities[mb_strtolower($sku)] ?? null);
            }
        }

        return $this->pageFactory->create()->setItems($items)->setTotalCount($total);
    }

    public function saveProducts(
        string $storeCode,
        array $products,
        string $sourceCode = 'default',
        bool $overwrite = false
    ): array {
        $this->secretValidator->assertValid();

        $websiteId = $this->websiteId($storeCode);
        $originalStoreId = (int) $this->storeManager->getStore()->getId();
        // Write default-scope values, not overrides for one store view.
        $this->storeManager->setCurrentStore(Store::DEFAULT_STORE_ID);

        $results = [];
        try {
            foreach ($products as $data) {
                try {
                    $results[] = $this->result(
                        $data->getSku(),
                        $this->saveOne($data, $websiteId, $sourceCode, $overwrite)
                    );
                } catch (\Throwable $e) {
                    $this->logger->error(
                        'LaunchOMS product sync failed',
                        ['sku' => $data->getSku(), 'exception' => $e->getMessage()]
                    );
                    $message = $e instanceof LocalizedException
                        ? $e->getMessage()
                        : 'Magento could not save this product; see launchsol_launchoms.log.';
                    $results[] = $this->result($data->getSku(), 'error', $message);
                }
            }
        } finally {
            $this->storeManager->setCurrentStore($originalStoreId);
        }

        return $results;
    }

    private function saveOne(SyncProductInterface $data, int $websiteId, string $sourceCode, bool $overwrite): string
    {
        if (trim($data->getSku()) === '' || trim($data->getName()) === '') {
            throw new LocalizedException(__('A SKU and a name are required.'));
        }

        try {
            /** @var Product $product */
            $product = $this->productRepository->get($data->getSku(), true, Store::DEFAULT_STORE_ID, true);
        } catch (NoSuchEntityException $e) {
            $this->create($data, $websiteId, $sourceCode);
            return 'created';
        }

        $changed = false;
        $websiteIds = array_map('intval', $product->getWebsiteIds());
        if (!in_array($websiteId, $websiteIds, true)) {
            $product->setWebsiteIds([...$websiteIds, $websiteId]);
            $changed = true;
        }

        if ($overwrite) {
            if ($product->getName() !== $data->getName()) {
                $product->setName($data->getName());
                $changed = true;
            }
            if ($data->getPrice() !== null && abs((float) $product->getPrice() - $data->getPrice()) >= 0.005) {
                $product->setPrice($data->getPrice());
                $changed = true;
            }
            // LaunchOMS stores whole ounces: only a real change counts, or
            // every round trip would nudge the weight. The description is
            // left alone, since it is HTML here and plain text there.
            $weight = $this->weightInOunces($product);
            if ($data->getWeightOz() !== null
                && $product->getTypeId() !== Type::TYPE_VIRTUAL
                && ($weight === null || round($weight) !== round($data->getWeightOz()))
            ) {
                $product->setWeight($data->getWeightOz() / $this->ouncesPerUnit());
                $changed = true;
            }
        }

        if ($changed) {
            $this->productRepository->save($product);
        }

        return $changed ? 'updated' : 'unchanged';
    }

    private function create(SyncProductInterface $data, int $websiteId, string $sourceCode): void
    {
        if ($data->getPrice() === null) {
            throw new LocalizedException(__('Set a list price in LaunchOMS before sending this product.'));
        }

        $product = $this->productFactory->create();
        $product->setTypeId(Type::TYPE_SIMPLE)
            ->setAttributeSetId($product->getDefaultAttributeSetId())
            ->setSku($data->getSku())
            ->setName($data->getName())
            // Names repeat, URL keys can't.
            ->setUrlKey($product->formatUrlKey($data->getName() . '-' . $data->getSku()))
            ->setPrice($data->getPrice())
            ->setStatus(Status::STATUS_DISABLED)
            ->setVisibility(Visibility::VISIBILITY_BOTH)
            ->setWebsiteIds([$websiteId])
            ->setData('tax_class_id', (int) $this->scopeConfig->getValue('tax/classes/default_product_tax_class'));
        if ($data->getWeightOz() !== null) {
            $product->setWeight($data->getWeightOz() / $this->ouncesPerUnit());
        }
        if ($data->getDescription() !== null && $data->getDescription() !== '') {
            $product->setData('description', nl2br(htmlspecialchars($data->getDescription(), ENT_QUOTES)));
        }
        $this->productRepository->save($product);

        $quantity = max(0.0, $data->getQuantity() ?? 0.0);
        $item = $this->sourceItemFactory->create();
        $item->setSku($data->getSku());
        $item->setSourceCode($sourceCode);
        $item->setQuantity($quantity);
        $item->setStatus($quantity > 0 ? SourceItemInterface::STATUS_IN_STOCK : SourceItemInterface::STATUS_OUT_OF_STOCK);
        $this->sourceItemsSave->execute([$item]);
    }

    /**
     * @param string[] $skus
     * @return array<string, float> keyed by lower-case SKU
     */
    private function quantities(array $skus, string $sourceCode): array
    {
        if (!$skus) {
            return [];
        }
        $criteria = $this->searchCriteriaBuilder
            ->addFilter(SourceItemInterface::SKU, array_values($skus), 'in')
            ->addFilter(SourceItemInterface::SOURCE_CODE, $sourceCode)
            ->create();

        $quantities = [];
        foreach ($this->sourceItemRepository->getList($criteria)->getItems() as $item) {
            $quantities[mb_strtolower((string) $item->getSku())] = (float) $item->getQuantity();
        }

        return $quantities;
    }

    private function websiteId(string $storeCode): int
    {
        return (int) $this->storeManager->getStore($storeCode)->getWebsiteId();
    }

    private function weightInOunces(ProductInterface $product): ?float
    {
        $weight = $product->getWeight();

        return $weight === null || $weight === '' ? null : (float) $weight * $this->ouncesPerUnit();
    }

    private function ouncesPerUnit(): float
    {
        return $this->scopeConfig->getValue('general/locale/weight_unit') === 'kgs'
            ? self::OUNCES_PER_KG
            : self::OUNCES_PER_LB;
    }

    private function toPlainText(string $html): ?string
    {
        $text = preg_replace('#<(style|script)\b[^>]*>.*?</\1>#is', '', $html) ?? $html;
        $text = preg_replace('#<br\s*/?>\R?|</(p|div|li|h[1-6])>#i', "\n", $text) ?? $text;
        $text = trim(html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        return $text === '' ? null : $text;
    }

    private function result(string $sku, string $status, ?string $message = null): SyncProductResultInterface
    {
        return $this->resultFactory->create()->setSku($sku)->setStatus($status)->setMessage($message);
    }
}
