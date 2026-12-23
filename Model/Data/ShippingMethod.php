<?php

declare(strict_types=1);

namespace Launchsol\LaunchOMS\Model\Data;

use Launchsol\LaunchOMS\Api\Data\ShippingMethodInterface;
use Magento\Framework\DataObject;

class ShippingMethod extends DataObject implements ShippingMethodInterface
{
    public function getCode(): string
    {
        return (string) $this->getData('code');
    }

    public function setCode(string $code): self
    {
        return $this->setData('code', $code);
    }

    public function getLabel(): string
    {
        return (string) $this->getData('label');
    }

    public function setLabel(string $label): self
    {
        return $this->setData('label', $label);
    }
}
