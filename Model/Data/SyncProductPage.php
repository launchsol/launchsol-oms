<?php

declare(strict_types=1);

namespace Launchsol\LaunchOMS\Model\Data;

use Launchsol\LaunchOMS\Api\Data\SyncProductPageInterface;
use Magento\Framework\DataObject;

class SyncProductPage extends DataObject implements SyncProductPageInterface
{
    public function getItems(): array
    {
        return $this->getData('items') ?? [];
    }

    public function setItems(array $items): self
    {
        return $this->setData('items', $items);
    }

    public function getTotalCount(): int
    {
        return (int) $this->getData('total_count');
    }

    public function setTotalCount(int $totalCount): self
    {
        return $this->setData('total_count', $totalCount);
    }
}
