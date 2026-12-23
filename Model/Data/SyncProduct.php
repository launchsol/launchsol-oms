<?php

declare(strict_types=1);

namespace Launchsol\LaunchOMS\Model\Data;

use Launchsol\LaunchOMS\Api\Data\SyncProductInterface;
use Magento\Framework\DataObject;

class SyncProduct extends DataObject implements SyncProductInterface
{
    public function getSku(): string
    {
        return (string) $this->getData('sku');
    }

    public function setSku(string $sku): self
    {
        return $this->setData('sku', $sku);
    }

    public function getName(): string
    {
        return (string) $this->getData('name');
    }

    public function setName(string $name): self
    {
        return $this->setData('name', $name);
    }

    public function getDescription(): ?string
    {
        $value = $this->getData('description');

        return $value === null ? null : (string) $value;
    }

    public function setDescription(?string $description): self
    {
        return $this->setData('description', $description);
    }

    public function getPrice(): ?float
    {
        $value = $this->getData('price');

        return $value === null ? null : (float) $value;
    }

    public function setPrice(?float $price): self
    {
        return $this->setData('price', $price);
    }

    public function getWeightOz(): ?float
    {
        $value = $this->getData('weight_oz');

        return $value === null ? null : (float) $value;
    }

    public function setWeightOz(?float $weightOz): self
    {
        return $this->setData('weight_oz', $weightOz);
    }

    public function getQuantity(): ?float
    {
        $value = $this->getData('quantity');

        return $value === null ? null : (float) $value;
    }

    public function setQuantity(?float $quantity): self
    {
        return $this->setData('quantity', $quantity);
    }
}
