<?php

declare(strict_types=1);

namespace Launchsol\LaunchOMS\Model\Data;

use Launchsol\LaunchOMS\Api\Data\SyncProductResultInterface;
use Magento\Framework\DataObject;

class SyncProductResult extends DataObject implements SyncProductResultInterface
{
    public function getSku(): string
    {
        return (string) $this->getData('sku');
    }

    public function setSku(string $sku): self
    {
        return $this->setData('sku', $sku);
    }

    public function getStatus(): string
    {
        return (string) $this->getData('status');
    }

    public function setStatus(string $status): self
    {
        return $this->setData('status', $status);
    }

    public function getMessage(): ?string
    {
        $value = $this->getData('message');

        return $value === null ? null : (string) $value;
    }

    public function setMessage(?string $message): self
    {
        return $this->setData('message', $message);
    }
}
