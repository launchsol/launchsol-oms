<?php

declare(strict_types=1);

namespace Launchsol\LaunchOMS\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;
use Magento\Sales\Model\ResourceModel\Order\Status\CollectionFactory;

/**
 * Every order status, custom ones included. Core's own source model adds a
 * "Please Select" row, which makes no sense in a multiselect.
 */
class OrderStatus implements OptionSourceInterface
{
    public function __construct(
        private readonly CollectionFactory $collectionFactory
    ) {
    }

    public function toOptionArray(): array
    {
        return $this->collectionFactory->create()->toOptionArray();
    }
}
