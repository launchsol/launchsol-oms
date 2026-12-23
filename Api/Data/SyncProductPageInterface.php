<?php

declare(strict_types=1);

namespace Launchsol\LaunchOMS\Api\Data;

/**
 * One page of products, plus how many there are in total.
 */
interface SyncProductPageInterface
{
    /**
     * @return \Launchsol\LaunchOMS\Api\Data\SyncProductInterface[]
     */
    public function getItems(): array;

    /**
     * @param \Launchsol\LaunchOMS\Api\Data\SyncProductInterface[] $items
     * @return $this
     */
    public function setItems(array $items): self;

    /**
     * @return int
     */
    public function getTotalCount(): int;

    /**
     * @param int $totalCount
     * @return $this
     */
    public function setTotalCount(int $totalCount): self;
}
