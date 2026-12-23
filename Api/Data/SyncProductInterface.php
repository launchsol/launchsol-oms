<?php

declare(strict_types=1);

namespace Launchsol\LaunchOMS\Api\Data;

/**
 * One product as exchanged with LaunchOMS in either direction. Weight is always
 * in ounces (LaunchOMS's canonical unit), whatever unit this store uses. A null
 * field means "not set" and never overwrites an existing value.
 */
interface SyncProductInterface
{
    /**
     * @return string
     */
    public function getSku(): string;

    /**
     * @param string $sku
     * @return $this
     */
    public function setSku(string $sku): self;

    /**
     * @return string
     */
    public function getName(): string;

    /**
     * @param string $name
     * @return $this
     */
    public function setName(string $name): self;

    /**
     * @return string|null
     */
    public function getDescription(): ?string;

    /**
     * @param string|null $description
     * @return $this
     */
    public function setDescription(?string $description): self;

    /**
     * @return float|null
     */
    public function getPrice(): ?float;

    /**
     * @param float|null $price
     * @return $this
     */
    public function setPrice(?float $price): self;

    /**
     * @return float|null
     */
    public function getWeightOz(): ?float;

    /**
     * @param float|null $weightOz
     * @return $this
     */
    public function setWeightOz(?float $weightOz): self;

    /**
     * @return float|null
     */
    public function getQuantity(): ?float;

    /**
     * @param float|null $quantity
     * @return $this
     */
    public function setQuantity(?float $quantity): self;
}
